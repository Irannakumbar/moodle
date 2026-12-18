# W8D1: CIA Mentor Review Interactions

> **Status:** **NOT SUBMITTED YET** — Prompts prepared for manual submission in the Cynaris portal CIA Mentor chat.

---

## Interaction 1 — Design & Provider Architecture Review

```text
Please review my W8D1 AI Tutor design inside Moodle 5.2 (`local_cynaris_aitutor`):
1. Created a dedicated `local_cynaris_aitutor` plugin with `classes/ai_service.php` using Moodle's `core\http_client`.
2. Request flow: `ask_tutor::execute()` (external AJAX API with `sesskey`, `require_login()`, `local/cynaris_aitutor:use`, and `can_access_course()`) -> `ai_service::ask_question()` -> Groq primary -> single automatic OpenRouter fallback on HTTP error, timeout, or invalid JSON.
3. Security: keys stored via `admin_setting_configpasswordunmask`, never exposed to browser JS or logs, per-user MUC rate limiting, and zero student PII sent externally.
Does this meet production Moodle security and fallback reliability standards?
```

**Actual CIA Feedback:**
*(Pending manual submission)*

---

## Interaction 2 — Code Quality, Testing & Git Readiness Review

```text
Please review my W8D1 implementation and test evidence on branch `feat/w8d1-3m-iranna`:
1. UI: `index.php`, `templates/tutor_page.mustache`, `styles.css` (Plum & Mauve theme), `amd/src/tutor.js` + `amd/build/tutor.min.js` (DOM `.textContent` XSS protection, loading state, multi-turn history, error box).
2. Verification: `php -l` passed on all 14 PHP files, `node --check` passed on both JS files, `admin/cli/upgrade.php` installed `local_cynaris_aitutor` (`2026121800`), live CLI template render succeeded, and PHPUnit `ai_service_test.php` passed (`OK (10 tests, 50 assertions)` covering all 10 mocked scenarios) plus `block_cynaris_stats_testsuite` regression (`11 tests, 96 assertions, 0 failures`).
Is the branch ready for PR submission?
```

**Actual CIA Feedback:**
*(Pending manual submission)*
