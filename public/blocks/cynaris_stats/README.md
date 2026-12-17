# `block_cynaris_stats` — Cynaris Learning Stats Block

## 1. Plugin Overview
`block_cynaris_stats` is a Moodle block plugin built for Moodle `5.2.6+` (`MOODLE_502_STABLE`) that displays permission-scoped course, enrolment, user, course completion, and recent activity statistics inside a responsive dashboard block.

---

## 2. Features
- **Permission-Scoped Statistics:**
  - **Site Administrators / Managers (`block/cynaris_stats:viewglobalstats`):** View site-wide Total Courses, Enrolled Participants, Total Users, Completed Courses, and Recent Activity (last 7 days + login summary).
  - **Course Teachers (`moodle/course:update` / `moodle/course:viewparticipants`):** View enrolled courses, current course participant count, course completions, and course-scoped recent activity without exposing site-wide user counts.
  - **Students / Ordinary Authenticated Users:** View only their own enrolled courses, personal course completion count, and personal recent activity—restricted administrative metrics clearly show **Unavailable**.
- **Responsive Dashboard UI:** Clean CSS Grid stat cards rendered via Mustache template (`templates/stats_dashboard.mustache`) using theme-compatible Bootstrap/CSS variables (`styles.css`).
- **Moodle APIs & Security:** Uses `enrol_get_my_courses()`, `count_enrolled_users()`, `\completion_info`, `has_capability()`, `format_string()`, parameterized `$DB` queries with `{table}` prefixes, and `null_provider` privacy compliance.

---

## 3. Directory Structure

> Note: Moodle 5.1+ / `5.2.6+` uses the `public/` webroot layout, so block plugins reside under `public/blocks/`.

```text
public/blocks/cynaris_stats/
├── block_cynaris_stats.php
├── version.php
├── styles.css
├── README.md
├── classes/
│   ├── stats_helper.php
│   └── privacy/
│       └── provider.php
├── db/
│   └── access.php
├── lang/
│   └── en/
│       └── block_cynaris_stats.php
├── templates/
│   └── stats_dashboard.mustache
└── tests/
    └── block_cynaris_stats_test.php
```

---

## 4. Requirements
- Moodle `5.2+` (`$plugin->requires = 2026041000`)
- PHP `8.3+` (tested on PHP `8.5.12`)
- Supported Moodle database (verified on PostgreSQL `16.15`)

---

## 5. Installation Instructions
1. Place the plugin folder at `public/blocks/cynaris_stats/`.
2. Run Moodle's CLI upgrade from the repository root:
   ```bash
   php admin/cli/upgrade.php --non-interactive
   ```
   *(Or sign in as Administrator and visit **Site administration → Notifications**.)*

---

## 6. Upgrade Instructions
When updating `block_cynaris_stats` to a newer version:
1. Replace the files in `public/blocks/cynaris_stats/` (bumping `$plugin->version` in `version.php` if applicable).
2. Run `php admin/cli/upgrade.php --non-interactive`.
3. Purge Moodle caches (`php admin/cli/purge_caches.php`) if template or CSS changes do not appear immediately.

---

## 7. How to Add the Block
1. Log in to Moodle (`http://localhost:8000`) and go to **Dashboard** (or a course page).
2. Toggle **Edit mode** on (top-right).
3. Click **Add a block** and select **Cynaris Learning Stats**.
4. Turn off **Edit mode** to view the rendered statistics cards.

---

## 8. Statistics Explanation
- **Total Courses / Enrolled Courses:** Counts non-site courses (`id <> SITEID`) for site administrators, or `enrol_get_my_courses()` for personal/course views.
- **Enrolled Participants:** Uses `count_enrolled_users()` in course context (when `moodle/course:viewparticipants` is held) or distinct active enrolments across `{user_enrolments}` + `{enrol}` for site admins.
- **Total Users:** Confirmed, non-deleted, non-guest users—strictly visible only with `block/cynaris_stats:viewglobalstats`.
- **Completed Courses / Course Completions:** Reads `{course_completions}` (`timecompleted > 0`) only when `\completion_info::is_enabled_for_site()` (and course completion when inside a course) is enabled; otherwise shows **Unavailable**.
- **Recent Activity (Last 7 Days):** Queries `{logstore_standard_log}` (`timecreated >= time() - 7 * DAYSECS`) when `logstore_standard` is active in `tool_log`, without exposing other users' PII.

---

## 9. Permissions and Security
- `block/cynaris_stats:myaddinstance`: Allows authenticated users to add the block to their personal Dashboard.
- `block/cynaris_stats:addinstance`: Allows editing teachers and managers to add the block to courses/pages.
- `block/cynaris_stats:viewglobalstats`: Assigned to `manager` (`CONTEXT_SYSTEM`) to guard global user, enrolment, and site-wide statistics.
- All SQL queries use parameterized `$DB` bindings; all outputs are rendered via Mustache / Moodle formatting APIs; guest and unauthenticated users receive a sign-in prompt instead of data.
- Privacy: Implements `\core_privacy\local\metadata\null_provider` (`classes/privacy/provider.php`).

---

