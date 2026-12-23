<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Generates personalized AI learning recommendations from Moodle grade and completion data.
 *
 * Uses Groq primary + OpenRouter automatic fallback via ai_service, with a transparent
 * deterministic rule-based fallback when AI providers are unconfigured or unreachable.
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cynaris_aitutor;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/gradelib.php');

/**
 * Builds anonymized student learning snapshots and prioritized study recommendations.
 */
class recommendation_service {
    /** @var string Provider label when deterministic rules produce recommendations. */
    public const PROVIDER_RULES = 'rule_based';

    /** @var ai_service Reusable Groq/OpenRouter AI client. */
    private ai_service $aiservice;

    /**
     * Construct recommendation service with injectable ai_service for unit testing.
     *
     * @param ai_service|null $aiservice Optional injected AI service.
     */
    public function __construct(?ai_service $aiservice = null) {
        $this->aiservice = $aiservice ?? ai_service::from_config();
    }

    /**
     * Gather an anonymized learning snapshot for the specified student strictly from Moodle APIs/DB.
     *
     * Contains ZERO student PII (no name, email, username, or user ID).
     *
     * @param int $userid Authenticated non-guest user ID.
     * @return array Learning snapshot metrics and per-course summaries.
     */
    public static function build_learning_snapshot(int $userid): array {
        global $DB;

        $mycourses = enrol_get_my_courses(
            ['id', 'fullname', 'shortname', 'enablecompletion', 'visible'],
            'fullname ASC',
            0,
            [],
            false,
            0,
            []
        );

        // If enrol_get_my_courses ran under a different global $USER in CLI/tests, query enrolled courses explicitly.
        if (empty($mycourses) && $userid > 0) {
            $sql = "SELECT DISTINCT c.id, c.fullname, c.shortname, c.enablecompletion, c.visible
                      FROM {course} c
                      JOIN {enrol} e ON e.courseid = c.id
                      JOIN {user_enrolments} ue ON ue.enrolid = e.id
                     WHERE ue.userid = :userid
                       AND ue.status = 0
                       AND e.status = 0
                       AND c.visible = 1
                       AND c.id > :siteid
                  ORDER BY c.fullname ASC";
            $mycourses = $DB->get_records_sql($sql, ['userid' => $userid, 'siteid' => SITEID]);
        }

        $coursesnapshot = [];
        $allpercentages = [];
        $totaltracked = 0;
        $totalcompleted = 0;

        foreach ($mycourses as $course) {
            $coursecontext = \context_course::instance((int)$course->id);
            $coursename = format_string($course->fullname, true, ['context' => $coursecontext, 'escape' => false]);

            $completionstatus = 'disabled';
            if (!empty($course->enablecompletion)) {
                $totaltracked++;
                $completion = $DB->get_record('course_completions', [
                    'userid' => $userid,
                    'course' => (int)$course->id,
                ]);
                if ($completion && !empty($completion->timecompleted)) {
                    $completionstatus = 'completed';
                    $totalcompleted++;
                } else {
                    $completionstatus = 'in_progress';
                }
            }

            $gradesql = "SELECT gg.id, gg.finalgrade, gi.itemname, gi.itemmodule, gi.grademin, gi.grademax
                           FROM {grade_grades} gg
                           JOIN {grade_items} gi ON gi.id = gg.itemid
                          WHERE gg.userid = :userid
                            AND gi.courseid = :courseid
                            AND gi.itemtype IN ('mod', 'manual')
                            AND gg.finalgrade IS NOT NULL
                            AND gg.hidden = 0
                            AND gg.excluded = 0
                            AND gi.hidden = 0
                            AND gi.gradetype = :gradetype
                       ORDER BY gi.id ASC";
            $graderecords = $DB->get_records_sql($gradesql, [
                'userid' => $userid,
                'courseid' => (int)$course->id,
                'gradetype' => GRADE_TYPE_VALUE,
            ]);

            $coursepcts = [];
            $weakitems = [];
            foreach ($graderecords as $rec) {
                $range = (float)$rec->grademax - (float)$rec->grademin;
                if ($range <= 0) {
                    continue;
                }
                $pct = round((((float)$rec->finalgrade - (float)$rec->grademin) / $range) * 100, 1);
                $pct = max(0.0, min(100.0, $pct));
                $coursepcts[] = $pct;
                $allpercentages[] = $pct;

                if ($pct < 65.0) {
                    $label = !empty($rec->itemname)
                        ? format_string($rec->itemname, true, ['context' => $coursecontext, 'escape' => false])
                        : ucfirst((string)($rec->itemmodule ?: 'Activity'));
                    $weakitems[] = [
                        'name' => $label,
                        'score' => $pct,
                    ];
                }
            }

            $coursesnapshot[] = [
                'course' => $coursename,
                'averageGrade' => !empty($coursepcts) ? round(array_sum($coursepcts) / count($coursepcts), 1) : null,
                'gradedCount' => count($coursepcts),
                'completionStatus' => $completionstatus,
                'weakAssessments' => array_slice($weakitems, 0, 5),
            ];
        }

        return [
            'enrolledCount' => count($coursesnapshot),
            'gradedCount' => count($allpercentages),
            'overallAverage' => !empty($allpercentages) ? round(array_sum($allpercentages) / count($allpercentages), 1) : null,
            'trackedCourses' => $totaltracked,
            'completedCourses' => $totalcompleted,
            'completionPercent' => $totaltracked > 0 ? round(($totalcompleted / $totaltracked) * 100, 1) : null,
            'courses' => $coursesnapshot,
        ];
    }

