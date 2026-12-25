# Cynaris Solutions — Moodle LMS AI Integration & Career Intelligence

## 1. Project Title
**Cynaris Moodle LMS AI Suite & Career Intelligence Platform** (Weeks 7–9 Full Stack Development Internship)

## 2. Project Overview
Extends Moodle `5.2.6+` (`MOODLE_502_STABLE`) with custom plugins for learning statistics, Chart.js progress analytics, an AI Study Tutor (Groq primary + OpenRouter fallback), an AI Quiz Bridge REST API, and AI Learning Recommendations — paired with a Laravel `13` Career Intelligence API (`student-api`) and MERN AI Quiz Generator (`ai-quiz-generator`).

## 3. Problem Statement
Standard LMS platforms track grades and completions in raw tables without giving students interactive tutoring, instant quiz authoring from notes, or personalized next-step study plans.

## 4. Main Features
- **Statistics Block (`block_cynaris_stats`):** Permission-scoped KPIs (admin/teacher/student views), completion counts, recent 7-day activity.
- **Progress Dashboard (`block_cynaris_stats/dashboard.php`):** Chart.js visualisations from real Moodle grade data + Plum & Mauve responsive UI + recent quiz/assessment results table.
- **AI Study Tutor (`local_cynaris_aitutor`):** Groq primary + single-attempt OpenRouter automatic fallback, MUC rate limiting, safe `health.php`, retry button, zero student PII sent externally.
- **AI Quiz Bridge (`local_cynaris_quizbridge`):** REST API for idempotent `mod_qbank` (`CONTEXT_MODULE`) MCQ import and real `mod_quiz` creation.
- **AI Learning Recommendations (`local_cynaris_aitutor/recommendations.php`):** Prioritized study plan from real grade + completion data with transparent rule-based fallback.
- **Database Performance Audit (`docs/week8/day4/`):** `EXPLAIN (ANALYZE, BUFFERS)` baseline + 4 targeted PostgreSQL indexes (`idx_cynaris_log_action_time` → `Index Only Scan`).
- **Laravel Career Intelligence API (`student-api`):** Admin Dashboard (seekers, jobs, matches, top demanded skills), Job Posting & Matching service, CIA insights endpoint, and 10 integration feature tests.

## 5. Technology Stack
- **LMS:** Moodle `5.2.6+`, PHP `8.3+` (tested on `8.5.12`), PostgreSQL `16.15`, Mustache, AMD JS, Chart.js `4.5.1`, PHPUnit `11.5`
- **AI:** Groq Chat Completions API (primary), OpenRouter API (automatic fallback)
- **Quiz Generator App:** React `18`, Vite `6`, Axios, Node.js `24`, Express, MongoDB/Mongoose, JWT, Zod, `pdf-parse`
- **Career Intelligence API:** Laravel `13`, Sanctum, SQLite (testing), PHPUnit `12.5`, Blade

## 6. Architecture Overview
- Moodle custom plugins live cleanly under `public/blocks/cynaris_stats/`, `public/local/cynaris_aitutor/`, and `public/local/cynaris_quizbridge/` with **zero core Moodle edits**.
- External services use `core\http_client`, capability checks, `sesskey` CSRF protection, and server-side credential storage.

## 7. Project Folder Structure
- `public/blocks/cynaris_stats/` — Stats block & Chart.js Progress Dashboard
- `public/local/cynaris_aitutor/` — AI Tutor, `health.php`, Recommendations, Privacy provider
- `public/local/cynaris_quizbridge/` — REST bridge for `mod_qbank` import & `mod_quiz` creation
- `docs/week7/`, `docs/week8/`, `docs/evidence/` — Architecture notes, ER diagrams, EXPLAIN logs, PHPUnit evidence

## 8. Installation Instructions
```powershell
git clone https://github.com/Irannakumbar/moodle.git
cd moodle
git checkout feat/w8d5-3m-iranna
```

## 9. Local Development Setup
- Configure PostgreSQL `16`, PHP `8.3+` with `intl`, `zip`, `gd`, `mbstring`, `curl`, `openssl`, `sodium`, `pgsql`, `pdo_pgsql`, and `config.php`.
- Run `php admin\cli\upgrade.php --non-interactive` and `php admin\cli\purge_caches.php`.

## 10. Environment Variable Configuration
- Moodle AI keys are stored securely in **Site administration → Plugins → Local plugins → Cynaris AI Tutor** (never committed to Git).
- Reference template: `public/local/cynaris_aitutor/.env.example`.

## 11. Database Setup
- Standard Moodle PostgreSQL schema + optional performance indexes in `docs/week8/day4/indexes.sql`.

## 12. How to Run the Application
```powershell
php -S localhost:8000 -t public
```

## 13. How to Run Tests
```powershell
# Moodle PHPUnit suites
php -d error_reporting=24575 vendor\bin\phpunit public\local\cynaris_aitutor\tests\ai_service_test.php
php -d error_reporting=24575 vendor\bin\phpunit public\local\cynaris_aitutor\tests\recommendation_service_test.php
php -d error_reporting=24575 vendor\bin\phpunit --testsuite block_cynaris_stats_testsuite

# Laravel integration tests (in cynaris-internship-Iranna/student-api)
php artisan test
```

## 14. Production Deployment Instructions
See [DEPLOYMENT.md](./DEPLOYMENT.md), [Dockerfile](./Dockerfile), and [render.yaml](./render.yaml).

## 15. Deployment URL
*Not deployed yet — requires live Render/Railway account credentials.*

## 16. Screenshots Section
*Add live browser screenshots of Dashboard, Progress Charts, AI Tutor, Recommendations, and Production URL after recording.*

## 17. Known Limitations
- `upstream/main` targets Moodle `6.0dev` (requires PostgreSQL 17); local setup runs `MOODLE_502_STABLE` on PostgreSQL `16.15`.
- PHP `8.5.12` produces deprecation notices from Moodle `5.2.6+` core files.
- AI Tutor chat history is kept transiently in browser session memory rather than persisted in DB tables.

## 18. Future Improvements
- Persist AI Tutor conversations with full GDPR export/delete hooks.
- Add Playwright/Behat end-to-end browser tests and streaming token responses.

## 19. Contributors & Credits
- **Author:** Iranna Kumbar — Cynaris Solutions Full Stack Development Internship
- **Core Platform:** Moodle HQ (`https://github.com/moodle/moodle`)
