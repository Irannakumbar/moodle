# W7D5 — Assessment UI Bug Fix & Verification Evidence

## 1. Identified UI Bugs & Root Causes

1. **Mobile Horizontal Overflow (`styles.css`)**
   - **Problem:** `.cynaris-charts-grid` and `.cynaris-kpi-grid` used fixed minimum track widths (`minmax(290px, 1fr)` / `minmax(180px, 1fr)`), causing horizontal overflow on narrow mobile viewports (`< 576px`) and tight theme drawers.
   - **Root Cause:** Fixed pixel minimums exceed `100%` of narrow flex/grid containers inside Moodle card padding.
   - **Fix:** Updated grid columns to `minmax(min(100%, 260px), 1fr)` and `minmax(min(100%, 150px), 1fr)`, added `min-width: 0` / `overflow-x: hidden`, and added `@media (max-width: 576px)` responsive padding and chart height rules.

2. **Missing Chart Loading State & AMD Build Sync (`templates/progress_dashboard.mustache`, `amd/src/dashboard.js`, `amd/build/dashboard.min.js`)**
   - **Problem:** Chart containers rendered empty blank boxes while `core/chartjs` lazy-loaded, with no accessible busy indicator, and `dashboard.min.js` had to stay in sync with `dashboard.js` because Moodle's RequireJS loader serves `amd/build/*.min.js`.
   - **Root Cause:** No initial `aria-busy="true"` / loading placeholder existed on `.cynaris-chart-wrapper` elements.
   - **Fix:** Added `.cynaris-chart-loading` (`role="status"`, `aria-busy="true"`) inside each chart wrapper in `progress_dashboard.mustache` and added `markWrapperReady()` in both `amd/src/dashboard.js` and `amd/build/dashboard.min.js` to clear `aria-busy` and hide the loading placeholder once Chart.js renders or falls back to the empty state.

3. **Quiz & Assessment Results Omitted on Progress Dashboard (`classes/progress_helper.php`, `templates/progress_dashboard.mustache`, `lang/en/block_cynaris_stats.php`)**
   - **Problem:** While W7D4 showed `mod_assign` bars, graded `mod_quiz` attempts and other graded activities lacked a clear recent-results breakdown table on the Progress Dashboard.
   - **Root Cause:** `progress_helper.php` only built chart arrays (`assignmentPerformance` filtered to `itemmodule === 'assign'`) without returning a formatted recent-assessments list across graded modules (`quiz`, `assign`, manual items).
   - **Fix:** Added `progress_helper::build_assessment_results_list()` and a responsive **Recent Assessments & Quiz Results** table (`assessments`, `hasassessments`) while preserving W7D4's `assignmentPerformance` chart untouched.

4. **Off-Brand Blue/Green Accents Replaced with Plum & Mauve (`styles.css`, `block_cynaris_stats.php`, `templates/*.mustache`, `amd/*/dashboard*.js`)**
   - **Problem:** Existing UI buttons, card borders, badges, and Chart.js datasets used default Bootstrap blue (`btn-primary`, `#0d6efd`) and green (`#198754`).
   - **Fix:** Applied a cohesive, accessible **Plum & Mauve** palette (`#5B2C6F`, `#4A235A`, `#7D3C98`, `#8E44AD`, `#B388EB`, `#D2B4DE`, `#F5EEF8`, `#FAF5FC`) across CSS tokens, `.cynaris-btn-plum`, badges, borders, and Chart.js datasets.

## 2. Files Created or Modified (W7D5)

- **Documentation & Evidence:**
  - `docs/week7/day5/assessment-engine-study.md` (Commit 1)
  - `docs/week7/day5/ui-bug-and-verification.md`
  - `docs/week7/day5/cia-review.md`
  - `docs/week7/day5/pr-description.md`
  - `docs/evidence/w7d5/live-render-check.txt`
  - `docs/evidence/w7d5/phpunit-output.txt`
- **Plugin (`public/blocks/cynaris_stats/`, 0 Moodle core files changed):**
  - `version.php` (bumped to `2026121700` / `1.2.0`)
  - `block_cynaris_stats.php`
  - `classes/progress_helper.php`
  - `lang/en/block_cynaris_stats.php`
  - `styles.css`
  - `templates/progress_dashboard.mustache`
  - `templates/stats_dashboard.mustache`
  - `amd/src/dashboard.js`
  - `amd/build/dashboard.min.js`
  - `tests/progress_helper_test.php`

## 3. Verification Results (Actually Executed)

| Check | Command | Observed Result |
| --- | --- | --- |
| PHP Syntax | `php -l` across all 10 plugin PHP files | `No syntax errors detected` on all 10 files |
| JS Syntax | `node --check` on `dashboard.js` and `dashboard.min.js` | Exit code `0` (`JS exit: 0`) |
| Moodle CLI Upgrade | `php admin/cli/upgrade.php --non-interactive` | `-->block_cynaris_stats ++ Success (0.37 seconds) ++` |
| Cache Purge | `php admin/cli/purge_caches.php` | Succeeded (exit `0`) |
| Live CLI Render | `verify_w7d4.php` for `admin` and `w7d1_student` (`docs/evidence/w7d5/live-render-check.txt`) | Valid JSON charts + rendered HTML (`4017` bytes `admin`, `4137` bytes `w7d1_student`) |
| PHPUnit Suite | `php -d error_reporting=24575 vendor\bin\phpunit --testsuite block_cynaris_stats_testsuite` (`docs/evidence/w7d5/phpunit-output.txt`) | `Tests: 11, Assertions: 96, Deprecations: 2.` (`0` failures, `0` errors; deprecations are in Moodle core `lib/classes/plugininfo/base.php:446` and `lib/classes/plugin_manager.php:729` under PHP `8.5.12`) |

## 4. Git Details

- **Branch:** `feat/w7d5-3m-iranna` (branched from `feat/w7d4-3m-iranna`)
- **Commit 1:** `298326a5dba` — `Study assessment engine and document execution flow`
- **Commit 2:** `Fix assessment UI bug and add verification evidence` (see `git log -n 2` for full hash)
