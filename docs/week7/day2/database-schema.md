# W7D2: Moodle Core Database Schema Inspection (`mdl_*`)

- **Database Engine:** PostgreSQL `16.15` (`$CFG->dbtype = 'pgsql'`, `$CFG->dbname = 'moodle'`, `$CFG->prefix = 'mdl_'`)
- **Moodle Version:** `5.2.6+ (Build: 20261208)` (`MOODLE_502_STABLE`, `MATURITY_STABLE`)
- **Inspection Method:** PostgreSQL does not support MySQL's `DESCRIBE` statement, so schemas were inspected directly via `psql` meta-commands (`\d <table>`), `information_schema.columns`, `pg_constraint`, and `pg_indexes`.
- **Raw Schema Evidence:**
  - [columns-schema.txt](evidence/schema/columns-schema.txt)
  - [psql-describe.txt](evidence/schema/psql-describe.txt)
  - [constraints.txt](evidence/schema/constraints.txt)
  - [indexes.txt](evidence/schema/indexes.txt)

---

## Key Architectural Finding: Logical vs. Database-Enforced Foreign Keys

Querying `pg_constraint` across all 7 inspected tables (`mdl_course`, `mdl_user`, `mdl_grade_grades`, `mdl_grade_items`, `mdl_course_completions`, `mdl_log`, `mdl_logstore_standard_log`) returned **only `PRIMARY KEY (id)` constraints (`contype = 'p'`) and unique/btree indexes—zero `FOREIGN KEY` (`contype = 'f'`) constraints**. Moodle intentionally defines `<KEY TYPE="foreign" ...>` in `install.xml` to create indexes and document logical relationships, enforcing referential integrity in PHP core APIs (`delete_course()`, `delete_user()`, etc.) across supported databases.

---

## 1. `mdl_course` (Course Catalog)

- **Purpose:** Stores course definitions, visibility, scheduling, formatting, and completion toggles (`2` rows currently in `moodle`: Site Home `id=1` and `CYNARIS-W7D1` `id=2`).
- **How it connects:**
  - `category` → `mdl_course_categories.id` (course category hierarchy; `0` for site course).
  - Enrolment/user links do **not** live on `mdl_course`; they go through `mdl_enrol` → `mdl_user_enrolments`, and roles go through `mdl_context` (`contextlevel = 50`, `instanceid = mdl_course.id`) → `mdl_role_assignments`.
  - Visibility is controlled by `visible` (`1` = visible to students, `0` = hidden) and `visibleold` (previous visibility state when a parent category is hidden/restored).

### Key Columns (`38` columns total; full output in `psql-describe.txt`)

| Column | PostgreSQL Type | Nullable | Default | Keys / Indexes | Purpose |
|---|---|---|---|---|---|
| `id` | `bigint` | `NO` | `nextval('mdl_course_id_seq')` | `PK` (`mdl_cour_id_pk`) | Unique course identifier |
| `category` | `bigint` | `NO` | `0` | `IX` (`mdl_cour_cat_ix`) | Foreign category ID (`mdl_course_categories.id`) |
| `sortorder` | `bigint` | `NO` | `0` | `IX` (`mdl_cour_sor_ix`) | Display order within category |
| `fullname` | `varchar(1333)` | `NO` | `''` | — | Full course title |
| `shortname` | `varchar(255)` | `NO` | `''` | `IX` (`mdl_cour_sho_ix`) | Unique/short identifier shown in navigation |
| `idnumber` | `varchar(100)` | `NO` | `''` | `IX` (`mdl_cour_idn_ix`) | External/SIS identifier |
| `summary` | `text` | `YES` | `NULL` | — | Course description text |
| `format` | `varchar(21)` | `NO` | `'topics'` | — | Course layout format (`topics`, `weeks`, `site`, etc.) |
| `startdate` | `bigint` | `NO` | `0` | — | Unix timestamp when course begins |
| `enddate` | `bigint` | `NO` | `0` | — | Unix timestamp when course ends |
| `visible` | `smallint` | `NO` | `1` | — | `1` = visible to learners, `0` = hidden |
| `enablecompletion` | `smallint` | `NO` | `0` | — | Enables completion tracking for this course (`1`/`0`) |
| `timecreated` | `bigint` | `NO` | `0` | — | Unix timestamp of creation |
| `timemodified` | `bigint` | `NO` | `0` | — | Unix timestamp of last modification |