    /**
     * Generate personalized learning recommendations for the authenticated student.
     *
     * @param int $userid Authenticated user ID.
     * @param array|null $snapshotoverride Optional prebuilt snapshot (for unit tests).
     * @return array Normalized result with summary, recommendations[], snapshot, provider, fallbackused.
     */
    public function get_recommendations(int $userid, ?array $snapshotoverride = null): array {
        $snapshot = $snapshotoverride ?? self::build_learning_snapshot($userid);

        if ($this->aiservice->has_any_provider_configured() && $snapshot['enrolledCount'] > 0) {
            $prompt = $this->build_prompt($snapshot);
            $airesult = $this->aiservice->ask_question($userid, $prompt, [], 'Personalized Study Plan');

            if (!empty($airesult['success'])) {
                $parsed = self::parse_ai_recommendations((string)$airesult['response']);
                if ($parsed !== null) {
                    return [
                        'success' => true,
                        'provider' => $airesult['provider'],
                        'fallbackused' => (bool)$airesult['fallbackused'],
                        'model' => (string)$airesult['model'],
                        'summary' => $parsed['summary'],
                        'recommendations' => $parsed['recommendations'],
                        'snapshot' => $snapshot,
                        'error' => '',
                    ];
                }
            }
        }

        // Transparent deterministic fallback computed strictly from real student grade + completion data.
        $rulebased = self::build_rule_based_recommendations($snapshot);
        return [
            'success' => true,
            'provider' => self::PROVIDER_RULES,
            'fallbackused' => true,
            'model' => 'deterministic-rules-v1',
            'summary' => $rulebased['summary'],
            'recommendations' => $rulebased['recommendations'],
            'snapshot' => $snapshot,
            'error' => '',
        ];
    }

    /**
     * Build a structured, PII-free prompt from the student learning snapshot.
     *
     * @param array $snapshot Anonymized grade & completion summary.
     * @return string
     */
    protected function build_prompt(array $snapshot): string {
        $json = json_encode($snapshot, JSON_UNESCAPED_SLASHES);
        return "Analyze this anonymized Moodle learning snapshot (no personal info) and return ONLY valid JSON "
            . "with exact keys {\"summary\":\"...\",\"recommendations\":[{\"title\":\"...\",\"priority\":\"High|Medium|Low\","
            . "\"category\":\"Grade Boost|Completion|Consistency|Challenge\",\"reason\":\"...\",\"action\":\"...\"}]}. "
            . "Provide 3 to 5 concise, practical, data-grounded study recommendations.\nSnapshot:\n{$json}";
    }

