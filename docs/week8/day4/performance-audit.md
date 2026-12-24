# W8D4: Performance Audit — EXPLAIN Queries & Index Optimisation

- **Database:** `PostgreSQL 16.15` (Moodle `5.2.6+`, `MOODLE_502_STABLE`)
- **Raw Evidence:** [explain-before.txt](../../evidence/w8d4/explain-before.txt) · [explain-after.txt](../../evidence/w8d4/explain-after.txt)
- **SQL Migration Script:** [indexes.sql](./indexes.sql)

---

## 1. Before vs After Results (`EXPLAIN (ANALYZE, BUFFERS)`)

| Query | Before Execution | After Execution | Before Plan Time | After Plan Time | Before Cost | After Cost | Key Finding |
| --- | --- | --- | --- | --- | --- | --- | --- |
| **Q1** (`grade_grades` + `grade_items` + `course`) | `0.153 ms` | **`0.081 ms`** | `73.292 ms` | `2.902 ms` | `27.36..27.37` | `19.20..19.20` | Partial index `idx_cynaris_gg_user_visible` added for `finalgrade IS NOT NULL AND hidden = 0 AND excluded = 0` |
| **Q2** (`logstore_standard_log` 7-day logins) | `0.473 ms` | **`0.183 ms`** | `57.889 ms` | `1.335 ms` | `8.20..8.21` | `8.30..8.31` | Converted from `Index Scan` (removed **18** rows via filter) to **`Index Only Scan`** using `idx_cynaris_log_action_time` (`Heap Fetches: 0`) |
| **Q3** (`user_enrolments` + `enrol` + `course_completions`) | `0.266 ms` | **`0.152 ms`** | `34.044 ms` | `2.533 ms` | `31.23..31.24` | `10.28..10.29` | Cost reduced ~67% after `ANALYZE` + active partial indexes (`idx_cynaris_enrol_active`, `idx_cynaris_ue_active`) |

> **Honest Dev-Scale Note:** Planning times dropped sharply on the second run largely because PostgreSQL metadata pages were warmed in shared buffers; on small dev tables (0–3 rows), PostgreSQL intentionally prefers `Seq Scan` over an index scan. At production scale (thousands of grades/enrolments), the added partial/composite indexes prevent full-table scans. `Q2` already switched directly to **`Index Only Scan`** with `Heap Fetches: 0`.

---

## 2. Indexes Added (Non-Destructive)

1. `idx_cynaris_gg_user_visible` on `mdl_grade_grades (userid, itemid) WHERE finalgrade IS NOT NULL AND hidden = 0 AND excluded = 0`
2. `idx_cynaris_log_action_time` on `mdl_logstore_standard_log (action, timecreated)`
3. `idx_cynaris_enrol_active` on `mdl_enrol (status, courseid) WHERE status = 0`
4. `idx_cynaris_ue_active` on `mdl_user_enrolments (enrolid, userid) WHERE status = 0`

## 3. Rollback

```sql
DROP INDEX IF EXISTS idx_cynaris_gg_user_visible;
DROP INDEX IF EXISTS idx_cynaris_log_action_time;
DROP INDEX IF EXISTS idx_cynaris_enrol_active;
DROP INDEX IF EXISTS idx_cynaris_ue_active;
```
