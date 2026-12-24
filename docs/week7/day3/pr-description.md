# W7D3 Pull Request Documentation

**PR Title:**
`W7D3: Build Cynaris Statistics Moodle Block Plugin`

**Target Base ← Compare:**
`MOODLE_502_STABLE` ← `feat/w7d3-3m-iranna`

**Compare URL:**
https://github.com/Irannakumbar/moodle/compare/MOODLE_502_STABLE...feat/w7d3-3m-iranna?expand=1

---

## PR Description

```markdown
## Overview
Implemented a Moodle block plugin (`block_cynaris_stats`) that displays authorized course, enrolment, user, course completion, and recent activity statistics inside Moodle 5.2.6+.

## Features
- Moodle block scaffold under `public/blocks/cynaris_stats/`
- Responsive statistics dashboard rendered via Mustache template (`templates/stats_dashboard.mustache`) and theme-compatible CSS (`styles.css`)
- Permission-aware data access (`db/access.php` with `block/cynaris_stats:viewglobalstats`, `addinstance`, `myaddinstance`)
- Moodle language strings (`lang/en/block_cynaris_stats.php`)
- Plugin metadata (`version.php`) and Privacy API `null_provider` (`classes/privacy/provider.php`)
- PHPUnit tests (`tests/block_cynaris_stats_test.php`), README, viva notes, and evidence

## Technical Implementation
- **Moodle APIs:** Uses `enrol_get_my_courses()`, `count_enrolled_users()`, `\completion_info`, `has_capability()`, `format_string()`, `userdate()`, and `$OUTPUT->render_from_template()`.
- **Database Handling:** Uses `$DB` parameterized queries with `{table}` placeholders (`{course}`, `{user}`, `{enrol}`, `{user_enrolments}`, `{course_completions}`, `{logstore_standard_log}`), gracefully falling back to **Unavailable** when completion or log stores are disabled or restricted.
- **Security:** Enforces authentication (`isloggedin()` / `!isguestuser()`), course access checks, and `block/cynaris_stats:viewglobalstats` so ordinary students never see site-wide user counts or other users' private activity.

## Testing
- `php -l` syntax checks: Passed on all 7 plugin PHP files.
- `php admin/cli/upgrade.php --non-interactive`: Passed; `block_cynaris_stats` (`2026121500`) registered in `mdl_block`, `mdl_config_plugins`, and `mdl_capabilities`.
- `vendor/bin/phpunit public/blocks/cynaris_stats/tests/block_cynaris_stats_test.php`: **Passed (`Tests: 8, Assertions: 59, Failures: 0, Errors: 0`)** on Moodle `5.2.6+`, PHP `8.5.12`, PostgreSQL `16.15`.
- Live CLI render verification confirmed `admin` receives site-wide metrics while `w7d1_student` sees only personal courses and `Unavailable` for restricted admin metrics.

## Evidence
- `docs/evidence/w7d3/plugin-structure.txt`
- `docs/evidence/w7d3/phpunit-output.txt`
- `docs/evidence/w7d3/live-render-verification.txt`
- `docs/evidence/w7d3/upgrade-verification.txt`

## Checklist
- [x] Plugin structure created.
- [x] Moodle upgrade successful.
- [x] Block installation verified.
- [x] Dashboard rendering verified (via CLI render & PHPUnit; browser screenshot pending manual capture).
- [x] Permission checks verified.
- [x] PHP syntax checked.
- [x] Tests executed (`8 tests, 59 assertions`).
- [x] Documentation added.
- [x] Changes pushed.
```