    /**
     * Safely parse and validate JSON recommendations returned by Groq or OpenRouter.
     *
     * @param string $rawresponse Raw LLM output text.
     * @return array|null Validated payload or null when malformed.
     */
    public static function parse_ai_recommendations(string $rawresponse): ?array {
        $candidate = trim($rawresponse);
        if (preg_match('/```(?:json)?\s*([\s\S]*?)```/i', $candidate, $matches)) {
            $candidate = trim($matches[1]);
        }

        $decoded = json_decode($candidate, true);
        if (!is_array($decoded) || empty($decoded['recommendations']) || !is_array($decoded['recommendations'])) {
            return null;
        }

        $allowedpriorities = ['High', 'Medium', 'Low'];
        $cleanitems = [];
        foreach (array_slice($decoded['recommendations'], 0, 5) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $title = trim((string)($item['title'] ?? ''));
            $action = trim((string)($item['action'] ?? ''));
            if ($title === '' || $action === '') {
                continue;
            }
            $priority = trim((string)($item['priority'] ?? 'Medium'));
            if (!in_array($priority, $allowedpriorities, true)) {
                $priority = 'Medium';
            }
            $cleanitems[] = [
                'title' => $title,
                'priority' => $priority,
                'category' => trim((string)($item['category'] ?? 'Study Plan')),
                'reason' => trim((string)($item['reason'] ?? '')),
                'action' => $action,
            ];
        }

        if (empty($cleanitems)) {
            return null;
        }

        $summary = trim((string)($decoded['summary'] ?? 'Personalized study recommendations based on your recent grades and course progress.'));
        return [
            'summary' => $summary,
            'recommendations' => $cleanitems,
        ];
    }

    /**
     * Generate transparent rule-based recommendations strictly from actual grade & completion metrics.
     *
     * @param array $snapshot Learning snapshot.
     * @return array
     */
    public static function build_rule_based_recommendations(array $snapshot): array {
        $items = [];

        if (empty($snapshot['courses'])) {
            return [
                'summary' => get_string('rec_summary_nocourses', 'local_cynaris_aitutor'),
                'recommendations' => [
                    [
                        'title' => get_string('rec_enroll_title', 'local_cynaris_aitutor'),
                        'priority' => 'Medium',
                        'category' => 'Getting Started',
                        'reason' => get_string('rec_enroll_reason', 'local_cynaris_aitutor'),
                        'action' => get_string('rec_enroll_action', 'local_cynaris_aitutor'),
                    ],
                ],
            ];
        }

        foreach ($snapshot['courses'] as $course) {
            $cname = $course['course'];
            if (!empty($course['weakAssessments'])) {
                $weak = $course['weakAssessments'][0];
                $items[] = [
                    'title' => get_string('rec_review_title', 'local_cynaris_aitutor', $weak['name']),
                    'priority' => $weak['score'] < 50 ? 'High' : 'Medium',
                    'category' => 'Grade Boost',
                    'reason' => get_string('rec_review_reason', 'local_cynaris_aitutor', (object)[
                        'course' => $cname,
                        'score' => $weak['score'],
                    ]),
                    'action' => get_string('rec_review_action', 'local_cynaris_aitutor', $cname),
                ];
            } else if ($course['completionStatus'] === 'in_progress') {
                $items[] = [
                    'title' => get_string('rec_finish_title', 'local_cynaris_aitutor', $cname),
                    'priority' => 'Medium',
                    'category' => 'Completion',
                    'reason' => get_string('rec_finish_reason', 'local_cynaris_aitutor', $cname),
                    'action' => get_string('rec_finish_action', 'local_cynaris_aitutor'),
                ];
            } else if ($course['averageGrade'] !== null && $course['averageGrade'] >= 85) {
                $items[] = [
                    'title' => get_string('rec_challenge_title', 'local_cynaris_aitutor', $cname),
                    'priority' => 'Low',
                    'category' => 'Challenge',
                    'reason' => get_string('rec_challenge_reason', 'local_cynaris_aitutor', $course['averageGrade']),
                    'action' => get_string('rec_challenge_action', 'local_cynaris_aitutor'),
                ];
            }
        }

        if (empty($items)) {
            $items[] = [
                'title' => get_string('rec_steady_title', 'local_cynaris_aitutor'),
                'priority' => 'Low',
                'category' => 'Consistency',
                'reason' => get_string('rec_steady_reason', 'local_cynaris_aitutor'),
                'action' => get_string('rec_steady_action', 'local_cynaris_aitutor'),
            ];
        }

        $avgtext = $snapshot['overallAverage'] !== null ? $snapshot['overallAverage'] . '%' : 'N/A';
        $summary = get_string('rec_summary_data', 'local_cynaris_aitutor', (object)[
            'courses' => $snapshot['enrolledCount'],
            'avg' => $avgtext,
            'completed' => $snapshot['completedCourses'],
            'tracked' => $snapshot['trackedCourses'],
        ]);

        return [
            'summary' => $summary,
            'recommendations' => array_slice($items, 0, 5),
        ];
    }
}
