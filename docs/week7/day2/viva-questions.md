# W7D2: Viva Preparation Questions & Answers

## Q1. What is a Moodle block plugin?
A **Moodle block plugin** (`block_*`, stored in `public/blocks/<name>/` in Moodle 5.1+ or `blocks/<name>/` in earlier versions) is a small, reusable UI widget that can be added to sidebars, block drawers, the Dashboard, Site Home, or course pages.
- **Purpose:** Displays quick summaries, navigation links, or lightweight helper tools alongside main content.
- **Examples:** *Online Users* (`block_online_users`), *Navigation*, *Calendar / Upcoming Events*, and *Recent Activity*.

---

## Q2. How is a block plugin different from an activity module?

| Aspect | Block Plugin (`block_*`) | Activity Module (`mod_*`) |
|---|---|---|
| **Purpose** | Supplemental info widget or shortcut | Core learning activity or graded resource |
| **Course Integration** | Placed in theme block regions/drawers; no gradebook items | Added inside course sections via Activity Chooser; integrates with Gradebook & Activity Completion |
| **Functionality** | Read/summary views or quick utilities | Full interactive workflows (`view.php`, submissions, quizzes, grading) |
| **Examples** | Online Users, Upcoming Events, Course Summary | Assignment (`mod_assign`), Quiz (`mod_quiz`), Forum (`mod_forum`) |

---

## Q3. How does Moodle handle course enrolment in the database?
Moodle separates **course participation (enrolment)** from **course permissions (roles)**:
1. **`mdl_user`** stores user accounts (`id`, `username`, `email`).
2. **`mdl_course`** stores courses (`id`, `fullname`, `shortname`).
3. **`mdl_enrol`** stores enabled enrolment plugin instances inside each course (`courseid`, `enrol` such as `'manual'` or `'self'`).
4. **`mdl_user_enrolments`** links a user (`userid`) to an enrolment instance (`enrolid`) with status (`0` = active) and start/end timestamps—tracking **participation only**, not roles.
5. **`mdl_context` & `mdl_role_assignments`** assign roles (e.g., `student`, `editingteacher` from `mdl_role`) to a `userid` inside the course context (`contextlevel = 50`, `instanceid = mdl_course.id`), often linked to the enrolment plugin (`component = 'enrol_manual'`).

---

## Q4. What is the significance of `mdl_log`?
Moodle's logging system records user and system activity for auditing, compliance, learning analytics, and troubleshooting:
- **What it tracks:** User logins/logouts, course and activity views, assignment/quiz submissions, grade updates, and role/enrolment or configuration changes.
- **Legacy vs. Modern Logging:**
  - **`mdl_log` (Legacy):** Used in older Moodle versions (pre-2.7) as a single flat table storing `time`, `userid`, `course`, `module`, `cmid`, `action`, `url`, and `info`. In modern Moodle `5.2.6+` (`logstore_legacy` disabled by default), `mdl_log` remains empty (`0` rows).
  - **`mdl_logstore_standard_log` (Modern):** Part of Moodle's pluggable **Events 2 / Logging Subsystem** (`tool_log`). It records structured events (`eventname` like `\core\event\user_loggedin`, `component`, `action`, `target`, `crud`, `edulevel`, `contextid`, `contextlevel`, `userid`, `courseid`, `origin`, `ip`, `timecreated`) to power reports, security audits, and debugging.
