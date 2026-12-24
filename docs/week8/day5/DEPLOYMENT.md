# Production Deployment Guide (Render / Railway)

> **Status:** Deployment configs are ready in this folder (`Dockerfile`, `render.yaml`). Live cloud deployment requires your personal Render or Railway account credentials, so no production URL is claimed yet.

## 1. Deploy on Render (Recommended)
1. Push branch `feat/w8d5-3m-iranna` to `https://github.com/Irannakumbar/moodle`.
2. Log in at https://dashboard.render.com → **New** → **Blueprint**.
3. Select repository `Irannakumbar/moodle` and point to `docs/week8/day5/render.yaml`.
4. Set `MOODLE_WWWROOT` to your assigned `https://<service>.onrender.com` URL.
5. Ensure `/var/moodledata` persistent disk is mounted (`10 GB`) and PostgreSQL `16` is provisioned.
6. After first boot, run Moodle CLI upgrade and configure cron:
   ```bash
   php admin/cli/upgrade.php --non-interactive
   php admin/cli/purge_caches.php
   ```
7. In Moodle Admin UI: **Site administration → Plugins → Local plugins → Cynaris AI Tutor** — enter your `GROQ_API_KEY` and `OPENROUTER_API_KEY` (never commit keys to Git).

## 2. Post-Deployment Verification Checklist
- [ ] Homepage and `/login/index.php` load over HTTPS with no HTTP 500
- [ ] Admin login and logout work
- [ ] `Cynaris Full Stack Development Training` course loads and enrolment works
- [ ] `block_cynaris_stats` and Progress Dashboard render cleanly
- [ ] `/local/cynaris_aitutor/index.php` and `/local/cynaris_aitutor/recommendations.php` load
- [ ] `/local/cynaris_aitutor/health.php` returns JSON without exposing API keys
- [ ] Cron job executes `admin/cli/cron.php` every minute
