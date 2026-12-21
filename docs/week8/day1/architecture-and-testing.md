# W8D1: AI Tutor Integration Architecture & Testing

- **Plugin:** `local_cynaris_aitutor` (`public/local/cynaris_aitutor/`)
- **Moodle Version:** `5.2.6+` (`MOODLE_502_STABLE`)
- **Primary Provider:** Groq Chat Completions API (`https://api.groq.com/openai/v1/chat/completions`)
- **Fallback Provider:** OpenRouter Chat Completions API (`https://openrouter.ai/api/v1/chat/completions`)

---

## 1. Why a Local Plugin (`local_cynaris_aitutor`)?

In Moodle architecture, `local_*` plugins are the standard location for site-wide backend services, secure admin configuration (`settings.php`), external AJAX endpoints (`db/services.php`), MUC cache definitions (`db/caches.php`), and navigation integrations — keeping W7D3–W7D5's `block_cynaris_stats` focused on statistics while adding an optional **Open AI Tutor** launch link in the block footer.

---

## 2. Request & Automatic Fallback Flow

```text
Student (Moodle Browser UI)
   │  POST /lib/ajax/service.php (sesskey + local_cynaris_aitutor_ask_tutor)
   ▼
local_cynaris_aitutor\external\ask_tutor::execute()
   │  require_login(), guest rejection, local/cynaris_aitutor:use capability, course access check
   ▼
local_cynaris_aitutor\ai_service::ask_question()
   ├── Input validation (empty check, maxquestionlength limit, role-safe history sanitization)
   ├── Per-user MUC sliding-window rate limit check (ratelimitperminute)
   ├── Primary: call_groq() via core\http_client (bounded timeout)
   │      └── HTTP 2xx + valid choices[0].message.content -> { success: true, provider: "groq", fallbackused: false }
   └── On failure (missing key, HTTP 4xx/5xx, ConnectException/timeout, invalid JSON, empty content):
          Log sanitized diagnostic -> call_openrouter() once (no retry loop)
          ├── Success -> { success: true, provider: "openrouter", fallbackused: true }
          └── Failure -> { success: false, error: safe translated error message }
```

---

## 3. Security Checklist

- **API Key Protection:** Stored via `admin_setting_configpasswordunmask` in `{config_plugins}`; never hardcoded, logged, or sent to JavaScript/Mustache templates.
- **Authentication & Authorization:** `require_login()`, explicit `isguestuser()` rejection, `local/cynaris_aitutor:use` capability check, and `can_access_course()` verification when course context is selected.
- **CSRF Protection:** `core/ajax` enforces Moodle `sesskey` via `/lib/ajax/service.php`; progressive POST fallback validates `require_sesskey()`.
- **Output & XSS Safety:** UI renders tutor responses strictly via `element.textContent` in AMD JS (`amd/src/tutor.js`, `amd/build/tutor.min.js`) and Mustache `{{text}}` auto-escaping on server render.
- **Privacy Protection:** Only sanitized prompts and optional course titles leave Moodle; zero student PII (`email`, `firstname`, `lastname`, `userid`, grades) is sent to Groq or OpenRouter (`classes/privacy/provider.php`).

---

## 4. Verified 10-Scenario Testing Plan (`tests/ai_service_test.php`)

All 10 scenarios run deterministically via Guzzle `MockHandler` + `core\http_client` without consuming live API credits:

| # | Scenario | Observed Verification |
| --- | --- | --- |
| 1 | Groq primary success | `test_groq_primary_success` — returns `provider = 'groq'`, `fallbackused = false`, 1 HTTP call |
| 2 | Groq failure → OpenRouter fallback | `test_groq_failure_triggers_openrouter_fallback` — HTTP 503 on Groq triggers OpenRouter (`fallbackused = true`), 2 HTTP calls |
| 3 | Both providers unavailable | `test_both_providers_unavailable` — HTTP 500 + 502 returns safe translated error without keys |
| 4 | Invalid API credentials (`401`) | `test_invalid_api_credentials_safe_error` — masks keys from error message |
| 5 | API timeout (`ConnectException`) | `test_api_timeout_triggers_fallback` — falls back cleanly to OpenRouter |
| 6 | Empty student question | `test_empty_question_rejected_without_http_calls` — rejected with 0 HTTP calls |
| 7 | Unauthorized / guest user | `test_guest_user_denied_by_external_api` — throws `moodle_exception` |
| 8 | Invalid/malformed API JSON | `test_invalid_api_response_triggers_fallback` — falls back cleanly to OpenRouter |
| 9 | Oversized input & PII guard | `test_long_input_rejected_and_no_pii_sent` — rejects >100 chars, strips spoofed `system` history turns |
| 10 | Rate limit & overload guard | `test_rate_limit_blocks_excess_requests` — blocks 3rd call when limit = 2/min |

- **PHPUnit AI Tutor Suite:** `OK (10 tests, 50 assertions)` ([phpunit-aitutor-output.txt](../../evidence/w8d1/phpunit-aitutor-output.txt))
- **Block Regression Suite:** `Tests: 11, Assertions: 96, Deprecations: 2.` (`0` failures, `0` errors; 2 Moodle core PHP 8.5 deprecations) ([phpunit-block-regression.txt](../../evidence/w8d1/phpunit-block-regression.txt))
- **Live CLI Render Check:** Version `2026121800`, service `local_cynaris_aitutor\external\ask_tutor::execute`, rendered `3046` bytes ([live-render-check.txt](../../evidence/w8d1/live-render-check.txt))
