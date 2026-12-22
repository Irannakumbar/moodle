# W8D3 Pull Request Documentation

**PR Title:**
`feat(w8d3): add AI learning recommendations from grade and completion data`

**Compare URL:**
https://github.com/Irannakumbar/moodle/compare/feat/w8d2-3m-iranna...feat/w8d3-3m-iranna?expand=1

---

## PR Description

```markdown
## Overview
Implemented **AI Learning Recommendations from Grade + Completion Data** inside `local_cynaris_aitutor` (reusing W8D1's Groq primary + OpenRouter automatic fallback client and adding a quick-launch link in `block_cynaris_stats`).

## Changes
- **Backend Service (`classes/recommendation_service.php`):** Reads real Moodle grades (`{grade_grades}`, `{grade_items}`) and course completions (`{course_completions}`) strictly scoped to `$USER->id`, builds a PII-free snapshot, calls Groq -> OpenRouter via `ai_service`, parses/validates JSON recommendations, and falls back transparently to deterministic rule-based recommendations (`rule_based`) when AI is unconfigured/offline or malformed.
- **External API (`classes/external/get_recommendations.php`, `db/services.php`):** Registered `local_cynaris_aitutor_get_recommendations` with `require_login()`, guest rejection, and `local/cynaris_aitutor:use`.
- **UI (`recommendations.php`, `templates/recommendations_page.mustache`, `styles.css`, `block_cynaris_stats.php`):** Responsive Plum & Mauve recommendations page with KPI summary, priority cards, provider badge, course progress table, and Dashboard block quick-link.

## Testing
- `php -l` passed on all modified/new PHP files; `admin/cli/upgrade.php` upgraded `local_cynaris_aitutor` to `2026122200` (`0.23s`).
- Live CLI render check (`docs/evidence/w8d3/live-render-check.txt`): verified service registration and `2587` bytes rendered HTML.
- PHPUnit `recommendation_service_test.php`: **5 tests, 23 assertions, 0 failures/errors** (2 Moodle core PHP 8.5 deprecation notices in `pgsql_native_moodle_database.php`).
- PHPUnit `ai_service_test.php` regression: **OK (11 tests, 56 assertions)**.
```