## 10. Testing Instructions
1. **PHP Syntax Check:**
   ```bash
   php -l public/blocks/cynaris_stats/block_cynaris_stats.php
   ```
2. **PHPUnit Tests** (after initializing Moodle PHPUnit):
   ```bash
   php vendor/bin/phpunit public/blocks/cynaris_stats/tests/block_cynaris_stats_test.php
   ```
   Verified result: `8 tests, 59 assertions, 0 failures, 0 errors` (tested on Moodle `5.2.6+`, PHP `8.5.12`, PostgreSQL `16.15`).

---

## 11. Known Limitations
- Requires `logstore_standard` to be enabled in `tool_log` to display the 7-day Recent Activity section (otherwise displays *"Activity log store is currently unavailable."*).
- Browser UI screenshots on a live Dashboard require manually adding the block in Edit mode (CLI upgrade, live PHP rendering, and PHPUnit tests are already verified).

---

## 12. Purpose of Important Files
- `block_cynaris_stats.php`: Main block class extending `block_base`; defines `init()`, `applicable_formats()`, `has_config()`, `instance_allow_multiple()`, and `get_content()` (with footer link to `dashboard.php`).
- `dashboard.php`: Full-page Student Academic Progress Dashboard controller enforcing `require_login()`, loading `progress_helper`, and invoking `block_cynaris_stats/dashboard`.
- `classes/stats_helper.php`: Computes permission-scoped block overview statistics using Moodle APIs and parameterized `$DB` queries.
- `classes/progress_helper.php`: Retrieves logged-in student grade records from `{grade_grades}`, `{grade_items}`, `{course}`, and `{course_categories}` and builds normalized Chart.js JSON datasets.
- `classes/privacy/provider.php`: Privacy subsystem `null_provider` declaring that the block stores no personal data.
- `amd/src/dashboard.js` & `amd/build/dashboard.min.js`: Moodle AMD module using `core/chartjs` (`v4.5.1`) to render the four responsive progress charts and cleanly destroy prior instances.
- `templates/stats_dashboard.mustache` & `templates/progress_dashboard.mustache` & `styles.css`: Responsive, theme-compatible dashboard card layouts and chart containers.
- `tests/block_cynaris_stats_test.php` & `tests/progress_helper_test.php`: PHPUnit `advanced_testcase` suites verifying W7D3 block stats and W7D4 grade/Chart.js datasets (`11 tests, 89 assertions`).

---

## 13. Viva Preparation (Simple Answers)

1. **What is a Moodle block plugin?**
   A Moodle block plugin (`block_*`) is a small, reusable widget placed in Dashboard, Site Home, or course sidebars/drawers to show helpful summaries or quick tools (e.g., *Online Users* or *Cynaris Learning Stats*).
2. **How does a block plugin differ from an activity module?**
   A **block plugin** (`block_*`) is a supplementary widget on page regions and does not store grades, whereas an **activity module** (`mod_*`, like *Assignment* or *Quiz*) lives inside a course section with its own `view.php`, Gradebook integration, and activity completion.
3. **How does Moodle handle course enrolment in its database?**
   Moodle stores courses in `{course}`, enrolment methods per course in `{enrol}`, user enrolment participation in `{user_enrolments}`, and roles (Student, Teacher) separately in `{role_assignments}` linked to `{context}` (`contextlevel = 50`).
4. **What is the purpose of `mdl_log`?**
   `mdl_log` was Moodle's legacy activity log table tracking logins, course views, and actions for auditing and troubleshooting. Modern Moodle versions (including `5.2.6+`) use `{logstore_standard_log}` under the Events 2 logging subsystem (`tool_log`) instead.
5. **What information is stored in `mdl_user_enrolments`?**
   It links a `userid` to an enrolment method instance (`enrolid`) and stores participation `status` (active/suspended), `timestart`, `timeend`, and `timemodified`—not the user's role.
6. **What is the purpose of `version.php`?**
   It tells Moodle the plugin's Frankenstyle name (`$plugin->component`), version number (`$plugin->version`), minimum Moodle version (`$plugin->requires`), maturity, and release so Moodle knows when to install or upgrade it.
7. **Why do we use `get_string()`?**
   `get_string()` loads text from `lang/<lang>/` instead of hardcoding UI labels in PHP, enabling multi-language translation and easy customization via Moodle's language customization tool.
8. **What is `block_base`?**
   `block_base` is Moodle's parent class for block plugins (`blocks/moodleblock.class.php`). Extending it gives our block lifecycle methods like `init()`, `get_content()`, `applicable_formats()`, and `has_config()`.
9. **Why do we use Moodle's `$DB` API?**
   `$DB` abstracts database differences (PostgreSQL, MySQL, MariaDB, MSSQL), automatically applies the configured table prefix (`{course}` → `mdl_course`), and supports parameterized placeholders (`:param`) to prevent SQL injection.
10. **How does Moodle manage plugin installation and upgrades?**
    Moodle compares the version inside `version.php` against `mdl_config_plugins`. When a new plugin is detected or `$plugin->version` increases, running `php admin/cli/upgrade.php` (or visiting *Site administration → Notifications*) installs tables/capabilities and updates the recorded plugin version.
