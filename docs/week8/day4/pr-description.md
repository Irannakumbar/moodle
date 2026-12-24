# W8D4 Pull Request Documentation

**PR Title:**
`perf(w8d4): audit slow Moodle queries with EXPLAIN and add targeted indexes`

**Compare URL:**
https://github.com/Irannakumbar/moodle/compare/feat/w8d3-3m-iranna...feat/w8d4-3m-iranna?expand=1

---

## PR Description

```markdown
## Overview
Completed W8D4 database performance audit on PostgreSQL `16.15` (Moodle `5.2.6+`) using `EXPLAIN (ANALYZE, BUFFERS)` across the 3 heaviest queries used by `block_cynaris_stats` and `local_cynaris_aitutor`, added 4 non-destructive partial/composite indexes, and wrote a full W7–W8 `CHANGELOG.md`.

## Key Results
- **Q2 (`mdl_logstore_standard_log` 7-day logins):** `0.473 ms -> 0.183 ms`, converted from `Index Scan` (18 rows removed by filter) to **`Index Only Scan`** (`Heap Fetches: 0`) via `idx_cynaris_log_action_time`.
- **Q1 (`mdl_grade_grades` join):** `0.153 ms -> 0.081 ms`, cost `27.37 -> 19.20`, added partial index `idx_cynaris_gg_user_visible`.
- **Q3 (`mdl_user_enrolments` + `mdl_enrol` + `mdl_course_completions`):** `0.266 ms -> 0.152 ms`, cost `31.24 -> 10.29`, added `idx_cynaris_enrol_active` and `idx_cynaris_ue_active`.

## Files
- `docs/week8/day4/indexes.sql`
- `docs/week8/day4/performance-audit.md`
- `docs/week8/day4/CHANGELOG.md`
- `docs/evidence/w8d4/explain-before.txt`
- `docs/evidence/w8d4/explain-after.txt`
```
