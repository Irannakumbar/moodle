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
 * Student academic progress and Chart.js dataset helper for block_cynaris_stats.
 *
 * @package    block_cynaris_stats
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_cynaris_stats;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/gradelib.php');

/**
 * Retrieves real Moodle grade data for the logged-in user and prepares dashboard datasets.
 */
class progress_helper {
    /**
     * Build complete Student Progress Dashboard data for the current authenticated user.
     *
     * Strictly retrieves grades belonging only to $USER->id across courses returned
     * by enrol_get_my_courses(), respecting visibility and hidden/excluded grade flags.
     *
     * @param int $courseid Optional course ID for contextual navigation.
     * @return array Structured render context + JSON chart payload.
     */
    public static function get_student_progress_data(int $courseid = 0): array {
        global $DB, $SITE, $USER;

        if (!isloggedin() || isguestuser()) {
            return [
                'authorized' => false,
                'message' => get_string('loginrequired', 'block_cynaris_stats'),
            ];
        }

        // Load fresh user record via $DB->get_record() for accurate fullname display.
        $userrecord = $DB->get_record(
            'user',
            ['id' => (int)$USER->id, 'deleted' => 0],
            'id, firstname, lastname, firstnamephonetic, lastnamephonetic, middlename, alternatename',
            MUST_EXIST
        );
        $studentname = fullname($userrecord);

        // Retrieve only visible/accessible courses the current user is actively enrolled in.
        $mycourses = enrol_get_my_courses(['id', 'fullname', 'shortname', 'category', 'enablecompletion', 'visible']);
        $enrolledcount = count($mycourses);

        // Compute course completion progress across enrolled courses with completion enabled.
        $completionprogress = self::compute_completion_progress((int)$userrecord->id, $mycourses);

        // Fetch non-hidden, non-excluded grades for the logged-in student across enrolled courses.
        $graderecords = [];
        if (!empty($mycourses)) {
            $courseids = array_keys($mycourses);
            [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cid');
            $sql = "SELECT gg.id,
                           gg.itemid,
                           gg.userid,
                           gg.rawgrade,
                           gg.finalgrade,
                           gg.rawgrademax,
                           gg.rawgrademin,
                           gg.timecreated,
                           gg.timemodified,
                           gi.courseid,
                           gi.itemname,
                           gi.itemtype,
                           gi.itemmodule,
                           gi.grademax,
                           gi.grademin,
                           c.fullname AS coursefullname,
                           c.shortname AS courseshortname,
                           cat.name AS categoryname
                      FROM {grade_grades} gg
                      JOIN {grade_items} gi ON gi.id = gg.itemid
                      JOIN {course} c ON c.id = gi.courseid
                 LEFT JOIN {course_categories} cat ON cat.id = c.category
                     WHERE gg.userid = :userid
                       AND gg.finalgrade IS NOT NULL
                       AND gg.hidden = 0
                       AND gg.excluded = 0
                       AND gi.hidden = 0
                       AND gi.gradetype = :gradetype
                       AND gi.courseid {$insql}
                  ORDER BY COALESCE(gg.timemodified, gg.timecreated, 0) ASC, gg.id ASC";
            $params = array_merge($inparams, [
                'userid' => (int)$userrecord->id,
                'gradetype' => GRADE_TYPE_VALUE,
            ]);
            $graderecords = $DB->get_records_sql($sql, $params);
        }

        // Separate course-total grades (itemtype = 'course') from activity/manual grades.
        $activitygrades = [];
        $coursetotals = [];
        foreach ($graderecords as $record) {
            $pct = self::normalize_percentage($record);
            if ($pct === null) {
                continue;
            }
            $record->percentage = $pct;
            if ($record->itemtype === 'course') {
                $coursetotals[(int)$record->courseid] = $pct;
            } else if ($record->itemtype === 'mod' || $record->itemtype === 'manual') {
                $activitygrades[] = $record;
            }
        }

        $gradedcount = count($activitygrades);
        $percentages = array_map(static fn($r) => $r->percentage, $activitygrades);

        $hasgrades = $gradedcount > 0;
        $averagegrade = $hasgrades
            ? number_format(array_sum($percentages) / $gradedcount, 2) . '%'
            : get_string('unavailable', 'block_cynaris_stats');
        $highestgrade = $hasgrades
            ? number_format(max($percentages), 2) . '%'
            : get_string('unavailable', 'block_cynaris_stats');
        $lowestgrade = $hasgrades
            ? number_format(min($percentages), 2) . '%'
            : get_string('unavailable', 'block_cynaris_stats');

        // Build Chart 1: Performance by Course (Bar Chart).
        $coursechart = self::build_course_performance_chart($mycourses, $activitygrades, $coursetotals);

        // Build Chart 2: Grade Distribution (Doughnut Chart).
        $distributionchart = self::build_grade_distribution_chart($percentages);

        // Build Chart 3: Progress Over Time (Line Chart).
        $timelinechart = self::build_progress_over_time_chart($activitygrades);

        // Build Chart 4: Assignment Performance (Bar Chart).
        $assignmentchart = self::build_assignment_performance_chart($activitygrades);

        // Build recent graded assessments breakdown (including mod_quiz and mod_assign).
        $assessments = self::build_assessment_results_list($activitygrades);

        $chartpayload = [
            'coursePerformance' => $coursechart,
            'gradeDistribution' => $distributionchart,
            'progressOverTime' => $timelinechart,
            'assignmentPerformance' => $assignmentchart,
            'labels' => [
                'avgGradeAxis' => get_string('avggrade_axis', 'block_cynaris_stats'),
                'gradePercentAxis' => get_string('percentage_axis', 'block_cynaris_stats'),
            ],
        ];

        $siteid = !empty($SITE->id) ? (int)$SITE->id : SITEID;
        $backurl = ($courseid > $siteid)
            ? (new \moodle_url('/course/view.php', ['id' => $courseid]))->out(false)
            : (new \moodle_url('/my/'))->out(false);
        $backlabel = ($courseid > $siteid)
            ? get_string('backtocourse', 'block_cynaris_stats')
            : get_string('backtodashboard', 'block_cynaris_stats');

        return [
            'authorized' => true,
            'containerid' => 'cynaris-progress-dashboard',
            'title' => get_string('progressdashboard', 'block_cynaris_stats'),
            'studentname' => $studentname,
            'studentnamelabel' => get_string('studentname', 'block_cynaris_stats'),
            'enrolledcourses' => $enrolledcount,
            'enrolledcourseslabel' => get_string('enrolledcourses', 'block_cynaris_stats'),
            'gradedactivities' => $gradedcount,
            'gradedactivitieslabel' => get_string('gradedactivities', 'block_cynaris_stats'),
            'averagegrade' => $averagegrade,
            'averagegradelabel' => get_string('averagegrade', 'block_cynaris_stats'),
            'highestgrade' => $highestgrade,
            'highestgradelabel' => get_string('highestgrade', 'block_cynaris_stats'),
            'lowestgrade' => $lowestgrade,
            'lowestgradelabel' => get_string('lowestgrade', 'block_cynaris_stats'),
            'completionvalue' => $completionprogress['display'],
            'completionhint' => $completionprogress['hint'],
            'completionavailable' => $completionprogress['available'],
            'completionlabel' => get_string('completionprogress', 'block_cynaris_stats'),
            'hasgrades' => $hasgrades,
            'nogradesmessage' => get_string('nogradesyet', 'block_cynaris_stats'),
            'chartcourseheading' => get_string('chart_course_performance', 'block_cynaris_stats'),
            'chartdistheading' => get_string('chart_grade_distribution', 'block_cynaris_stats'),
            'charttimeheading' => get_string('chart_progress_over_time', 'block_cynaris_stats'),
            'chartassignheading' => get_string('chart_assignment_performance', 'block_cynaris_stats'),
            'hascoursedata' => $coursechart['hasData'],
            'hasdistdata' => $distributionchart['hasData'],
            'hastimedata' => $timelinechart['hasData'],
            'hasassigndata' => $assignmentchart['hasData'],
            'emptycoursemsg' => get_string('nogradesyet', 'block_cynaris_stats'),
            'emptydistmsg' => get_string('nogradesyet', 'block_cynaris_stats'),
            'emptytimemsg' => get_string('nohistoryyet', 'block_cynaris_stats'),
            'emptyassignmsg' => get_string('noassignmentsyet', 'block_cynaris_stats'),
            'chartjson' => json_encode($chartpayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
            'loadingchart' => get_string('loadingchart', 'block_cynaris_stats'),
            'assessmentsheading' => get_string('assessmentsheading', 'block_cynaris_stats'),
            'colactivity' => get_string('assessment_col_activity', 'block_cynaris_stats'),
            'colcourse' => get_string('assessment_col_course', 'block_cynaris_stats'),
            'coltype' => get_string('assessment_col_type', 'block_cynaris_stats'),
            'colscore' => get_string('assessment_col_score', 'block_cynaris_stats'),
            'coldate' => get_string('assessment_col_date', 'block_cynaris_stats'),
            'hasassessments' => !empty($assessments),
            'assessments' => $assessments,
            'noassessmentstext' => get_string('noassessments', 'block_cynaris_stats'),
            'backurl' => $backurl,
            'backlabel' => $backlabel,
        ];
    }

    /**
     * Normalize a grade_grades row to a 0-100 percentage safely.
     *
     * @param \stdClass $record Joined grade row.
     * @return float|null Normalized percentage or null if invalid scale.
     */
    protected static function normalize_percentage(\stdClass $record): ?float {
        $final = (float)$record->finalgrade;
        $max = (float)$record->rawgrademax;
        $min = (float)$record->rawgrademin;
        if ($max <= $min) {
            $max = (float)$record->grademax;
            $min = (float)$record->grademin;
        }
        $range = $max - $min;
        if ($range <= 0.0) {
            return null;
        }
        $pct = (($final - $min) / $range) * 100.0;
        return round(max(0.0, min(100.0, $pct)), 2);
    }

    /**
     * Compute course completion summary using Moodle's completion_info API.
     *
     * @param int $userid Current user ID.
     * @param array $mycourses Enrolled courses array.
     * @return array{available: bool, display: string, hint: string}
     */
    protected static function compute_completion_progress(int $userid, array $mycourses): array {
        if (!\completion_info::is_enabled_for_site()) {
            return [
                'available' => false,
                'display' => get_string('unavailable', 'block_cynaris_stats'),
                'hint' => get_string('completiondisabled', 'block_cynaris_stats'),
            ];
        }

        $trackable = 0;
        $completed = 0;
        foreach ($mycourses as $course) {
            $info = new \completion_info($course);
            if ($info->is_enabled()) {
                $trackable++;
                if ($info->is_course_complete($userid)) {
                    $completed++;
                }
            }
        }

        if ($trackable === 0) {
            return [
                'available' => false,
                'display' => get_string('unavailable', 'block_cynaris_stats'),
                'hint' => get_string('completiondisabled', 'block_cynaris_stats'),
            ];
        }

        $pct = round(($completed / $trackable) * 100);
        return [
            'available' => true,
            'display' => "{$completed} / {$trackable} ({$pct}%)",
            'hint' => '',
        ];
    }

    /**
     * Build Performance by Course bar chart dataset.
     *
     * @param array $mycourses Enrolled courses.
     * @param array $activitygrades Normalized activity grades.
     * @param array $coursetotals Course-level final grade percentages keyed by courseid.
     * @return array
     */
    protected static function build_course_performance_chart(
        array $mycourses,
        array $activitygrades,
        array $coursetotals
    ): array {
        $bycourse = [];
        foreach ($activitygrades as $grade) {
            $cid = (int)$grade->courseid;
            $bycourse[$cid][] = $grade->percentage;
        }

        $labels = [];
        $values = [];
        $orderedcourses = $mycourses;
        uasort($orderedcourses, static fn($a, $b) => (int)$a->id <=> (int)$b->id);
        foreach ($orderedcourses as $course) {
            $cid = (int)$course->id;
            $coursecontext = \context_course::instance($cid);
            $coursename = format_string($course->shortname ?: $course->fullname, true, [
                'context' => $coursecontext,
                'escape' => false,
            ]);
            if (isset($coursetotals[$cid])) {
                $labels[] = $coursename;
                $values[] = $coursetotals[$cid];
            } else if (!empty($bycourse[$cid])) {
                $labels[] = $coursename;
                $values[] = round(array_sum($bycourse[$cid]) / count($bycourse[$cid]), 2);
            }
        }

        return [
            'hasData' => !empty($values),
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * Build Grade Distribution doughnut chart dataset.
     *
     * @param float[] $percentages Activity grade percentages.
     * @return array
     */
    protected static function build_grade_distribution_chart(array $percentages): array {
        $excellent = 0;
        $good = 0;
        $average = 0;
        $needsimprovement = 0;

        foreach ($percentages as $pct) {
            if ($pct >= 85.0) {
                $excellent++;
            } else if ($pct >= 70.0) {
                $good++;
            } else if ($pct >= 50.0) {
                $average++;
            } else {
                $needsimprovement++;
            }
        }

        return [
            'hasData' => !empty($percentages),
            'labels' => [
                get_string('dist_excellent', 'block_cynaris_stats'),
                get_string('dist_good', 'block_cynaris_stats'),
                get_string('dist_average', 'block_cynaris_stats'),
                get_string('dist_needs_improvement', 'block_cynaris_stats'),
            ],
            'values' => [$excellent, $good, $average, $needsimprovement],
        ];
    }

    /**
     * Build Progress Over Time line chart dataset using graded timestamps.
     *
     * @param array $activitygrades Chronologically ordered activity grades.
     * @return array
     */
    protected static function build_progress_over_time_chart(array $activitygrades): array {
        $labels = [];
        $values = [];
        $dateformat = get_string('strftimedateshort', 'langconfig');

        foreach ($activitygrades as $grade) {
            $ts = !empty($grade->timemodified) ? (int)$grade->timemodified : (int)$grade->timecreated;
            if ($ts <= 0) {
                continue;
            }
            $coursecontext = \context_course::instance((int)$grade->courseid);
            $itemname = !empty($grade->itemname)
                ? format_string($grade->itemname, true, ['context' => $coursecontext, 'escape' => false])
                : '';
            $datestr = userdate($ts, $dateformat);
            $labels[] = $itemname !== '' ? "{$datestr} ({$itemname})" : $datestr;
            $values[] = $grade->percentage;
        }

        return [
            'hasData' => !empty($values),
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * Build Assignment Performance bar chart dataset.
     *
     * @param array $activitygrades Activity grade records.
     * @return array
     */
    protected static function build_assignment_performance_chart(array $activitygrades): array {
        $labels = [];
        $values = [];
        $sorted = $activitygrades;
        usort($sorted, static fn($a, $b) => (int)$a->itemid <=> (int)$b->itemid);

        foreach ($sorted as $grade) {
            if ($grade->itemmodule !== 'assign') {
                continue;
            }
            $coursecontext = \context_course::instance((int)$grade->courseid);
            $label = !empty($grade->itemname)
                ? format_string($grade->itemname, true, ['context' => $coursecontext, 'escape' => false])
                : get_string('pluginname', 'mod_assign');
            $labels[] = $label;
            $values[] = $grade->percentage;
        }

        return [
            'hasData' => !empty($values),
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * Build a structured list of recent graded assessments (quizzes, assignments, manual items).
     *
     * @param array $activitygrades Normalized activity grade rows.
     * @return array
     */
    protected static function build_assessment_results_list(array $activitygrades): array {
        $items = [];
        $dateformat = get_string('strftimedateshort', 'langconfig');
        $ordered = array_reverse($activitygrades);

        foreach (array_slice($ordered, 0, 10) as $grade) {
            $coursecontext = \context_course::instance((int)$grade->courseid);
            $ts = !empty($grade->timemodified) ? (int)$grade->timemodified : (int)$grade->timecreated;
            $type = !empty($grade->itemmodule) ? ucfirst((string)$grade->itemmodule) : ucfirst((string)$grade->itemtype);
            $items[] = [
                'activity' => !empty($grade->itemname)
                    ? format_string($grade->itemname, true, ['context' => $coursecontext, 'escape' => false])
                    : $type,
                'course' => format_string($grade->courseshortname ?: $grade->coursefullname, true, [
                    'context' => $coursecontext,
                    'escape' => false,
                ]),
                'type' => $type,
                'score' => number_format($grade->percentage, 2) . '%',
                'date' => $ts > 0 ? userdate($ts, $dateformat) : get_string('unavailable', 'block_cynaris_stats'),
            ];
        }

        return $items;
    }
}
