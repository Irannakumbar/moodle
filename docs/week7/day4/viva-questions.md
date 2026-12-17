# W7D4: Progress Dashboard — Viva Questions & Answers

## 1. What is Chart.js?
Chart.js is an open-source JavaScript library for rendering interactive, responsive HTML5 `<canvas>` charts (bar, line, doughnut, pie, radar, etc.). Moodle `5.2.6+` ships **Chart.js `v4.5.1`** directly inside core (`public/lib/amd/src/chartjs-lazy.js`), loaded via Moodle's AMD module `core/chartjs`.

## 2. Why did we use Chart.js?
Using Moodle's built-in `core/chartjs` module requires zero external CDNs, adapts cleanly to desktop and mobile containers, supports tooltips and legends out of the box, and cleanly destroys/recreates `<canvas>` instances when data updates.

## 3. What is Moodle's `grade_items` table?
`{grade_items}` (`mdl_grade_items`) defines every gradable item in a course—activities (`itemtype = 'mod'`, e.g., `assign`, `quiz`), manual gradebook items (`'manual'`), category totals, and the overall course total (`'course'`). It holds `courseid`, `itemname`, `itemmodule`, `grademax`, `grademin`, and `hidden`.

## 4. What is Moodle's `grade_grades` table?
`{grade_grades}` (`mdl_grade_grades`) stores each user's actual grade record for a specific `itemid` (`itemid` → `grade_items.id`, `userid` → `user.id`), including `rawgrade`, `finalgrade`, `rawgrademax`, `rawgrademin`, `hidden`, `excluded`, `timecreated`, and `timemodified`.

## 5. How does PHP retrieve student grades?
In `classes/progress_helper.php`, PHP loads the user's enrolled visible courses via `enrol_get_my_courses()`, then runs a parameterized `$DB->get_records_sql()` query joining `{grade_grades}`, `{grade_items}`, `{course}`, and `{course_categories}` filtered strictly by `gg.userid = :userid`, `gg.finalgrade IS NOT NULL`, `gg.hidden = 0`, `gg.excluded = 0`, `gi.hidden = 0`, and `gi.gradetype = GRADE_TYPE_VALUE`.

## 6. How does PHP communicate with JavaScript?
PHP builds a structured associative array of normalized `0–100%` chart datasets, encodes it safely using `json_encode(..., JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)` inside a `<script type="application/json" data-cynaris-chart-data>` tag in `progress_dashboard.mustache`, and passes only the DOM selector (`#cynaris-progress-dashboard`) via `$PAGE->requires->js_call_amd('block_cynaris_stats/dashboard', 'init', ...)`.

## 7. How are charts generated?
`amd/src/dashboard.js` (and `amd/build/dashboard.min.js`) imports `core/chartjs`, parses the JSON payload, destroys any previous `Chart` instance bound to each `<canvas>` ID (`chartInstances[canvasId].destroy()`), and instantiates four responsive Chart.js v4 visualisations: Performance by Course (bar), Grade Distribution (doughnut), Progress Over Time (line), and Assignment Performance (bar).

## 8. How does the dashboard protect student privacy?
`dashboard.php` enforces `require_login()`, `progress_helper` rejects guests (`isguestuser()`), courses are scoped with `enrol_get_my_courses()`, SQL queries bind `gg.userid = :userid` to the logged-in user's own ID, hidden/excluded grades are filtered out, and all output is escaped via Mustache/Moodle formatting APIs.

## 9. What happens when no grades are available?
When `mdl_grade_grades` has no matching rows (as on a brand-new course), PHP sets `hasgrades = false` and `hasData = false` on each chart dataset, the template shows clean empty-state alerts (*"No graded activities available yet."*), and `dashboard.js` skips chart rendering cleanly with zero JavaScript errors.

## 10. What was the most challenging part?
Ensuring Moodle's RequireJS AMD loader discovered our JS module without Grunt/Node `node_modules` installed—solved by inspecting `public/lib/classes/requirejs.php` and providing both `amd/src/dashboard.js` and a named AMD bundle `amd/build/dashboard.min.js` backed by Moodle's built-in `core/chartjs` (`v4.5.1`).

---

## Short Spoken Summary for Internship Evaluation
> "For W7D4, I extended our `block_cynaris_stats` Moodle block with a responsive Student Progress Dashboard powered by real Moodle gradebook data and Chart.js. On the backend, `progress_helper.php` uses `enrol_get_my_courses()` and parameterized `$DB->get_records_sql()` queries across `grade_grades`, `grade_items`, `course`, and `course_categories`—strictly scoped to the logged-in student and excluding hidden or excluded grades. PHP normalizes scores to percentages and passes safe JSON through our Mustache template to a Moodle AMD module (`block_cynaris_stats/dashboard`) that uses Moodle's built-in Chart.js (`core/chartjs`) to draw four responsive charts—Performance by Course, Grade Distribution, Progress Over Time, and Assignment Performance—while destroying old chart instances and handling empty gradebooks gracefully. Everything is verified with 11 passing PHPUnit tests (89 assertions) and clean JS/PHP syntax checks."
