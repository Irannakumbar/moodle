# W7D2 — Moodle Architecture: Five Core Database Tables

## 1. Introduction to Moodle Architecture

Moodle stores its core platform data in a relational database (PostgreSQL `16.15` in this local environment, using prefix `mdl_` and `490` initialized tables in Moodle `5.2.6+`). Rather than relying on database-level foreign keys, Moodle defines tables via XMLDB (`install.xml`) with primary keys and indexes, while enforcing cross-table relationships and cascading deletes inside PHP core APIs.

---

## 2. Purpose of the Five Core Tables

1. **`mdl_course`**: Stores course catalog definitions, formatting, visibility, dates, and completion toggles.
2. **`mdl_user`**: Stores user accounts, authentication plugins, contact fields, account status flags, and login timestamps.
3. **`mdl_grade_grades`**: Stores individual student grade records (`rawgrade`, `finalgrade`, locking, exclusion) per grade item.
4. **`mdl_course_completions`**: Tracks user completion status and completion timestamps at the whole-course level.
5. **`mdl_log` (and modern `mdl_logstore_standard_log`)**: `mdl_log` is Moodle's legacy activity log table (`0` rows when `logstore_legacy` is disabled), while `mdl_logstore_standard_log` is the active modern Events 2 store (`1,111` rows).

---

## 3. Table-by-Table Explanations

- **`mdl_course`** (`38` columns): Links to categories via `category` → `mdl_course_categories.id`. User access is *not* stored here; it flows through `mdl_enrol` and `mdl_user_enrolments`. Visibility uses `visible` (`1` = shown, `0` = hidden) and `visibleold`.
- **`mdl_user`** (`47` columns): Identifies users uniquely by `(mnethostid, username)` and `id`. Stores account health (`confirmed`, `deleted`, `suspended`) and access history (`firstaccess`, `lastaccess`, `lastlogin`, `currentlogin`, `lastip`), **not** course roles.
- **`mdl_grade_grades`** (`24` columns): Records `rawgrade` (raw activity score) and `finalgrade` (computed/overridden grade). Does **not** contain `courseid`; links via `itemid` → `mdl_grade_items.id` → `mdl_grade_items.courseid`.
- **`mdl_course_completions`** (`7` columns): Tracks course-level completion (`timeenrolled`, `timestarted`, `timecompleted`, `reaggregate`) with unique `(userid, course)`. Separate from per-activity completion (`mdl_course_modules_completion`).
- **`mdl_log` vs `mdl_logstore_standard_log`**: Legacy `mdl_log` (`10` columns) stored flat `(module, action, cmid, url, info)`. Modern `mdl_logstore_standard_log` (`21` columns) captures `\core\event\base` events with `eventname`, `component`, `action`, `target`, `crud`, `edulevel`, and context fields (`contextid`, `contextlevel`, `contextinstanceid`).

*(Full column types, nullability, defaults, and indexes are documented in [database-schema.md](database-schema.md).)*

---

## 4. Important Database Columns

- `mdl_course`: `id`, `category`, `fullname`, `shortname`, `summary`, `startdate`, `enddate`, `visible`, `enablecompletion`, `timecreated`, `timemodified`
- `mdl_user`: `id`, `username`, `firstname`, `lastname`, `email`, `confirmed`, `suspended`, `deleted`, `timecreated`, `lastaccess`
- `mdl_grade_grades`: `id`, `itemid`, `userid`, `rawgrade`, `finalgrade`, `hidden`, `locked`, `excluded`, `timecreated`, `timemodified`
- `mdl_course_completions`: `id`, `userid`, `course`, `timeenrolled`, `timestarted`, `timecompleted`, `reaggregate`
- `mdl_log` / `mdl_logstore_standard_log`: `id`, `time` / `timecreated`, `userid`, `course` / `courseid`, `ip`, `action`, `eventname`, `contextid`, `contextlevel`

---

## 5. Relationships Between Tables

