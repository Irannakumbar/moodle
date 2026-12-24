# CHANGELOG — Weeks 7 & 8 Moodle Internship Project

## What Was Built
- **W7D1 (`feat/w7d1-3m-iranna`):** Installed Moodle `5.2.6+` (`MOODLE_502_STABLE`) locally with PostgreSQL `16.15` & PHP `8.5.12`, created initial course/users (`w7d1_teacher`, `w7d1_student`), documented plugin architecture concepts.
- **W7D2 (`feat/w7d2-3m-iranna`):** Documented 5 core Moodle tables (`mdl_course`, `mdl_user`, `mdl_grade_grades`, `mdl_course_completions`, `mdl_log` / `mdl_logstore_standard_log`), Mermaid ER diagram, and 3 tested SQL queries.
- **W7D3 (`feat/w7d3-3m-iranna`):** Built `block_cynaris_stats` Moodle block plugin with permission-scoped KPIs, language strings, capabilities, privacy provider, and PHPUnit tests.
- **W7D4 (`feat/w7d4-3m-iranna`):** Built Student Progress Dashboard with Chart.js visualisations from real Moodle grade data (`progress_helper.php`, Mustache template, AMD JS).
- **W7D5 (`feat/w7d5-3m-iranna`):** Studied `mod_quiz` & `core_question` assessment engine, fixed mobile overflow, added chart loading indicators, surfaced quiz results table, and aligned UI to Plum & Mauve.
- **W8D1 (`feat/w8d1-3m-iranna`):** Built `local_cynaris_aitutor` plugin with Groq primary + automatic single-attempt OpenRouter fallback, secure admin settings, MUC rate limiting, `health.php`, retry button, and 11 mocked PHPUnit tests.
- **W8D2 (`feat/w8d2-3m-iranna`):** Built `local_cynaris_quizbridge` REST plugin for idempotent `mod_qbank` (`CONTEXT_MODULE`) MCQ import and real `mod_quiz` creation in Moodle `5.2.6+`.
- **W8D3 (`feat/w8d3-3m-iranna`):** Built AI Learning Recommendations from real grade + completion data with PII-free snapshots and rule-based fallback (`5 tests, 23 assertions`).
- **W8D4 (`feat/w8d4-3m-iranna`):** Audited 3 core queries with PostgreSQL `EXPLAIN (ANALYZE, BUFFERS)`, added 4 targeted partial/composite indexes (`docs/week8/day4/indexes.sql`), verified `Index Only Scan` on `mdl_logstore_standard_log`, and documented before/after timings.

## What Was Fixed
- Restored missing `<?php` opening tag in `public/blocks/cynaris_stats/classes/progress_helper.php` caught by PHPUnit.
- Fixed mobile horizontal overflow and missing `aria-busy` chart loading states in `block_cynaris_stats`.
- Updated `local_cynaris_quizbridge` to use Moodle `5.2`'s required `CONTEXT_MODULE` (`mod_qbank`) context instead of `CONTEXT_COURSE`.
- Added idempotency via `question_bank_entries.idnumber` so retrying MCQ imports never duplicates questions.
- Eliminated 18-row heap filtering on 7-day login queries via `idx_cynaris_log_action_time`.

## Known Issues / Remaining Items
- `upstream/main` is Moodle `6.0dev` (requires PostgreSQL 17), while this local environment runs Moodle `5.2.6+` on PostgreSQL `16.15` — all branches stay cleanly on `MOODLE_502_STABLE`.
- PHP `8.5.12` emits deprecation notices from Moodle `5.2.6+` core files (`lib/moodlelib.php`, `lib/classes/plugininfo/base.php`, `lib/classes/plugin_manager.php`, `lib/dml/pgsql_native_moodle_database.php`).
- Live LLM calls require the site administrator to paste Groq/OpenRouter keys in Moodle Admin Settings (kept out of Git).
- `local_cynaris_aitutor` does not yet persist multi-turn chat history in Moodle DB tables (kept transiently in browser session memory for privacy).
