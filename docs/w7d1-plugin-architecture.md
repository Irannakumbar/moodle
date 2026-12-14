# W7D1: Moodle Plugin Architecture Overview

## 1. Introduction

Moodle (Modular Object-Oriented Dynamic Learning Environment) is built around a modular core-and-plugin architecture. Rather than hardcoding every learning activity, authentication mechanism, enrolment rule, or UI widget into Moodle core, Moodle separates its foundational platform services (routing, database abstraction, access control, caching, and bootstrapping) from extensible **plugins**.

This document summarizes key plugin architecture concepts from the official Moodle Developer Documentation (`moodledev.io`) and verified against the local Moodle `5.2.6+` (`MOODLE_502_STABLE`) source tree (`public/mod/assign`, `public/blocks/online_users`, `public/lib/db/install.xml`).

---

## 2. Plugin Architecture Overview

In Moodle, almost every user-facing feature and integration is implemented as a plugin of a specific **plugin type**. Each plugin type:
- Lives in a designated directory (for example, `public/mod/` for activity modules, `public/blocks/` for blocks, `public/auth/` for authentication, `public/enrol/` for enrolment, and `public/theme/` for themes in Moodle 5.1+; `mod/`, `blocks/`, etc. in earlier layouts).
- Uses Moodle's **Frankenstyle** component naming convention: `<plugintype>_<pluginname>` (e.g., `mod_assign`, `block_online_users`, `enrol_manual`).
- Implements the API contracts, callbacks, and capability checks defined for its plugin type.

---

## 3. Three Key Concepts

### Concept 1: Moodle Plugin Types & Modularity
- **What a Moodle plugin is:** A self-contained package of PHP code, database definitions, language strings, and optional frontend assets/templates that extends Moodle using standardized APIs without modifying Moodle core files.
- **Why Moodle uses a plugin-based architecture:**
  - Keeps Moodle core small, maintainable, and upgrade-safe.
  - Lets institutions enable, disable, add, or replace features independently.
  - Enforces clear boundaries for permissions, database migrations, and localization.
- **Common Plugin Types:**
  - **Activity modules (`mod`):** Interactive learning tasks or resources inside a course (e.g., `mod_assign`, `mod_quiz`, `mod_forum`).
  - **Blocks (`block`):** Compact UI widgets placed in theme block regions or drawers on dashboards, site pages, or courses (e.g., `block_online_users`, `block_navigation`).
  - **Authentication plugins (`auth`):** Control how users sign in and how accounts are verified or synced (e.g., Manual accounts, OAuth 2, LDAP).
  - **Enrolment plugins (`enrol`):** Control how users are enrolled into courses (e.g., Manual enrolment, Self enrolment, Cohort sync).
  - **Themes (`theme`):** Control visual styling, layouts, SCSS/CSS, and Mustache rendering templates (e.g., `theme_boost`).
  - **Subplugins:** Specialized plugins that extend another plugin rather than core directly (e.g., submission and feedback subplugins inside `mod_assign`).

### Concept 2: Block Plugin vs. Activity Module
Although both appear in courses, they solve completely different problems:
- **Block Plugin (`block_*`):**
  - Displays supplemental information, shortcuts, or tools inside designated page regions (sidebars, drawers, or dashboard areas).
  - **Real-world example:** An *Online Users* (`block_online_users`) or *Upcoming Events* block on the side of a course page lets learners glance at status or jump to deadlines without being a graded assignment itself.
  - Does not represent a standalone learning activity and does not create gradebook items.
- **Activity Module (`mod_*`):**
  - Represents a primary learning activity or resource embedded inside a course section via the Activity Chooser.
  - **Real-world example:** An *Assignment* (`mod_assign`) or *Quiz* (`mod_quiz`) has its own dedicated page (`view.php`), submission/attempt workflow, teacher grading interface, gradebook integration, and activity completion tracking.
  - Note: Activity module directory names historically disallow underscores (`assign`, not `my_assign`).

### Concept 3: Moodle Plugin Structure
While exact files depend on the plugin type, most Moodle plugins follow a standard layout:
- **`version.php` (Required):** Declares plugin metadata (`$plugin->component`, `$plugin->version` as `YYYYMMDDXX`, `$plugin->requires` minimum Moodle build, and optional maturity/dependencies). Verified in `public/blocks/online_users/version.php` and `public/mod/assign/version.php`—it guards with `defined('MOODLE_INTERNAL') || die();` and avoids side effects.
- **`lib.php`:** Holds global Frankenstyle-prefixed callback functions that Moodle core invokes (such as navigation hooks or module instance lifecycle functions). Best practice keeps `lib.php` minimal and puts business logic in autoloaded classes.
- **`db/`:** Stores declarative configuration and database schema files:
  - `install.xml` — XMLDB table definitions created on install.
  - `upgrade.php` — Versioned schema/data migrations during upgrades.
  - `access.php` — Capability definitions and default role permissions.
  - `tasks.php` — Scheduled and ad-hoc background tasks.