---

## 2. `mdl_user` (User Accounts)

- **Purpose:** Stores user identity, authentication method, profile metadata, and login timestamps (`4` rows currently in `moodle`: `guest`, `admin`, `w7d1_teacher`, `w7d1_student`).
- **Important Note on Roles:** `mdl_user` has **no** `role` or `usertype` column (`student`/`teacher`). A user can be a Teacher in one course and a Student in another via `mdl_role_assignments` + `mdl_context` + `mdl_role`, while course participation is recorded in `mdl_user_enrolments` → `mdl_enrol`.
- **Account Status Flags:** `confirmed` (`1` = verified), `suspended` (`1` = login blocked), `deleted` (`1` = soft-deleted).

### Key Columns (`47` columns total; full output in `psql-describe.txt`)

| Column | PostgreSQL Type | Nullable | Default | Keys / Indexes | Purpose |
|---|---|---|---|---|---|
| `id` | `bigint` | `NO` | `nextval('mdl_user_id_seq')` | `PK` (`mdl_user_id_pk`) | Unique user ID |
| `auth` | `varchar(20)` | `NO` | `'manual'` | `IX` (`mdl_user_aut_ix`) | Authentication plugin (`manual`, `oauth2`, etc.) |
| `confirmed` | `smallint` | `NO` | `0` | `IX` (`mdl_user_con_ix`) | Email/account confirmation flag (`1` = active) |
| `deleted` | `smallint` | `NO` | `0` | `IX` (`mdl_user_del_ix`) | Soft-delete flag (`0` = active, `1` = deleted) |
| `suspended` | `smallint` | `NO` | `0` | — | Suspension flag (`1` = blocked from login) |
| `mnethostid` | `bigint` | `NO` | `0` | `UQ` (`mdl_user_mneuse_uix` with `username`) | MoodleNet/MNet host ID (`1` locally) |
| `username` | `varchar(100)` | `NO` | `''` | `UQ` (`mdl_user_mneuse_uix` with `mnethostid`) | Login username |
| `firstname` | `varchar(100)` | `NO` | `''` | `IX` (`mdl_user_fir_ix`) | User first name |
| `lastname` | `varchar(100)` | `NO` | `''` | `IX` (`mdl_user_las_ix`) | User last name |
| `email` | `varchar(100)` | `NO` | `''` | `IX` (`mdl_user_ema_ix`) | User email address |
| `firstaccess` | `bigint` | `NO` | `0` | — | Unix timestamp of first access |
| `lastaccess` | `bigint` | `NO` | `0` | `IX` (`mdl_user_las2_ix`) | Unix timestamp of most recent site access |
| `lastlogin` | `bigint` | `NO` | `0` | — | Unix timestamp of previous login |
| `currentlogin` | `bigint` | `NO` | `0` | — | Unix timestamp of current session login |
| `lastip` | `varchar(45)` | `NO` | `''` | — | Last seen IP address |
| `timecreated` | `bigint` | `NO` | `0` | — | Unix timestamp when account was created |
| `timemodified` | `bigint` | `NO` | `0` | — | Unix timestamp of last profile update |

---

## 3. `mdl_grade_grades` & `mdl_grade_items` (Gradebook Architecture)

