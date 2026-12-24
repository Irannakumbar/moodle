# W7D2: CIA Mentor Review Interactions

> **Status:** **NOT SUBMITTED YET** — The two CIA Full Stack / Role Mentor Mode prompts below are prepared for manual submission. No CIA feedback has been fabricated or recorded yet.

---

## Interaction 1 — Architecture Review (Prompt Ready to Submit)

**Prompt to submit to CIA Full Stack / Role Mentor Mode:**
```text
Please review my W7D2 Moodle Database Architecture deliverable (Moodle 5.2.6+ on PostgreSQL 16.15, prefix mdl_):
1. Schema analysis in docs/week7/day2/database-schema.md covering mdl_course, mdl_user, mdl_grade_grades (linked via mdl_grade_items), mdl_course_completions, and legacy mdl_log vs active mdl_logstore_standard_log.
2. ER diagram in docs/week7/day2/moodle-er-diagram.md distinguishing PostgreSQL PRIMARY KEY / UNIQUE constraints from Moodle's application-enforced logical foreign keys.
3. Explain whether my distinction between legacy mdl_log (0 rows, logstore_legacy disabled) and mdl_logstore_standard_log (1,111 rows, tool_log.enabled_stores='logstore_standard') is accurate and whether anything important is missing.
```

**Actual CIA Feedback:**
*(Pending manual submission — paste actual CIA response here.)*

**Changes Made Based on Feedback:**
*(Pending)*

---

## Interaction 2 — SQL Code Review (Prompt Ready to Submit)

**Prompt to submit to CIA Full Stack / Role Mentor Mode:**
```text
Please perform an SQL code review on my three PostgreSQL 16 queries in docs/week7/day2/queries.sql for Moodle 5.2.6+:
1. Query A (Students + Course Completion Status): joins mdl_user -> mdl_user_enrolments -> mdl_enrol -> mdl_course -> mdl_context (contextlevel=50) -> mdl_role_assignments -> mdl_role (shortname='student') + LEFT JOIN mdl_course_completions.
2. Query B (Average Grade Per Course): joins mdl_course -> LEFT JOIN mdl_grade_items (itemtype='course') -> LEFT JOIN mdl_grade_grades (finalgrade IS NOT NULL, hidden=0, excluded=0) using ROUND(AVG(gg.finalgrade), 2) and COUNT(DISTINCT gg.userid).
3. Query C (Last 7 Days Logins): queries mdl_logstore_standard_log for eventname='\core\event\user_loggedin' with EXTRACT(EPOCH FROM (NOW() - INTERVAL '7 days'))::bigint.

Please review JOIN correctness, NULL handling, duplicate prevention, PostgreSQL performance/index usage, and Moodle compatibility.
```

**Actual CIA Feedback:**
*(Pending manual submission — paste actual CIA response here.)*

**Changes Made Based on Feedback:**
*(Pending)*
