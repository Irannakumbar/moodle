# W7D2: SQL Query Execution & Test Results

- **Database:** PostgreSQL `16.15` (`dbname = 'moodle'`, `prefix = 'mdl_'`)
- **Moodle Version:** `5.2.6+ (Build: 20261208)` (`MOODLE_502_STABLE`)
- **SQL File Tested:** [queries.sql](queries.sql)
- **Raw Execution Output:** [all-queries-output.txt](evidence/queries/all-queries-output.txt)
- **Command Used:** `psql -h localhost -U moodleuser -d moodle -v ON_ERROR_STOP=1 -f docs/week7/day2/queries.sql`

---

## Summary Table

| Query | Objective | Execution Status | Rows Returned | Notes |
|---|---|---|---|---|
| **Query A** | Students + Course Completion Status | **PASSED** | `1` row | Caught & fixed PostgreSQL `SELECT DISTINCT` + `ORDER BY` rule during testing |
| **Query B** | Average Grade Per Course | **PASSED** | `1` row | `mdl_grade_items` & `mdl_grade_grades` currently empty (`0` graded users, `NULL` average) |
| **Query C** | Login Activity — Last 7 Days | **PASSED** | `1` row | Queries `mdl_logstore_standard_log` (`\core\event\user_loggedin`) dynamically |

---

## Query A: Students + Course Completion Status

- **Execution Status:** **PASSED**
- **Actual Output:**
  ```text
   userid |  student_name   |   username   |        email        | course_id |               course_name               | course_shortname | completion_unix_timestamp | completion_timestamp | completion_status
  --------+-----------------+--------------+---------------------+-----------+-----------------------------------------+------------------+---------------------------+----------------------+-------------------
        3 | Cynaris Teacher | w7d1_teacher | teacher@example.com |         2 | Cynaris Full Stack Development Training | CYNARIS-W7D1     |                           |                      | Not Started
  (1 row)
  ```
- **Verification & Edge-Case Analysis:**
  - **Role accuracy:** Correctly filters via `mdl_context` (`contextlevel = 50`) → `mdl_role_assignments` → `mdl_role` (`shortname = 'student'`). Notice `admin` (who holds `editingteacher`) was excluded, and `w7d1_teacher` appeared only because its W7D1 course role currently remains `student` while `w7d1_student` is not yet enrolled.
  - **NULL / empty handling:** `LEFT JOIN mdl_course_completions` ensures students without completion rows still appear as `'Not Started'` with `NULL` timestamps.
  - **Duplicate prevention:** Added `SELECT DISTINCT` so a student enrolled via multiple enrolment methods in one course does not duplicate.
  - **Correction made during testing:** Initial `SELECT DISTINCT` failed in PostgreSQL with `ERROR: for SELECT DISTINCT, ORDER BY expressions must appear in select list` (`u.lastname`, `u.firstname` were not standalone SELECT expressions). Fixed to `ORDER BY c.id, student_name, u.id;` and re-verified cleanly.

---

## Query B: Average Grade Per Course

- **Execution Status:** **PASSED**
- **Actual Output:**
  ```text
   course_id |               course_name               | course_shortname | average_final_grade | graded_users_count
  -----------+-----------------------------------------+------------------+---------------------+--------------------
           2 | Cynaris Full Stack Development Training | CYNARIS-W7D1     |                     |                  0
  (1 row)
  ```
- **Verification & Edge-Case Analysis:**
  - **Schema relationship:** Joins `mdl_course` ← `mdl_grade_items` (`courseid`) ← `mdl_grade_grades` (`itemid`), because `mdl_grade_grades` has no `courseid` column.
  - **Aggregation correctness:** Filters `gi.itemtype = 'course'` so the calculation averages each student's **course-level final grade** (`mdl_grade_grades.finalgrade`), avoiding mixing activity-level scores with course totals.
  - **Empty / NULL handling:** `mdl_grade_items` and `mdl_grade_grades` currently contain `0` rows (no graded activities exist yet in `CYNARIS-W7D1`). `LEFT JOIN` preserves the course row, `ROUND(AVG(gg.finalgrade), 2)` safely returns `NULL` rather than misleadingly showing `0`, and `COUNT(DISTINCT gg.userid)` accurately reports `0` graded users.
  - **Hidden & excluded grades:** Excludes `hidden <> 0` and `excluded <> 0` so concealed or excluded scores do not skew averages.

---

## Query C: Login Activity — Last 7 Days

- **Execution Status:** **PASSED**
- **Actual Output:**
  ```text
   user_id | username | full_name  | login_unix_timestamp |      login_timestamp      |   ip_address    | origin |         eventname
  ---------+----------+------------+----------------------+---------------------------+-----------------+--------+---------------------------
         2 | admin    | Admin User |           1797264991 | 2026-12-14 21:46:31+05:30 | 0:0:0:0:0:0:0:1 | web    | \core\event\user_loggedin
  (1 row)
  ```
- **Verification & Edge-Case Analysis:**
  - **Legacy vs. modern store:** Confirmed `mdl_log` has `0` rows (`logstore_legacy` disabled) and `mdl_logstore_standard_log` has `1,111` rows (`tool_log.enabled_stores = 'logstore_standard'`).
  - **Dynamic 7-day filter:** Uses PostgreSQL `EXTRACT(EPOCH FROM (NOW() - INTERVAL '7 days'))::bigint` with zero hardcoded dates, ordered by `l.timecreated DESC`.
  - **Timestamp conversion:** `to_timestamp(l.timecreated)` converts Moodle's `bigint` Unix epoch to timezone-aware PostgreSQL `timestamptz`.