- **Purpose:** `mdl_grade_grades` stores each user's grade record for a single gradebook item (`0` rows currently).
- **Critical Relationship:** `mdl_grade_grades` does **not** have a `courseid` column! Instead, it links to `mdl_grade_items` (`itemid` → `mdl_grade_items.id`), and `mdl_grade_items` links to `mdl_course` (`courseid` → `mdl_course.id`).
- **`rawgrade` vs `finalgrade`:**
  - `rawgrade`: The unadjusted numeric score submitted directly by an activity module (e.g., Assignment or Quiz) before multipliers, offsets, manual overrides, or aggregation.
  - `finalgrade`: The calculated or overridden grade used for display and course grade aggregation (`itemtype = 'course'` in `mdl_grade_items` holds each student's overall course total in `mdl_grade_grades`).

### `mdl_grade_grades` Columns (`24` columns total)

| Column | PostgreSQL Type | Nullable | Default | Keys / Indexes | Purpose |
|---|---|---|---|---|---|
| `id` | `bigint` | `NO` | `nextval('mdl_grade_grades_id_seq')` | `PK` (`mdl_gradgrad_id_pk`) | Primary key |
| `itemid` | `bigint` | `NO` | — | `IX` (`mdl_gradgrad_ite_ix`), `UQ` (`mdl_gradgrad_useite_uix`) | Logical FK → `mdl_grade_items.id` |
| `userid` | `bigint` | `NO` | — | `IX` (`mdl_gradgrad_use_ix`), `UQ` (`mdl_gradgrad_useite_uix`) | Logical FK → `mdl_user.id` |
| `rawgrade` | `numeric(10,5)` | `YES` | `NULL` | — | Unadjusted activity score |
| `rawgrademax` | `numeric(10,5)` | `NO` | `100` | — | Maximum raw grade scale |
| `rawgrademin` | `numeric(10,5)` | `NO` | `0` | — | Minimum raw grade scale |
| `finalgrade` | `numeric(10,5)` | `YES` | `NULL` | — | Final computed or overridden grade |
| `hidden` | `bigint` | `NO` | `0` | — | `1` or timestamp if hidden from student |
| `locked` | `bigint` | `NO` | `0` | `IX` (`mdl_gradgrad_locloc_ix`) | `1` or timestamp if grade editing locked |
| `overridden` | `bigint` | `NO` | `0` | — | Timestamp if grade was manually overridden |
| `excluded` | `bigint` | `NO` | `0` | — | `1` if excluded from course total aggregation |
| `aggregationstatus` | `varchar(10)` | `NO` | `'unknown'` | — | Gradebook aggregation state (`used`, `dropped`, etc.) |
| `aggregationweight` | `numeric(10,5)` | `YES` | `NULL` | — | Weight applied during aggregation |
| `deductedmark` | `numeric(10,5)` | `NO` | `0` | — | Penalty/deduction amount |
| `timecreated` | `bigint` | `YES` | `NULL` | — | Unix timestamp of creation |
| `timemodified` | `bigint` | `YES` | `NULL` | — | Unix timestamp of last update |

### `mdl_grade_items` Key Columns (`30` columns total)

| Column | PostgreSQL Type | Nullable | Default | Keys / Indexes | Purpose |
|---|---|---|---|---|---|
| `id` | `bigint` | `NO` | `nextval('mdl_grade_items_id_seq')` | `PK` (`mdl_graditem_id_pk`) | Primary key |
| `courseid` | `bigint` | `YES` | `NULL` | `IX` (`mdl_graditem_cou_ix`) | Logical FK → `mdl_course.id` |
| `itemname` | `varchar(1333)` | `YES` | `NULL` | — | Display name of grade item |
| `itemtype` | `varchar(30)` | `NO` | `''` | `IX` (`mdl_graditem_iteiteitecou_ix`) | `'course'` (course total), `'mod'` (activity), `'manual'`, `'category'` |
| `itemmodule` | `varchar(30)` | `YES` | `NULL` | `IX` (`mdl_graditem_iteiteitecou_ix`) | Module name (e.g., `'assign'`, `'quiz'`) |
| `iteminstance` | `bigint` | `YES` | `NULL` | `IX` (`mdl_graditem_iteiteitecou_ix`) | Module instance ID |
| `grademax` | `numeric(10,5)` | `NO` | `100` | — | Maximum grade for this item |
| `hidden` | `bigint` | `NO` | `0` | — | Visibility flag/timestamp |

---

## 4. `mdl_course_completions` (Course-Level Completion)

- **Purpose:** Tracks whether a user has completed an **entire course** (`0` rows currently; note that activity-level completion is stored separately in `mdl_course_modules_completion`).
- **How completion status works:**
  - `timecompleted IS NOT NULL` (and `> 0`) → **Completed** (Unix timestamp when course completion criteria were met).
  - `timecompleted IS NULL` and `timestarted > 0` → **In Progress**.
  - `timecompleted IS NULL` and (`timestarted = 0` or no row in `mdl_course_completions`) → **Not Started / Not Completed**.
  - `reaggregate > 0` flags a record to be recalculated by Moodle's scheduled completion cron task.

### Full Column List (`7` columns total)

| Column | PostgreSQL Type | Nullable | Default | Keys / Indexes | Purpose |
|---|---|---|---|---|---|
| `id` | `bigint` | `NO` | `nextval('mdl_course_completions_id_seq')` | `PK` (`mdl_courcomp_id_pk`) | Primary key |
| `userid` | `bigint` | `NO` | `0` | `IX` (`mdl_courcomp_use_ix`), `UQ` (`mdl_courcomp_usecou_uix`) | Logical FK → `mdl_user.id` |
| `course` | `bigint` | `NO` | `0` | `IX` (`mdl_courcomp_cou_ix`), `UQ` (`mdl_courcomp_usecou_uix`) | Logical FK → `mdl_course.id` |
| `timeenrolled` | `bigint` | `NO` | `0` | — | Unix timestamp when user was enrolled |
| `timestarted` | `bigint` | `NO` | `0` | — | Unix timestamp when completion tracking began |
| `timecompleted` | `bigint` | `YES` | `NULL` | `IX` (`mdl_courcomp_tim_ix`) | Unix timestamp when course was completed (`NULL` if incomplete) |
| `reaggregate` | `bigint` | `NO` | `0` | — | Timestamp queued for completion re-evaluation |

---

## 5. `mdl_log` (Legacy) vs. `mdl_logstore_standard_log` (Modern)

- **Empirical Database Check:**
  - `mdl_config_plugins` (`plugin = 'tool_log'`, `name = 'enabled_stores'`) = **`logstore_standard`**
  - `mdl_log` row count = **`0` rows** (table exists in the schema for legacy plugin compatibility, but `logstore_legacy` is disabled)
  - `mdl_logstore_standard_log` row count = **`1,111` rows** (including `\core\event\user_loggedin`)
- **Architectural Difference:**
  - Legacy `mdl_log` stored flat action strings (`module`, `action`, `cmid`, `url`, `info`) with a `course` and `time` column.
  - Modern Moodle uses the **Events 2 / Logging Subsystem** (`tool_log`), writing structured `\core\event\base` events into `mdl_logstore_standard_log` with `eventname`, `component`, `action`, `target`, `crud`, `edulevel`, and context hierarchy (`contextid`, `contextlevel`, `contextinstanceid`), plus `courseid`, `userid`, `realuserid` ("logged in as"), `origin`, `ip`, and `timecreated`.

### `mdl_log` Columns (`10` columns total — Legacy)

| Column | PostgreSQL Type | Nullable | Default | Keys / Indexes | Equivalent in `mdl_logstore_standard_log` |
|---|---|---|---|---|---|
| `id` | `bigint` | `NO` | `nextval('mdl_log_id_seq')` | `PK` (`mdl_log_id_pk`) | `id` |
| `time` | `bigint` | `NO` | `0` | `IX` (`mdl_log_tim_ix`) | `timecreated` |
| `userid` | `bigint` | `NO` | `0` | `IX` (`mdl_log_usecou_ix`) | `userid` |
| `ip` | `varchar(45)` | `NO` | `''` | — | `ip` |
| `course` | `bigint` | `NO` | `0` | `IX` (`mdl_log_coumodact_ix`, `mdl_log_usecou_ix`) | `courseid` |
| `module` | `varchar(20)` | `NO` | `''` | `IX` (`mdl_log_coumodact_ix`) | `component` / `target` |
| `cmid` | `bigint` | `NO` | `0` | `IX` (`mdl_log_cmi_ix`) | `contextinstanceid` (when `contextlevel = 70`) |
| `action` | `varchar(40)` | `NO` | `''` | `IX` (`mdl_log_act_ix`, `mdl_log_coumodact_ix`) | `action` + `eventname` |
| `url` | `varchar(100)` | `NO` | `''` | — | Replaced by `objecttable` / `objectid` / `other` |
| `info` | `varchar(255)` | `NO` | `''` | — | `other` (JSON/serialized metadata) |

### `mdl_logstore_standard_log` Columns (`21` columns total — Active Modern Store)

| Column | PostgreSQL Type | Nullable | Default | Keys / Indexes | Purpose |
|---|---|---|---|---|---|
| `id` | `bigint` | `NO` | `nextval('mdl_logstore_standard_log_id_seq')` | `PK` (`mdl_logsstanlog_id_pk`) | Primary key |
| `eventname` | `varchar(255)` | `NO` | `''` | — | Fully qualified PHP event class (e.g., `\core\event\user_loggedin`) |
| `component` | `varchar(100)` | `NO` | `''` | — | Frankenstyle component (`core`, `mod_assign`, etc.) |
| `action` | `varchar(100)` | `NO` | `''` | — | Verb (`loggedin`, `viewed`, `created`, `assigned`) |
| `target` | `varchar(100)` | `NO` | `''` | — | Entity acted upon (`user`, `course`, `role`, etc.) |
| `objecttable` | `varchar(50)` | `YES` | `NULL` | — | Table of target object |
| `objectid` | `bigint` | `YES` | `NULL` | — | Row ID in `objecttable` |
| `crud` | `varchar(1)` | `NO` | `''` | `IX` (`mdl_logsstanlog_useconconcr_ix`) | `c` (create), `r` (read), `u` (update), `d` (delete) |
| `edulevel` | `smallint` | `NO` | — | `IX` (`mdl_logsstanlog_useconconcr_ix`) | `0` (other), `1` (teaching), `2` (participating) |
| `contextid` | `bigint` | `NO` | — | `IX` (`mdl_logsstanlog_con_ix`) | Logical FK → `mdl_context.id` |
| `contextlevel` | `bigint` | `NO` | — | `IX` (`mdl_logsstanlog_useconconcr_ix`) | `10` system, `50` course, `70` module, etc. |
| `contextinstanceid` | `bigint` | `NO` | — | `IX` (`mdl_logsstanlog_useconconcr_ix`) | ID in context's object table |
| `userid` | `bigint` | `NO` | — | `IX` (`mdl_logsstanlog_use_ix`, `mdl_logsstanlog_useconconcr_ix`) | Logical FK → `mdl_user.id` |
| `courseid` | `bigint` | `YES` | `NULL` | `IX` (`mdl_logsstanlog_cou_ix`, `mdl_logsstanlog_couanotim_ix`) | Logical FK → `mdl_course.id` |
| `relateduserid` | `bigint` | `YES` | `NULL` | `IX` (`mdl_logsstanlog_rel_ix`) | Affected user ID (if applicable) |
| `anonymous` | `smallint` | `NO` | `0` | `IX` (`mdl_logsstanlog_couanotim_ix`) | Anonymous flag (`0`/`1`) |
| `other` | `text` | `YES` | `NULL` | — | JSON-encoded event payload |
| `timecreated` | `bigint` | `NO` | — | `IX` (`mdl_logsstanlog_tim_ix`, `mdl_logsstanlog_couanotim_ix`) | Unix timestamp when event fired |
| `origin` | `varchar(10)` | `YES` | `NULL` | — | Execution origin (`web`, `cli`, `cron`, `ws`) |
| `ip` | `varchar(45)` | `YES` | `NULL` | — | Client IP address |
| `realuserid` | `bigint` | `YES` | `NULL` | `IX` (`mdl_logsstanlog_rea_ix`) | Original admin ID when "logged in as" another user |
