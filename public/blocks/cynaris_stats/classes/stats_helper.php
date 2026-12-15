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
 * Helper class for computing permission-scoped Moodle statistics for block_cynaris_stats.
 *
 * @package    block_cynaris_stats
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_cynaris_stats;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/completionlib.php');

/**
 * Computes permission-aware statistics using Moodle APIs and parameterized $DB queries.
 */
class stats_helper {
    /**
     * Return the site course ID safely across live and test environments.
     *
     * @return int
     */
    protected static function get_site_id(): int {
        global $SITE;

        return !empty($SITE->id) ? (int)$SITE->id : SITEID;
    }

    /**
     * Build template data for the statistics dashboard in the given context.
     *
     * @param \context $pagecontext Current page context.
     * @param \stdClass $course Current course record.
     * @return array Structured render context for templates/stats_dashboard.mustache.
     */
    public static function get_dashboard_data(\context $pagecontext, \stdClass $course): array {
        global $CFG, $DB, $OUTPUT, $USER;

        if (!isloggedin() || isguestuser()) {
            return [
                'authorized' => false,
                'message' => get_string('loginrequired', 'block_cynaris_stats'),
            ];
        }

        $siteid = self::get_site_id();
        $systemcontext = \context_system::instance();
        $canviewglobal = has_capability('block/cynaris_stats:viewglobalstats', $systemcontext);
        $iscoursescope = ((int)$course->id !== $siteid);

        if ($iscoursescope) {
            $coursecontext = \context_course::instance($course->id);
            $canaccesscourse = is_enrolled($coursecontext, $USER, '', true)
                || has_capability('moodle/course:view', $coursecontext)
                || $canviewglobal;
            if (!$canaccesscourse) {
                return [
                    'authorized' => false,
                    'message' => get_string('nopermission', 'block_cynaris_stats'),
                ];
            }
            $scopelabel = get_string(
                'scope_course',
                'block_cynaris_stats',
                format_string($course->shortname, true, ['context' => $coursecontext, 'escape' => false])
            );
        } else if ($canviewglobal) {
            $scopelabel = get_string('scope_global', 'block_cynaris_stats');
        } else {
            $scopelabel = get_string('scope_personal', 'block_cynaris_stats');
        }

        // Card 1: Total courses (site-wide for admins on Dashboard/Site Home, otherwise user's visible enrolled courses).
        if ($canviewglobal && !$iscoursescope) {
            $coursesvalue = (string)$DB->count_records_select('course', 'id <> :siteid', ['siteid' => $siteid]);
            $courseslabel = get_string('totalcourses', 'block_cynaris_stats');
            $coursesavailable = true;
        } else {
            $mycourses = enrol_get_my_courses(['id', 'visible']);
            $coursesvalue = (string)count($mycourses);
            $courseslabel = get_string('mycourses', 'block_cynaris_stats');
            $coursesavailable = true;
        }

        // Card 2: Enrolled participants.
        $participantsavailable = false;
        $participantsvalue = get_string('unavailable', 'block_cynaris_stats');
        $participantshints = get_string('restrictedstat', 'block_cynaris_stats');

        if ($iscoursescope) {
            $coursecontext = \context_course::instance($course->id);
            if (has_capability('moodle/course:viewparticipants', $coursecontext)) {
                $participantsvalue = (string)count_enrolled_users($coursecontext, '', 0, true);
                $participantsavailable = true;
                $participantshints = '';
            }
        } else if ($canviewglobal) {
            $sql = "SELECT COUNT(DISTINCT ue.userid)
                      FROM {user_enrolments} ue
                      JOIN {enrol} e ON e.id = ue.enrolid
                      JOIN {user} u ON u.id = ue.userid
                     WHERE ue.status = :uestatus
                       AND e.status = :estatus
                       AND e.courseid <> :siteid
                       AND u.deleted = 0";
            $params = [
                'uestatus' => ENROL_USER_ACTIVE,
                'estatus' => ENROL_INSTANCE_ENABLED,
                'siteid' => $siteid,
            ];
            $participantsvalue = (string)$DB->count_records_sql($sql, $params);
            $participantsavailable = true;
            $participantshints = '';
        }

        // Card 3: Total users (strictly restricted to users with site-wide viewglobalstats capability).
        $usersavailable = false;
        $usersvalue = get_string('unavailable', 'block_cynaris_stats');
        $usershint = get_string('restrictedstat', 'block_cynaris_stats');

        if ($canviewglobal) {
            $guestid = isset($CFG->siteguest) ? (int)$CFG->siteguest : 1;
            $usercount = $DB->count_records_select(
                'user',
                'deleted = 0 AND confirmed = 1 AND id <> :guestid',
                ['guestid' => $guestid]
            );
            $usersvalue = (string)$usercount;
            $usersavailable = true;
            $usershint = '';
        }

        // Card 4: Course completion statistics.
        [$completedavailable, $completedlabel, $completedvalue, $completedhint] = self::get_completion_metric(
            $course,
            $iscoursescope,
            $canviewglobal
        );

        // Section 5: Recent activity (last 7 days).
        $activity = self::get_recent_activity($course, $iscoursescope, $canviewglobal);

        $cards = [
            [
                'label' => $courseslabel,
                'value' => $coursesvalue,
                'available' => $coursesavailable,
                'hint' => '',
                'icon' => $OUTPUT->pix_icon('i/course', $courseslabel, 'core'),
            ],
            [
                'label' => get_string('enrolledparticipants', 'block_cynaris_stats'),
                'value' => $participantsvalue,
                'available' => $participantsavailable,
                'hint' => $participantshints,
                'icon' => $OUTPUT->pix_icon('i/users', get_string('enrolledparticipants', 'block_cynaris_stats'), 'core'),
            ],
            [
                'label' => get_string('totalusers', 'block_cynaris_stats'),
                'value' => $usersvalue,
                'available' => $usersavailable,
                'hint' => $usershint,
                'icon' => $OUTPUT->pix_icon('i/user', get_string('totalusers', 'block_cynaris_stats'), 'core'),
            ],
            [
                'label' => $completedlabel,
                'value' => $completedvalue,
                'available' => $completedavailable,
                'hint' => $completedhint,
                'icon' => $OUTPUT->pix_icon('i/completion-auto-y', $completedlabel, 'core'),
            ],
        ];

        return [
            'authorized' => true,
            'heading' => get_string('statsheading', 'block_cynaris_stats'),
            'scopelabel' => $scopelabel,
            'cards' => $cards,
            'recentactivityheading' => get_string('recentactivity', 'block_cynaris_stats'),
            'activityavailable' => $activity['available'],
            'activitysummary' => $activity['summary'],
            'loginsummary' => $activity['loginsummary'],
            'hasactivities' => !empty($activity['items']),
            'activities' => $activity['items'],
            'emptyactivitytext' => $activity['emptytext'],
        ];
    }

