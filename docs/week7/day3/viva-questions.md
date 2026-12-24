# W7D3: Moodle Block Plugin Viva Questions & Answers

1. **What is a Moodle block plugin?**
   A Moodle block plugin (`block_*`, stored in `public/blocks/<name>/` in Moodle 5.1+) is a modular UI widget placed in Dashboard, Site Home, or course regions/drawers to display helpful summaries or tools—for example, *Online Users*, *Upcoming Events*, or *Cynaris Learning Stats*.

2. **How is a block plugin different from an activity module?**
   A **block plugin** (`block_*`) is a supplementary sidebar/dashboard widget that does not represent a graded learning task. An **activity module** (`mod_*`, e.g., Assignment, Quiz, Forum) sits inside a course section, has its own `view.php` workflow, and integrates with the Gradebook and Activity Completion.

3. **How does Moodle handle course enrolment in the database?**
   Course enrolment is separated from permissions: `{course}` defines courses, `{enrol}` defines enabled enrolment methods per course (`manual`, `self`, etc.), `{user_enrolments}` links `{user}.id` to `{enrol}.id`, and `{role_assignments}` + `{context}` (`contextlevel = 50`) assign roles such as `student` or `editingteacher`.

4. **What is the role of `mdl_user_enrolments`?**
   `mdl_user_enrolments` records user participation in a specific enrolment instance (`userid`, `enrolid`, `status`, `timestart`, `timeend`). It determines whether a user is actively enrolled (`status = 0`), while roles are stored separately in `mdl_role_assignments`.

5. **What is the significance of `mdl_logstore_standard_log`?**
   It is Moodle's active relational event store (under `tool_log`), replacing legacy `mdl_log`. It stores structured events (`eventname`, `component`, `action`, `target`, `crud`, `contextid`, `userid`, `courseid`, `ip`, `timecreated`) used for activity reports, security audits, and analytics—such as querying `\core\event\user_loggedin` over the last 7 days.

6. **What is `version.php` used for?**
   `version.php` registers plugin metadata with Moodle core: `$plugin->component` (Frankenstyle name `block_cynaris_stats`), `$plugin->version` (`2026121500`), `$plugin->requires` (minimum Moodle version `2026041000`), `$plugin->maturity`, and `$plugin->release` so Moodle knows when to install or upgrade the plugin.

7. **Why do we use Moodle's `$DB` abstraction?**
   Moodle supports multiple database engines (PostgreSQL, MySQL, MariaDB, MSSQL). `$DB` automatically applies the configured table prefix (`{course}` → `mdl_course`), handles cross-database SQL differences, and enforces safe parameterized binding.

8. **What is the purpose of `get_content()`?**
   `get_content()` builds and caches (`$this->content !== null`) the `\stdClass` object (`->text` and `->footer`) rendered inside the block container. Caching `$this->content` avoids re-running database queries if Moodle inspects the block multiple times in one request.

9. **What is Moodle's capability system?**
   Moodle controls access via capabilities (declared in `db/access.php`, e.g., `block/cynaris_stats:viewglobalstats`) assigned to roles within contexts (`CONTEXT_SYSTEM`, `CONTEXT_COURSE`, `CONTEXT_BLOCK`) and checked at runtime with `has_capability()`. This ensures students cannot see admin-only metrics.

10. **How do we prevent SQL injection in Moodle?**
    Never concatenate user input or variables directly into SQL. Always use `$DB` methods (`get_records_select`, `count_records_sql`, etc.) with named placeholders (`:courseid`, `:userid`) passed in the `$params` array, and validate/cast inputs and contexts.
