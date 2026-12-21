# Cynaris AI Tutor (`local_cynaris_aitutor`)

Moodle local plugin implementing a secure, permission-controlled AI Study Tutor with **Groq API** as the primary LLM provider and **OpenRouter API** as automatic fallback.

## Architecture

- **Plugin Type:** `local_cynaris_aitutor` (`public/local/cynaris_aitutor/`)
  - Separates site-wide AI configuration, external AJAX web services, MUC rate limiting, and privacy declarations from `block_cynaris_stats` while linking cleanly from the Dashboard block.
- **Request Flow:**
  ```text
  Student (Browser UI)
     │  POST /lib/ajax/service.php (sesskey + core/ajax)
     ▼
  local_cynaris_aitutor\external\ask_tutor
     │  require_login() + non-guest + local/cynaris_aitutor:use + course access check
     ▼
  local_cynaris_aitutor\ai_service::ask_question()
     ├── 1. Input length & empty check + MUC per-user rate limit
     ├── 2. Primary: Groq API (core\http_client -> Chat Completions)
     │       └── Success -> { success: true, provider: "groq", fallbackused: false }
     └── 3. On failure / timeout / invalid JSON:
             Automatic Fallback: OpenRouter API (single attempt, no retry loops)
             ├── Success -> { success: true, provider: "openrouter", fallbackused: true }
             └── Failure -> { success: false, error: safe translated message }
  ```

## Security Measures

- **No Keys in Frontend or Git:** API keys are saved via `admin_setting_configpasswordunmask` under *Site administration → Plugins → Local plugins → Cynaris AI Tutor* and never sent to JavaScript or logged.
- **CSRF & Capability Checks:** Protected by Moodle `require_login()`, guest user rejection, `local/cynaris_aitutor:use`, and `sesskey` validation (`core/ajax` + form fallback).
- **Privacy & XSS:** Only the sanitized study prompt and optional course title are transmitted externally (zero student PII); browser chat messages render strictly via `.textContent`.

## Files

- `version.php` — Plugin metadata (`local_cynaris_aitutor`, Moodle 5.2+)
- `settings.php` — Admin configuration for Groq, OpenRouter, timeout, max length, rate limit
- `db/access.php`, `db/caches.php`, `db/services.php` — Capabilities, MUC rate-limit cache, external AJAX API
- `classes/ai_service.php` — Primary Groq + automatic OpenRouter fallback orchestrator (`core\http_client`)
- `classes/external/ask_tutor.php` — Moodle external API entrypoint
- `classes/privacy/provider.php` — External API metadata + empty DB user data provider
- `index.php`, `health.php`, `templates/tutor_page.mustache`, `styles.css`, `amd/src/tutor.js`, `amd/build/tutor.min.js` — Plum & Mauve UI with retry button + safe JSON health endpoint
- `.env.example` — Reference config/environment variable names (placeholder values only)
- `tests/ai_service_test.php` — PHPUnit tests covering all 10 mocked scenarios + health status secret masking

## Verification

- PHP & JS syntax checks (`php -l`, `node --check`)
- Moodle plugin installation & cache purge (`php admin/cli/upgrade.php --non-interactive`, `php admin/cli/purge_caches.php`)
- PHPUnit suite (`php vendor\bin\phpunit public/local/cynaris_aitutor/tests/ai_service_test.php`)