    /**
     * Compute completion statistic respecting site/course completion settings and user permissions.
     *
     * @param \stdClass $course Current course.
     * @param bool $iscoursescope True if inside a non-site course.
     * @param bool $canviewglobal True if user holds site-level global stats capability.
     * @return array [bool $available, string $label, string $value, string $hint]
     */
    protected static function get_completion_metric(\stdClass $course, bool $iscoursescope, bool $canviewglobal): array {
        global $DB, $USER;

        $label = $iscoursescope
            ? get_string('coursecompletions', 'block_cynaris_stats')
            : get_string('completedcourses', 'block_cynaris_stats');

        if (!\completion_info::is_enabled_for_site()) {
            return [
                false,
                $label,
                get_string('unavailable', 'block_cynaris_stats'),
                get_string('completiondisabled', 'block_cynaris_stats'),
            ];
        }

        if ($iscoursescope) {
            $completioninfo = new \completion_info($course);
            if (!$completioninfo->is_enabled()) {
                return [
                    false,
                    $label,
                    get_string('unavailable', 'block_cynaris_stats'),
                    get_string('completiondisabled', 'block_cynaris_stats'),
                ];
            }

            $coursecontext = \context_course::instance($course->id);
            if (has_capability('report/completion:view', $coursecontext)
                    || has_capability('moodle/course:update', $coursecontext)
                    || $canviewglobal) {
                $sql = "SELECT COUNT(cc.id)
                          FROM {course_completions} cc
                          JOIN {user} u ON u.id = cc.userid
                         WHERE cc.course = :courseid
                           AND cc.timecompleted IS NOT NULL
                           AND cc.timecompleted > 0
                           AND u.deleted = 0";
                $count = $DB->count_records_sql($sql, ['courseid' => $course->id]);
                return [true, $label, (string)$count, ''];
            }

            $iscomplete = $completioninfo->is_course_complete($USER->id) ? 1 : 0;
            return [true, get_string('completedcourses', 'block_cynaris_stats'), (string)$iscomplete, ''];
        }

        if ($canviewglobal) {
            $sql = "SELECT COUNT(cc.id)
                      FROM {course_completions} cc
                      JOIN {course} c ON c.id = cc.course
                      JOIN {user} u ON u.id = cc.userid
                     WHERE c.id <> :siteid
                       AND cc.timecompleted IS NOT NULL
                       AND cc.timecompleted > 0
                       AND u.deleted = 0";
            $count = $DB->count_records_sql($sql, ['siteid' => self::get_site_id()]);
            return [true, $label, (string)$count, ''];
        }

        $sql = "SELECT COUNT(cc.id)
                  FROM {course_completions} cc
                  JOIN {course} c ON c.id = cc.course
                 WHERE cc.userid = :userid
                   AND c.id <> :siteid
                   AND c.visible = 1
                   AND cc.timecompleted IS NOT NULL
                   AND cc.timecompleted > 0";
        $count = $DB->count_records_sql($sql, ['userid' => $USER->id, 'siteid' => self::get_site_id()]);
        return [true, $label, (string)$count, ''];
    }

