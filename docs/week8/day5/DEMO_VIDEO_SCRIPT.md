# 3-Minute Demo Video Script (W8D5 + W9)

> **Status:** Script prepared — **NOT recorded or uploaded yet.** Record using OBS Studio / Loom / Windows Game Bar and paste your final video link into your PR.

## Timeline & Speaking Script

### 0:00–0:30 — Introduction & Overview
- **Screen:** Slide / `README.md` showing project title and architecture diagram.
- **Script:** "Hi, I'm Iranna Kumbar, a Full Stack Development Intern at Cynaris Solutions. Over Weeks 7 to 9, I extended Moodle 5.2 with AI-powered learning tools and built a tested Laravel Career Intelligence API."

### 0:30–1:00 — Moodle Dashboard & Progress Charts
- **Screen:** `http://localhost:8000/my/` → `block_cynaris_stats` → **Open Progress Dashboard**.
- **Script:** "Here is my custom `block_cynaris_stats` plugin with permission-scoped KPIs. Clicking into the Progress Dashboard shows Chart.js visualisations built from real Moodle grade data in our Plum & Mauve responsive layout, plus recent quiz and assessment results."

### 1:00–1:40 — Authentication & Core Functionality
- **Screen:** Course view (`Cynaris Full Stack Development Training`), student enrolment, and Laravel `/admin/dashboard` (or `php artisan test`).
- **Script:** "Authentication and role-based access control are enforced everywhere. Students only see their own grades, admins see platform-wide metrics, and in our Laravel API I implemented 10 integration tests covering registration, login, invalid credentials, protected endpoints, employer job postings, matching scores, CIA insights, and the public job portal."

### 1:40–2:15 — AI Integration Workflows
- **Screen:** `/local/cynaris_aitutor/index.php` → `/local/cynaris_aitutor/recommendations.php` → `/local/cynaris_aitutor/health.php`.
- **Script:** "My `local_cynaris_aitutor` plugin uses Groq as the primary LLM with an automatic single-attempt OpenRouter fallback. API keys stay server-side and zero student personal info is sent externally. The Recommendations page turns real grade and completion data into prioritized study steps, with a rule-based fallback if AI is offline. I also built `local_cynaris_quizbridge` to import AI-generated MCQs into Moodle 5.2's question bank without duplicates."

### 2:15–2:40 — Performance Audit & Deployment Readiness
- **Screen:** `docs/week8/day4/performance-audit.md` + `docs/week8/day5/Dockerfile` & `render.yaml`.
- **Script:** "Using PostgreSQL `EXPLAIN ANALYZE`, I added 4 targeted partial and composite indexes—turning our 7-day login query into an `Index Only Scan` with zero heap fetches. For deployment, I prepared a Docker image and Render Blueprint with persistent `/var/moodledata` storage and PostgreSQL 16."

### 2:40–3:00 — Conclusion & Future Improvements
- **Screen:** Terminal showing passing PHPUnit & `php artisan test` summary + GitHub PR page.
- **Script:** "All custom Moodle and Laravel test suites pass cleanly. Next, I'd add persistent AI chat threads with GDPR export/delete and live streaming responses. Thank you for watching!"

## Recording Checklist
- [ ] Run `php artisan test` and confirm all tests pass
- [ ] Open `http://localhost:8000` and confirm Moodle responds cleanly
- [ ] Record 1080p screen + clear audio (~3 minutes)
- [ ] Upload to YouTube (Unlisted) or Google Drive and add link to your PR