- **`lang/` (Required):** Contains translation files (at minimum `lang/en/<plugin>.php`) returning `$string[...]` key-value pairs with no side effects.
- **`classes/`:** Holds PSR-4 autoloaded object-oriented PHP classes mapped to the plugin's namespace (e.g., `\block_online_users\...`).
- **`settings.php`:** Registers plugin-level configuration options under **Site administration** (when the plugin exposes global settings).
- **`view.php` (Where applicable):** Serves the main interactive page for plugins with standalone pages—standard for activity modules (`/mod/<name>/view.php`), whereas blocks usually render inside a `block_<name>` class rather than a standalone `view.php`.

---

## 4. Block Plugin vs. Activity Module Comparison Table

| Aspect | Block Plugin (`block`) | Activity Module (`mod`) |
|---|---|---|
| **Directory** | `blocks/<pluginname>/` (under `public/blocks/` in Moodle 5.1+) | `mod/<modname>/` (under `public/mod/` in Moodle 5.1+) |
| **Frankenstyle Name** | `block_<pluginname>` (e.g., `block_online_users`) | `mod_<modname>` (e.g., `mod_assign`) |
| **Primary Purpose** | Supplemental UI widgets, summaries, or navigation helpers | Core learning activities or resources inside course sections |
| **Page Placement** | Theme block regions/drawers (Dashboard, Front page, Courses) | Main course content sections + dedicated `/mod/<name>/view.php` |
| **Grading & Completion** | Typically none (may display progress from other modules) | Integrates directly with Gradebook and Activity Completion |
| **Subplugins** | Usually self-contained | Often supports subplugins (e.g., `assignsubmission`, `assignfeedback`) |
| **Core Entry Point** | `block_<pluginname>.php` class extending `block_base` | `lib.php`, `mod_form.php`, and `view.php` |

---

## 5. Important Plugin Directories and Files Summary

- `version.php` — Component identity, version number, and Moodle version requirement.
- `lang/en/*.php` — English UI language strings.
- `db/install.xml`, `db/upgrade.php`, `db/access.php`, `db/tasks.php` — Database schema, upgrades, capabilities, and cron tasks.
- `classes/` — Namespaced autoloaded PHP classes (event observers, output renderables, external APIs, helpers).
- `lib.php` — Global Moodle core hook/callback functions.
- `settings.php` — Site Administration settings page definitions.
- `templates/` & `amd/src/` — Mustache templates and AMD JavaScript modules for modern UI components.
- `tests/` — PHPUnit and Behat (`tests/behat/`) automated tests.

---

## 6. Three Viva Answers (Summary)

*(Full detailed answers are recorded in [w7d1-viva-questions.md](./w7d1-viva-questions.md).)*

1. **Block vs. Activity Module:** Blocks are lightweight UI widgets placed in page regions for supplemental info/tools, while activity modules are full course learning components with dedicated pages, grading, and completion tracking.
2. **Course Enrolment in the Database:** Enrolment and permissions are decoupled across multiple tables: `mdl_user` (users), `mdl_course` (courses), `mdl_enrol` (enrolment method instances per course), `mdl_user_enrolments` (active/suspended user participation linked to `enrolid`), `mdl_context` (hierarchical scopes like `CONTEXT_COURSE`), and `mdl_role_assignments` (assigning a role such as Student or Teacher to a user in that context).
3. **`mdl_log` and Modern Moodle Logging:** Legacy `mdl_log` stored flat action logs in older Moodle releases, whereas modern Moodle uses a pluggable logging architecture whose default relational store is `mdl_logstore_standard_log`, capturing structured events (`eventname`, `component`, `action`, `target`, `crud`, `contextid`, `contextlevel`, `contextinstanceid`, `userid`, `courseid`, `timecreated`) for auditing and troubleshooting.

---

## 7. Official Documentation References

- Moodle Developer Docs — Plugin Types Overview: https://moodledev.io/docs/5.0/apis/plugintypes
- Moodle Developer Docs — Common Plugin Files: https://moodledev.io/docs/apis/plugintypes/common-files
- Moodle Developer Docs — Activity Modules: https://moodledev.io/docs/apis/plugintypes/mod
- Moodle Developer Docs — Blocks: https://moodledev.io/docs/apis/plugintypes/blocks
- Moodle Developer Docs — Logging API: https://moodledev.io/docs/apis/subsystems/logging