    /**
     * Fetch recent activity over the last 7 days from mdl_logstore_standard_log without leaking PII.
     *
     * @param \stdClass $course Current course.
     * @param bool $iscoursescope True if inside a non-site course.
     * @param bool $canviewglobal True if user holds site-level global stats capability.
     * @return array
     */
    protected static function get_recent_activity(\stdClass $course, bool $iscoursescope, bool $canviewglobal): array {
        global $DB, $USER;

        $enabledstores = (string)get_config('tool_log', 'enabled_stores');
        $hasstandardlog = $DB->get_manager()->table_exists('logstore_standard_log')
            && (strpos($enabledstores, 'logstore_standard') !== false);

        if (!$hasstandardlog) {
            return [
                'available' => false,
                'summary' => '',
                'loginsummary' => '',
                'items' => [],
                'emptytext' => get_string('activitylogunavailable', 'block_cynaris_stats'),
            ];
        }

        $since = time() - (7 * DAYSECS);
        $items = [];
        $loginsummary = '';

        if ($iscoursescope) {
            $coursecontext = \context_course::instance($course->id);
            $canviewcourseevents = has_capability('moodle/course:update', $coursecontext) || $canviewglobal;
            if ($canviewcourseevents) {
                $eventcount = $DB->count_records_select(
                    'logstore_standard_log',
                    'courseid = :courseid AND timecreated >= :since',
                    ['courseid' => $course->id, 'since' => $since]
                );
                $sql = "SELECT l.id, l.component, l.action, l.target, l.timecreated
                          FROM {logstore_standard_log} l
                         WHERE l.courseid = :courseid
                           AND l.timecreated >= :since
                      ORDER BY l.timecreated DESC";
                $records = $DB->get_records_sql($sql, ['courseid' => $course->id, 'since' => $since], 0, 5);
            } else {
                $eventcount = $DB->count_records_select(
                    'logstore_standard_log',
                    'courseid = :courseid AND userid = :userid AND timecreated >= :since',
                    ['courseid' => $course->id, 'userid' => $USER->id, 'since' => $since]
                );
                $sql = "SELECT l.id, l.component, l.action, l.target, l.timecreated
                          FROM {logstore_standard_log} l
                         WHERE l.courseid = :courseid
                           AND l.userid = :userid
                           AND l.timecreated >= :since
                      ORDER BY l.timecreated DESC";
                $records = $DB->get_records_sql(
                    $sql,
                    ['courseid' => $course->id, 'userid' => $USER->id, 'since' => $since],
                    0,
                    5
                );
            }
        } else if ($canviewglobal) {
            $eventcount = $DB->count_records_select(
                'logstore_standard_log',
                'timecreated >= :since',
                ['since' => $since]
            );
            $logincount = $DB->count_records_select(
                'logstore_standard_log',
                'eventname = :eventname AND timecreated >= :since',
                ['eventname' => '\\core\\event\\user_loggedin', 'since' => $since]
            );
            $loginsummary = get_string('recentlogins', 'block_cynaris_stats', $logincount);

            $sql = "SELECT l.id, l.component, l.action, l.target, l.timecreated, c.shortname AS coursename
                      FROM {logstore_standard_log} l
                 LEFT JOIN {course} c ON c.id = l.courseid
                     WHERE l.timecreated >= :since
                  ORDER BY l.timecreated DESC";
            $records = $DB->get_records_sql($sql, ['since' => $since], 0, 5);
        } else {
            // Ordinary users on Dashboard/Site Home only see their own activity events.
            $eventcount = $DB->count_records_select(
                'logstore_standard_log',
                'userid = :userid AND timecreated >= :since',
                ['userid' => $USER->id, 'since' => $since]
            );
            $sql = "SELECT l.id, l.component, l.action, l.target, l.timecreated, c.shortname AS coursename
                      FROM {logstore_standard_log} l
                 LEFT JOIN {course} c ON c.id = l.courseid
                     WHERE l.userid = :userid
                       AND l.timecreated >= :since
                       AND (c.id IS NULL OR c.visible = 1)
                  ORDER BY l.timecreated DESC";
            $records = $DB->get_records_sql($sql, ['userid' => $USER->id, 'since' => $since], 0, 5);
        }

        foreach ($records as $record) {
            $summarytext = trim($record->target . ' ' . $record->action);
            if (!empty($record->coursename)) {
                $summarytext .= ' (' . format_string($record->coursename, true, ['escape' => false]) . ')';
            }
            $items[] = [
                'description' => $summarytext,
                'component' => $record->component,
                'time' => userdate((int)$record->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            ];
        }

        return [
            'available' => true,
            'summary' => get_string('recentactivitycount', 'block_cynaris_stats', $eventcount),
            'loginsummary' => $loginsummary,
            'items' => $items,
            'emptytext' => get_string('norecentactivity', 'block_cynaris_stats'),
        ];
    }
}
