-- ============================================================================
-- W7D2: Moodle Architecture - Core Database SQL Queries (PostgreSQL 16)
-- Database: moodle | Prefix: mdl_ | Moodle: 5.2.6+ (MOODLE_502_STABLE)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- QUERY A: Students + Course Completion Status
-- ----------------------------------------------------------------------------
-- Purpose:
--   Displays students enrolled in Moodle courses and their course completion
--   status. Uses role assignments in CONTEXT_COURSE (contextlevel = 50) to
--   identify users with the 'student' role rather than assuming all enrolled
--   users are students. Uses LEFT JOIN on mdl_course_completions so students
--   without completion records still appear.
-- ----------------------------------------------------------------------------
SELECT DISTINCT
    u.id AS userid,
    CONCAT(u.firstname, ' ', u.lastname) AS student_name,
    u.username,
    u.email,
    c.id AS course_id,
    c.fullname AS course_name,
    c.shortname AS course_shortname,
    cc.timecompleted AS completion_unix_timestamp,
    CASE
        WHEN cc.timecompleted IS NOT NULL AND cc.timecompleted > 0
            THEN to_timestamp(cc.timecompleted)
        ELSE NULL
    END AS completion_timestamp,
    CASE
        WHEN cc.timecompleted IS NOT NULL AND cc.timecompleted > 0 THEN 'Completed'
        WHEN cc.timestarted IS NOT NULL AND cc.timestarted > 0 THEN 'In Progress'
        ELSE 'Not Started'
    END AS completion_status
FROM mdl_user u
JOIN mdl_user_enrolments ue
    ON ue.userid = u.id
   AND ue.status = 0
JOIN mdl_enrol e
    ON e.id = ue.enrolid
   AND e.status = 0
JOIN mdl_course c
    ON c.id = e.courseid
   AND c.id <> 1
JOIN mdl_context ctx
    ON ctx.instanceid = c.id
   AND ctx.contextlevel = 50
JOIN mdl_role_assignments ra
    ON ra.contextid = ctx.id
   AND ra.userid = u.id
JOIN mdl_role r
    ON r.id = ra.roleid
   AND r.shortname = 'student'
LEFT JOIN mdl_course_completions cc
    ON cc.userid = u.id
   AND cc.course = c.id
WHERE u.deleted = 0
  AND u.suspended = 0
ORDER BY c.id, student_name, u.id;


-- ----------------------------------------------------------------------------
-- QUERY B: Average Grade Per Course
-- ----------------------------------------------------------------------------
-- Purpose:
--   Calculates the average course-level final grade and number of graded users
--   for each course.
-- Design Notes:
--   1. Joins mdl_grade_grades -> mdl_grade_items -> mdl_course because
--      mdl_grade_grades does not have a direct courseid column.
--   2. Filters gi.itemtype = 'course' so each student's overall course total
--      is averaged once per course (preventing distortion from mixing multiple
--      individual activity items with course totals).
--   3. Excludes NULL finalgrade values, hidden items/grades (hidden = 0), and
--      excluded grades (excluded = 0). COUNT(DISTINCT gg.userid) prevents NULL
--      grades from inflating graded user counts.
-- ----------------------------------------------------------------------------
SELECT
    c.id AS course_id,
    c.fullname AS course_name,
    c.shortname AS course_shortname,
    ROUND(AVG(gg.finalgrade), 2) AS average_final_grade,
    COUNT(DISTINCT gg.userid) AS graded_users_count
FROM mdl_course c
LEFT JOIN mdl_grade_items gi
    ON gi.courseid = c.id
   AND gi.itemtype = 'course'
   AND gi.hidden = 0
LEFT JOIN mdl_grade_grades gg
    ON gg.itemid = gi.id
   AND gg.finalgrade IS NOT NULL
   AND gg.hidden = 0
   AND gg.excluded = 0
WHERE c.id <> 1
GROUP BY c.id, c.fullname, c.shortname
ORDER BY c.id;


-- ----------------------------------------------------------------------------
-- QUERY C: Login Activity — Last 7 Days (Modern Moodle Logging)
-- ----------------------------------------------------------------------------
-- Purpose:
--   Retrieves Moodle user login events during the previous 7 days using the
--   active modern event log table (mdl_logstore_standard_log).
-- Logging Note:
--   In Moodle 5.2.6+ (with tool_log.enabled_stores = 'logstore_standard'),
--   legacy mdl_log contains 0 rows. Login events are emitted as
--   '\core\event\user_loggedin' in mdl_logstore_standard_log.
-- PostgreSQL Timestamp Note:
--   NOW() - INTERVAL '7 days' computes a dynamic rolling 7-day boundary, and
--   EXTRACT(EPOCH FROM ...)::bigint converts it to a Unix epoch integer to
--   compare against mdl_logstore_standard_log.timecreated.
-- ----------------------------------------------------------------------------
SELECT
    u.id AS user_id,
    u.username,
    CONCAT(u.firstname, ' ', u.lastname) AS full_name,
    l.timecreated AS login_unix_timestamp,
    to_timestamp(l.timecreated) AS login_timestamp,
    l.ip AS ip_address,
    l.origin,
    l.eventname
FROM mdl_logstore_standard_log l
JOIN mdl_user u
    ON u.id = l.userid
WHERE l.eventname = '\core\event\user_loggedin'
  AND l.timecreated >= EXTRACT(EPOCH FROM (NOW() - INTERVAL '7 days'))::bigint
ORDER BY l.timecreated DESC;

-- Legacy mdl_log equivalent (for reference when logstore_legacy is enabled):
-- SELECT u.id, u.username, CONCAT(u.firstname, ' ', u.lastname) AS full_name,
--        to_timestamp(l."time") AS login_timestamp, l.ip
-- FROM mdl_log l
-- JOIN mdl_user u ON u.id = l.userid
-- WHERE l.module = 'user' AND l.action = 'login'
--   AND l."time" >= EXTRACT(EPOCH FROM (NOW() - INTERVAL '7 days'))::bigint
-- ORDER BY l."time" DESC;
