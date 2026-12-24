# W7D1: Moodle Architecture Viva Questions & Answers

> **Note on Table Prefixes:** Standard Moodle documentation uses `mdl_` as the default database table prefix (e.g., `mdl_user`). In `moodle-docker`'s default `config.docker-template.php`, `$CFG->prefix` is configured as `m_` (so tables appear as `m_user`, `m_course`, etc.). The logical schema and relationships are identical.

---

## Q1. What is a Moodle block plugin? How does it differ from an activity module?

### Moodle Block Plugin (`block_*`)
A **block plugin** (stored in `blocks/<name>/`, or `public/blocks/<name>/` in Moodle 5.1+) is a compact, reusable UI widget that can be placed into designated layout regions (sidebars, block drawers, Dashboard, Site Home, or Course pages).
- **Purpose:** Surfaces supplemental information, quick navigation, status summaries, or utility tools alongside main content.
- **Core file:** Defines a class extending `block_base` in `block_<name>.php`, plus `version.php`, `lang/en/block_<name>.php`, and `db/access.php`.
- **Examples:** Online Users (`block_online_users`), Calendar / Upcoming Events, Navigation, Recent Activity.

### Activity Module (`mod_*`)
An **activity module** (stored in `mod/<name>/`, or `public/mod/<name>/`) represents an interactive learning activity or resource added directly into a course section through the Activity Chooser.
- **Purpose:** Delivers primary coursework where students read materials, submit work, take assessments, or collaborate.
- **Core files:** Typically includes `version.php`, `lib.php`, `mod_form.php`, `view.php`, `db/install.xml`, `db/access.php`, and backup/restore definitions (`backup/moodle2/`).
- **Examples:** Assignment (`mod_assign`), Quiz (`mod_quiz`), Forum (`mod_forum`).

### Key Differences
| Dimension | Block Plugin (`block`) | Activity Module (`mod`) |
|---|---|---|
| **Purpose** | Supplemental widget / helper | Core learning activity or resource |
| **Placement** | Theme block regions / drawers across site, dashboard, or course pages | Course content sections + standalone `view.php` page |
| **Functionality** | Displays summaries, links, or lightweight interactions | Full learning workflow (submissions, attempts, grading, completion) |
| **Gradebook & Completion** | Does not create grade items or completion states directly | Integrates with Moodle's Gradebook and Activity Completion APIs |
| **Naming Rule** | Standard Frankenstyle (`block_myblock`) | Legacy restriction: module folder name cannot contain underscores (`mod_assign`) |

---

## Q2. How does Moodle handle course enrolment in the database?

Moodle intentionally separates **who can access a course (enrolment)** from **what permissions they have inside that course (role assignment)** across several normalized tables (verified in `public/lib/db/install.xml`):

1. **`mdl_user` (User records):**
   - Stores each user account (`id`, `username`, `firstname`, `lastname`, `email`, authentication method, etc.).
2. **`mdl_course` (Course records):**
   - Stores each course (`id`, `fullname`, `shortname`, `category`, `format`, `startdate`, `enddate`, etc.).
3. **`mdl_enrol` (Enrolment plugin instances per course):**
   - Each course can have one or more enabled enrolment methods (for example, `manual`, `self`, or `cohort`).
   - Links an enrolment plugin (`enrol`, e.g., `'manual'`) and its configuration (`status`, `enrolperiod`, etc.) to a specific `courseid`.
4. **`mdl_user_enrolments` (User participation records):**
   - Connects a `userid` (from `mdl_user`) to an enrolment instance `enrolid` (from `mdl_enrol`), along with participation `status` (active vs. suspended), `timestart`, and `timeend`.
   - Importantly, `mdl_user_enrolments` **does not store roles**—it records that the user is enrolled via that enrolment instance.
5. **`mdl_context` (Hierarchical permission scopes):**
   - Represents every permission boundary in Moodle via `(contextlevel, instanceid)` and materialized `path`/`depth`.
   - For a course, `contextlevel = 50` (`CONTEXT_COURSE`) and `instanceid = <course.id>`.
6. **`mdl_role_assignments` (Role assignments within a context):**
   - Links `userid`, `roleid` (e.g., Student or Editing Teacher from `mdl_role`), and `contextid` (the course's row in `mdl_context`), plus `component` (e.g., `'enrol_manual'` when assigned by an enrolment plugin, or empty for manual assignment) and `itemid` (the `mdl_enrol.id`).

### How Everything Connects
To determine whether a user is an enrolled Student in a course:
1. Find the course in `mdl_course` (`id`).
2. Find the course's enrolment instance(s) in `mdl_enrol` (`courseid = mdl_course.id`).
3. Verify an active record in `mdl_user_enrolments` (`enrolid = mdl_enrol.id` and `userid = mdl_user.id` and `status = 0`).
4. Look up the course context in `mdl_context` (`contextlevel = 50`, `instanceid = mdl_course.id`).
5. Check `mdl_role_assignments` (`contextid = mdl_context.id` and `userid = mdl_user.id`) to see the user's assigned `roleid` (Student, Teacher, etc.).

No single table stores the entire enrolment and permission state on its own.

---

## Q3. What is the significance of `mdl_log` and what does it track?

### Purpose of Moodle Activity Logging
Moodle's logging system records user and system activity for:
- **Auditing & compliance:** Tracking who viewed, created, updated, or deleted course resources, grades, or user records.
- **Learning analytics & participation monitoring:** Showing teachers when students logged in, viewed materials, or submitted assignments.
- **Troubleshooting & security investigation:** Tracing failed operations, CLI/cron/web service triggers, and administrative changes.

### What Events Are Tracked
Moodle logs capture:
- User authentication events (logins, logouts, login failures).
- Course and module actions (course viewed, activity created/updated, assignment submitted, quiz attempted).
- Role, enrolment, and administrative configuration changes.
- Contextual metadata: actor (`userid` and `realuserid` when "logged in as"), affected user (`relateduserid`), `courseid`, context (`contextid`, `contextlevel`, `contextinstanceid`), CRUD operation (`c`/`r`/`u`/`d`), `origin` (`web`, `cli`, `cron`, `ws`), `ip`, and `timecreated`.

### Legacy `mdl_log` vs. Modern Moodle Logging (`mdl_logstore_standard_log`)
- **Legacy `mdl_log`:** In older Moodle versions (prior to Moodle 2.7), events were written to a single monolithic `mdl_log` table with fields like `module`, `action`, `cmid`, and `url`. It was rigid and harder to extend or route to external log sinks.
- **Modern Pluggable Logging Infrastructure:** Modern Moodle (including Moodle 4.x and 5.x) uses the **Events 2 / Logging Subsystem** (`tool_log` with `logstore_*` subplugins). Instead of writing to `mdl_log`, Moodle dispatches structured `\core\event\base` events, and enabled log stores process them.
- **Active Default Relational Store (`mdl_logstore_standard_log`):** Verified in `public/admin/tool/log/store/standard/db/install.xml`, the default standard log store writes into `logstore_standard_log` (`mdl_logstore_standard_log`), using `eventname`, `component`, `action`, `target`, `crud`, `edulevel`, and context references (`contextid`, `contextlevel`, `contextinstanceid`) rather than `mdl_log`. Legacy `mdl_log` only exists in sites carrying legacy log data via the `logstore_legacy` plugin for historical reporting—it is **not** the active event store in modern Moodle installations.
