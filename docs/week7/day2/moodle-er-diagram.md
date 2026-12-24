# W7D2: Moodle Selected Core Tables — ER Diagram

> **Scope Notice:** This ER diagram represents the selected **W7D2 architecture** (`mdl_course`, `mdl_user`, `mdl_grade_grades`, `mdl_grade_items`, `mdl_course_completions`, `mdl_log`, and `mdl_logstore_standard_log`), not the entire 490-table Moodle database.
>
> **Constraint Note:** As verified via PostgreSQL `pg_constraint`, Moodle declares `PRIMARY KEY (id)` and `UNIQUE` / `BTREE` indexes in the database, while all cross-table links below are **logical relationships** enforced in Moodle's PHP application layer rather than physical SQL `FOREIGN KEY` constraints.

```mermaid
erDiagram
    mdl_course {
        bigint id PK
        bigint category "logical FK -> mdl_course_categories.id"
        bigint sortorder
        varchar fullname
        varchar shortname
        varchar idnumber
        text summary
        varchar format
        bigint startdate
        bigint enddate
        smallint visible
        smallint enablecompletion
        bigint timecreated
        bigint timemodified
    }

    mdl_user {
        bigint id PK
        varchar auth
        smallint confirmed
        smallint deleted
        smallint suspended
        bigint mnethostid UK
        varchar username UK
        varchar firstname
        varchar lastname
        varchar email
        bigint firstaccess
        bigint lastaccess
        bigint lastlogin
        bigint currentlogin
        varchar lastip
        bigint timecreated
        bigint timemodified
    }

    mdl_course_completions {
        bigint id PK
        bigint userid UK "logical FK -> mdl_user.id"
        bigint course UK "logical FK -> mdl_course.id"
        bigint timeenrolled
        bigint timestarted
        bigint timecompleted
        bigint reaggregate
    }

    mdl_grade_items {
        bigint id PK
        bigint courseid "logical FK -> mdl_course.id"
        bigint categoryid "logical FK -> mdl_grade_categories.id"
        varchar itemname
        varchar itemtype
        varchar itemmodule
        bigint iteminstance
        numeric grademax
        numeric grademin
        bigint hidden
        bigint locked
        bigint timecreated
        bigint timemodified
    }

    mdl_grade_grades {
        bigint id PK
        bigint itemid UK "logical FK -> mdl_grade_items.id"
        bigint userid UK "logical FK -> mdl_user.id"
        numeric rawgrade
        numeric rawgrademax
        numeric rawgrademin
        numeric finalgrade
        bigint hidden
        bigint locked
        bigint overridden
        bigint excluded
        varchar aggregationstatus
        bigint timecreated
        bigint timemodified
    }

    mdl_log {
        bigint id PK "Legacy log table (disabled by default)"
        bigint time
        bigint userid "logical FK -> mdl_user.id"
        varchar ip
        bigint course "logical FK -> mdl_course.id"
        varchar module
        bigint cmid
        varchar action
        varchar url
        varchar info
    }

    mdl_logstore_standard_log {
        bigint id PK "Active modern event store"
        varchar eventname
        varchar component
        varchar action
        varchar target
        varchar crud
        smallint edulevel
        bigint contextid "logical FK -> mdl_context.id"
        bigint contextlevel
        bigint contextinstanceid
        bigint userid "logical FK -> mdl_user.id"
        bigint courseid "logical FK -> mdl_course.id"
        bigint timecreated
        varchar origin
        varchar ip
    }

    mdl_course ||--o{ mdl_course_completions : "tracks completion (logical: course)"
    mdl_user ||--o{ mdl_course_completions : "completes (logical: userid)"
    mdl_course ||--o{ mdl_grade_items : "defines (logical: courseid)"
    mdl_grade_items ||--o{ mdl_grade_grades : "contains (logical: itemid)"
    mdl_user ||--o{ mdl_grade_grades : "receives (logical: userid)"
    mdl_user ||--o{ mdl_log : "legacy events (logical: userid)"
    mdl_course ||--o{ mdl_log : "legacy course logs (logical: course)"
    mdl_user ||--o{ mdl_logstore_standard_log : "triggers event (logical: userid)"
    mdl_course ||--o{ mdl_logstore_standard_log : "scoped to course (logical: courseid)"
```

## Key Relationship Summary

| Parent Table | Child Table | Join Condition (Logical) | Notes |
|---|---|---|---|
| `mdl_course` | `mdl_course_completions` | `mdl_course_completions.course = mdl_course.id` | Unique index on `(userid, course)` |
| `mdl_user` | `mdl_course_completions` | `mdl_course_completions.userid = mdl_user.id` | `timecompleted` is `NULL` until completed |
| `mdl_course` | `mdl_grade_items` | `mdl_grade_items.courseid = mdl_course.id` | Required bridge between courses and grades |
| `mdl_grade_items` | `mdl_grade_grades` | `mdl_grade_grades.itemid = mdl_grade_items.id` | Unique index on `(userid, itemid)` |
| `mdl_user` | `mdl_grade_grades` | `mdl_grade_grades.userid = mdl_user.id` | Stores `rawgrade` and `finalgrade` per user/item |
| `mdl_user` | `mdl_log` | `mdl_log.userid = mdl_user.id` | Legacy log (`0` rows in Moodle 5.2.6+ default) |
| `mdl_course` | `mdl_log` | `mdl_log.course = mdl_course.id` | Legacy log (`0` rows in Moodle 5.2.6+ default) |
| `mdl_user` | `mdl_logstore_standard_log` | `mdl_logstore_standard_log.userid = mdl_user.id` | Active event log store (`logstore_standard`) |
| `mdl_course` | `mdl_logstore_standard_log` | `mdl_logstore_standard_log.courseid = mdl_course.id` | Nullable for system-level events such as login |

*(Editable draw.io diagram file: [moodle-w7d2-er-diagram.drawio](evidence/diagram/moodle-w7d2-er-diagram.drawio))*