- `mdl_course (1) ──< (N) mdl_course_completions` via `mdl_course_completions.course = mdl_course.id`
- `mdl_user (1) ──< (N) mdl_course_completions` via `mdl_course_completions.userid = mdl_user.id`
- `mdl_course (1) ──< (N) mdl_grade_items` via `mdl_grade_items.courseid = mdl_course.id`
- `mdl_grade_items (1) ──< (N) mdl_grade_grades` via `mdl_grade_grades.itemid = mdl_grade_items.id`
- `mdl_user (1) ──< (N) mdl_grade_grades` via `mdl_grade_grades.userid = mdl_user.id`
- `mdl_user (1) ──< (N) mdl_logstore_standard_log` (and legacy `mdl_log`) via `userid`
- `mdl_course (1) ──< (N) mdl_logstore_standard_log` (and legacy `mdl_log`) via `courseid` / `course`

---

## 6. ER Diagram Reference

- Mermaid ER Diagram & relationship table: [moodle-er-diagram.md](moodle-er-diagram.md)
- Editable Draw.io file: [moodle-w7d2-er-diagram.drawio](evidence/diagram/moodle-w7d2-er-diagram.drawio)

---

## 7. Three SQL Queries

Implemented in [queries.sql](queries.sql):
- **Query A:** Students (`mdl_role.shortname = 'student'` via `mdl_context` + `mdl_role_assignments`) + enrolment + `LEFT JOIN mdl_course_completions`.
- **Query B:** Average course-level `finalgrade` (`gi.itemtype = 'course'`, `LEFT JOIN` to `mdl_grade_items` & `mdl_grade_grades`, excluding `NULL`/hidden/excluded grades).
- **Query C:** User logins in the last 7 days via `mdl_logstore_standard_log` (`eventname = '\core\event\user_loggedin'`) using `NOW() - INTERVAL '7 days'`.

---

## 8. Query Execution Results

All three queries executed with `ON_ERROR_STOP=1` against PostgreSQL `16.15`:
- **Query A:** `1` row (`w7d1_teacher`, `Not Started`)
- **Query B:** `1` row (`CYNARIS-W7D1`, `average_final_grade = NULL`, `graded_users_count = 0` — gradebook currently empty)
- **Query C:** `1` row (`admin`, `2026-12-14 21:46:31+05:30`, `origin = web`)

*(Detailed analysis in [sql-test-results.md](sql-test-results.md).)*

---

## 9. Moodle Legacy vs. Modern Logging

| Aspect | Legacy (`mdl_log`) | Modern (`mdl_logstore_standard_log`) |
|---|---|---|
| **Active here?** | No (`0` rows; `logstore_legacy` disabled) | Yes (`1,111` rows; `tool_log.enabled_stores = 'logstore_standard'`) |
| **Event Identity** | `module` + `action` strings | Namespaced PHP class (`eventname`), `component`, `action`, `target`, `crud` |
| **Scope Mapping** | `course` + `cmid` | `contextid`, `contextlevel`, `contextinstanceid`, `courseid` |
| **Extensibility** | Monolithic table | Pluggable `logstore_*` subplugins |

---

## 10. Database Design Observations

1. **Logical Foreign Keys:** `pg_constraint` confirms Moodle creates `PRIMARY KEY`s and `BTREE`/`UNIQUE` indexes, leaving referential integrity to PHP APIs for multi-DB portability.
2. **Unix Epoch Timestamps:** Dates across all inspected tables (`startdate`, `timecreated`, `timecompleted`) are stored as `bigint` Unix seconds rather than native SQL `TIMESTAMP` columns.
3. **Decoupled Roles & Enrolment:** Roles (`mdl_role_assignments` in `mdl_context`), participation (`mdl_user_enrolments` → `mdl_enrol`), and user identities (`mdl_user`) are normalized separately.

---

## 11. Testing Evidence

- Schema dumps: [psql-describe.txt](evidence/schema/psql-describe.txt), [columns-schema.txt](evidence/schema/columns-schema.txt), [constraints.txt](evidence/schema/constraints.txt), [indexes.txt](evidence/schema/indexes.txt)
- SQL execution output: [all-queries-output.txt](evidence/queries/all-queries-output.txt)
- ER diagram: [moodle-w7d2-er-diagram.drawio](evidence/diagram/moodle-w7d2-er-diagram.drawio)

---

## 12. Conclusion

W7D2 inspected and documented Moodle `5.2.6+`'s live PostgreSQL schema across the five core tables (plus `mdl_grade_items` and `mdl_logstore_standard_log`), produced Mermaid and Draw.io ER diagrams, and verified three production-safe SQL queries against real database records without altering Moodle core.
