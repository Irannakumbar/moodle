# W7D1: Moodle Setup and Installation Verification

## 1. Environment Details

- **Operating System:** Microsoft Windows 10 Pro (`10.0.19045`, 64-bit)
- **Hardware:** `7.88 GB` RAM total; `C:\` ~`0.45 GB` free, `D:\` `91.38 GB` free
- **Git:** `git version 2.54.0.windows.1`
- **Moodle Repository:** `D:\moodle-development\moodle`
  - `origin`: `https://github.com/Irannakumbar/moodle.git`
  - `upstream`: `https://github.com/moodle/moodle.git`
  - Branch: `feat/w7d1-3m-iranna` (based on `upstream/MOODLE_502_STABLE`, `5.2.6+ Build: 20261208`)
- **Moodle Docker Repository:** `D:\moodle-development\moodle-docker` (cloned from `https://github.com/moodlehq/moodle-docker.git`)
- **Local Runtime Stack (Fallback):**
  - PHP `8.5.12` (`C:\php\php.exe` with `intl`, `soap`, `pgsql`, `pdo_pgsql`, `gd`, `curl`, `mbstring`, `sodium`, `zip`, `opcache`, `max_input_vars = 5000`)
  - Composer `2.11.2` (`composer install --no-dev --classmap-authoritative --ignore-platform-req=php`)
  - PostgreSQL `16.15` (`postgresql-x64-16`, listening on `localhost:5432`)
  - Data directory: `D:\moodle-development\moodledata` (outside the Git repository)

---

## 2. Docker Startup Status

- **Status:** **BLOCKED (Skipped due to `C:\` storage constraint)**
- `moodlehq/moodle-docker` was cloned and inspected (`bin/moodle-docker-compose.cmd`, `config.docker-template.php`, `db.pgsql.yml`).
- Installing WSL 2 and Docker Desktop failed on `C:\` (`There is not enough disk space on your computer`).
- To proceed without blocking Moodle installation, a local native PHP 8.5.12 + PostgreSQL 16.15 environment was configured on `D:\` without modifying Moodle core files.

---

## 3. Moodle Web Installation & URL

- **Local URL:** `http://localhost:8000` (served from `D:\moodle-development\moodle\public` via PHP built-in development server with an external router script `D:\moodle-development\moodle-router.php`)
- **Moodle Version:** `5.2.6+ (Build: 20261208)` (`MOODLE_502_STABLE`, `MATURITY_STABLE`)
- **Database:** PostgreSQL `16.15`, database `moodle`, prefix `mdl_`
- **Site Name:** `Cynaris Moodle Development` (`Cynaris Moodle`)
- **Installation Status:** **COMPLETED** — database tables created, `admin` profile configured (`Asia/Kolkata`), Dashboard loaded, and `Site administration` accessible. `config.php` remains untracked via `.gitignore`.

---

## 4. Course, Users, and Enrolment Verification

Verified via direct PostgreSQL queries against `moodle`:

| Item | Target | Verified Status | Database Evidence |
|---|---|---|---|
| **Course** | `Cynaris Full Stack Development Training` (`CYNARIS-W7D1`) | **COMPLETED** | `mdl_course`: `id=2`, `shortname='CYNARIS-W7D1'`, `category=1` |
| **Teacher User** | `w7d1_teacher` (`Cynaris Teacher`, `teacher@example.com`) | **COMPLETED** | `mdl_user`: `id=3`, `confirmed=1`, `suspended=0`, `deleted=0` |
| **Student User** | `w7d1_student` (`Cynaris Student`, `student@example.com`) | **COMPLETED** | `mdl_user`: `id=4`, `confirmed=1`, `suspended=0`, `deleted=0` |
| **Teacher Course Role** | `w7d1_teacher` assigned `Teacher` (`editingteacher`) in `CYNARIS-W7D1` | **INCOMPLETE** | Currently assigned `student` (`enrol_status=0`, `method=manual`) — needs role update in Participants UI |
| **Student Enrolment** | `w7d1_student` enrolled as `Student` in `CYNARIS-W7D1` | **NOT STARTED** | No row in `mdl_user_enrolments` for `w7d1_student` (`id=4`) yet |

---

## 5. Evidence Files

- [01-moodle-dashboard.png](../evidence/w7d1/01-moodle-dashboard.png) — Verified genuine screenshot of the installed `Cynaris Moodle` Dashboard logged in as `Admin`.
- Remaining Phase 8 screenshots (`02-course-created.png`, `03-course-participants.png`, `04-teacher-role.png`, `05-student-enrolment.png`) are pending completion of the enrolment/role update in the Moodle UI.

---

## 6. Remaining Limitations

1. **Docker Containers:** `moodle-docker` containers (`webserver`, `db`) are not running because Docker Desktop/WSL 2 could not be installed on `C:\` due to insufficient disk space.
2. **Enrolment & Role Assignment:** `w7d1_student` still needs to be enrolled into `CYNARIS-W7D1`, and `w7d1_teacher` needs its course role changed from `student` to `editingteacher` (`Teacher`), followed by capturing the remaining 4 screenshots.
3. **CIA Mentor Reviews:** Two CIA mentor interactions (`docs/w7d1-cia-review.md`) have not been recorded yet.
