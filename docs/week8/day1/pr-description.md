# W8D1 Pull Request Documentation

**PR Title:**
`feat(w8d1): implement AI Tutor integration with Groq primary and OpenRouter fallback`

**Compare URL:**
https://github.com/Irannakumbar/moodle/compare/feat/w7d5-3m-iranna...feat/w8d1-3m-iranna?expand=1

---

## PR Description

```markdown
## Overview
Implemented the **Cynaris AI Tutor** (`local_cynaris_aitutor`) for Moodle `5.2.6+` using **Groq API** as the primary provider and **OpenRouter API** as automatic fallback, with a quick-launch link in `block_cynaris_stats`.

## Changes
- **Backend AI Service (`classes/ai_service.php`):** Uses `core\http_client`, always calls Groq first, automatically falls back once to OpenRouter on HTTP errors/timeouts/invalid JSON, enforces bounded timeouts, sanitizes prompt history, sends zero student PII, and applies MUC per-user rate limiting (`db/caches.php`).
- **Security & Admin Config (`settings.php`, `db/access.php`, `db/services.php`, `classes/external/ask_tutor.php`, `classes/privacy/provider.php`):** Keys stored securely via `admin_setting_configpasswordunmask`, never sent to frontend JS or logs; external AJAX service enforces `require_login()`, non-guest check, `sesskey`, capability `local/cynaris_aitutor:use`, and `can_access_course()`.
- **UI (`index.php`, `templates/tutor_page.mustache`, `styles.css`, `amd/src/tutor.js`, `amd/build/tutor.min.js`):** Responsive Plum & Mauve tutor interface with course context selector, starter prompts, loading state, provider badge (`Groq` vs `OpenRouter (Automatic Fallback)`), and `.textContent` XSS-safe rendering.
- **Block Navigation (`public/blocks/cynaris_stats/block_cynaris_stats.php`):** Added capability-checked **Open AI Tutor** link in the block footer.

## Testing
- `php -l` passed on all 14 PHP files; `node --check` passed on `tutor.js` and `tutor.min.js`.
- `php admin/cli/upgrade.php --non-interactive` installed `local_cynaris_aitutor` (`2026121800`) cleanly.
- `php vendor\bin\phpunit public\local\cynaris_aitutor\tests\ai_service_test.php`: **OK (11 tests, 56 assertions)** covering Groq success, OpenRouter fallback, dual outage, 401 auth errors, timeouts, empty input, guest access denial, invalid JSON, long input/PII guard, rate limiting, and health status key masking.
- `php vendor\bin\phpunit --testsuite block_cynaris_stats_testsuite`: **Tests: 11, Assertions: 96, Deprecations: 2** (0 failures/errors; 2 PHP 8.5 core deprecations).
```
