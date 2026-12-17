# W7D5: Moodle Assessment Engine Study (`mod_quiz` & `core_question`)

- **Moodle Version:** `5.2.6+ (Build: 20261215)` (`MOODLE_502_STABLE`)
- **Primary Modules Studied:** `public/mod/quiz/` and `public/question/engine/`
- **Grade Dashboard Consumer:** `public/blocks/cynaris_stats/classes/progress_helper.php`

---

## 1. Architecture Overview

Moodle separates **quiz orchestration** (`mod_quiz` — timing, attempts, access rules, gradebook aggregation) from **question state and scoring** (`core_question` / `question_engine` — rendering questions, validating responses, tracking state transitions, and computing marks per question).

```text
Quiz Settings & Slots (mod_quiz)
   ├── mdl_quiz, mdl_quiz_slots, mdl_quiz_sections, mdl_quiz_grade_items
   └── mdl_question_references ──► Question Bank (mdl_question_bank_entries -> mdl_question_versions -> mdl_question)

Student Attempt Runtime (quiz_attempt + question_engine)
   ├── startattempt.php ──► quiz_prepare_and_start_new_attempt()
   │                        └── question_engine::make_questions_usage_by_activity('mod_quiz', $context)
   ├── attempt.php      ──► quiz_attempt::render_question() / autosave.ajax.php
   ├── processattempt.php ► quiz_attempt::process_attempt() -> process_submit() -> process_grade_submission()
   └── review.php       ──► attempt_summary_information + graded question feedback

Grading & Gradebook Sync
   └── mod_quiz\grade_calculator::recompute_final_grade()
          ├── Updates mdl_quiz_grades (first / last / average / highest attempt)
          └── Calls quiz_update_grades() ──► mdl_grade_items & mdl_grade_grades
                                                 └── Consumed by block_cynaris_stats (progress_helper.php)
```

---

## 2. How Assessments / Quizzes Are Created

1. **Activity Configuration:** Teachers create a Quiz activity via `public/mod/quiz/mod_form.php` and `lib.php`, storing settings in `{quiz}` (`course`, `name`, `sumgrades`, `grade`, `grademethod`, `preferredbehaviour`, `overduehandling`, `timeopen`, `timeclose`, `timelimit`).
2. **Adding Questions & Structure:** `public/mod/quiz/edit.php` and `edit_rest.php` add questions to `{quiz_slots}` (slot order, `page`, `maxmark`) and `{quiz_sections}` (section headings, `shufflequestions`).
3. **Question References:** `{question_references}` links each quiz slot to a Question Bank entry (`{question_bank_entries}`), enabling versioned questions without duplicating question content directly into `{quiz_slots}`.
4. **Sum of Marks:** `mod_quiz\grade_calculator::recompute_quiz_sumgrades()` recalculates `{quiz}.sumgrades` from `SUM(maxmark)` in `{quiz_slots}`.

---

## 3. How Questions and Answers Are Stored

- **Question Bank Hierarchy:**
  - `{question_categories}`: Organizes questions by context (course, category, quiz).
  - `{question_bank_entries}`: Stable logical identifier for a question.
  - `{question_versions}`: Tracks revision numbers (`version`, `status`) pointing to `{question}`.
  - `{question}`: Core question text, `qtype` (e.g., `multichoice`, `truefalse`, `shortanswer`), and `defaultmark`.
- **Answers & Question-Type Options:**
  - `{question_answers}` stores answer choices, fractions (`1.0` = 100% credit, `0.0` = wrong), and per-answer feedback.
  - Type-specific tables (verified in PostgreSQL `information_schema.tables`): `{question_truefalse}`, `{question_numerical}`, `{question_calculated}`, `{question_ddwtos}`, `{question_gapselect}`, `{question_multianswer}`, `{question_hints}`.

---

## 4. How Students Attempt Assessments

1. **Validation & Pre-flight (`public/mod/quiz/startattempt.php`):**
   - Enforces `require_login()`, `require_sesskey()`, and checks `$quizobj->has_questions()`.
   - Evaluates access rules via `$quizobj->get_access_manager($timenow)` (`mod_quiz\access_manager` — passwords, time windows, attempt limits) and `quiz_validate_new_attempt()`.
2. **Creating the Attempt (`public/mod/quiz/locallib.php`):**
   - `quiz_prepare_and_start_new_attempt()` creates a `question_usage_by_activity` (`$quba = question_engine::make_questions_usage_by_activity('mod_quiz', $quizobj->get_context())`) with the quiz's `preferredbehaviour` (e.g., `deferredfeedback`, `interactive`).
   - Saves `$quba` into `{question_usages}`, `{question_attempts}`, `{question_attempt_steps}`, and `{question_attempt_step_data}`.
   - Inserts a `{quiz_attempts}` row where `uniqueid` references `$quba->get_id()` and `state = 'inprogress'`.
3. **Attempt Rendering (`public/mod/quiz/attempt.php`):**
   - Loads `quiz_attempt` (which calls `question_engine::load_questions_usage_by_activity($this->attempt->uniqueid)` in `classes/quiz_attempt.php:207`).
   - Renders each slot via `quiz_attempt::render_question()` and supports background autosave via `autosave.ajax.php`.

---

## 5. How Answers Are Submitted and Evaluated

1. **Request Processing (`public/mod/quiz/processattempt.php`):**
   - Enforces `require_login()`, `require_sesskey()`, attempt ownership (`$attemptobj->get_userid() == $USER->id`), `mod/quiz:attempt` capability, and page sequence validation (`check_page_access($thispage)`).
   - Invokes `$attemptobj->process_attempt($timenow, $finishattempt, $timeup, $thispage)` (`classes/quiz_attempt.php:2148`).
2. **Submitting & Grading (`classes/quiz_attempt.php:1864–1925`):**
   - `process_submit()` runs inside a database transaction (`$DB->start_delegated_transaction()`), processes submitted responses (`$this->quba->process_all_actions($timestamp)`), persists step data (`question_engine::save_questions_usage_by_activity($this->quba)`), sets `state = self::SUBMITTED`, updates `{quiz_attempts}`, and fires `\mod_quiz\event\attempt_submitted`.
   - `process_grade_submission()` invokes `$this->quba->finish_all_questions($timestamp)`, saves the final question states, sets `$this->attempt->sumgrades = $this->quba->get_total_mark()` and `state = self::FINISHED`, and updates `{quiz_attempts}`.

---

## 6. How Scores and Grades Are Calculated

Implemented in `public/mod/quiz/classes/grade_calculator.php`:
1. `recompute_final_grade(?int $userid, array $attempts)` loads all attempts for the user (`quiz_get_user_attempts()`).
2. `compute_final_grade_from_attempts()` applies `{quiz}.grademethod`:
   - `QUIZ_ATTEMPTFIRST` — first attempt `sumgrades`
   - `QUIZ_ATTEMPTLAST` — latest attempt `sumgrades`
   - `QUIZ_GRADEAVERAGE` — mean of non-null `sumgrades`
   - `QUIZ_GRADEHIGHEST` — maximum `sumgrades`
3. `quiz_rescale_grade($bestgrade, $quiz, false)` scales raw `sumgrades` to `{quiz}.grade` (maximum quiz grade).
4. Updates `{quiz_grades}` and invokes `quiz_update_grades($quiz, $userid)`, which writes the grade into Moodle's central Gradebook (`{grade_items}` with `itemmodule = 'quiz'` and `{grade_grades}`).

---

## 7. How Assessment Results Are Displayed

- **Quiz Review Page (`public/mod/quiz/review.php`):**
  - Enforces `require_login()`, `check_review_capability()`, and quiz review timing options (`$attemptobj->get_display_options(true)`).
  - Builds summary metadata via `mod_quiz\output\attempt_summary_information::create_for_attempt()` (start/finish times, duration, raw marks, scaled grade, overall feedback from `{quiz_feedback}`).
  - Renders each reviewed question with correctness state, student response, and question feedback.
- **Progress Dashboard (`public/blocks/cynaris_stats/classes/progress_helper.php`):**
  - Queries `{grade_grades}` + `{grade_items}` (`itemtype IN ('mod', 'manual')`) for the logged-in user, normalizing assessment marks (`mod_quiz`, `mod_assign`, etc.) into percentages for KPIs and Chart.js visualisations.

---

## 8. Key Source Files & Database Tables Summary

- **Source Files:** `public/mod/quiz/startattempt.php`, `attempt.php`, `processattempt.php`, `review.php`, `locallib.php`, `classes/quiz_attempt.php`, `classes/grade_calculator.php`, `public/question/engine/datalib.php`, `questionusage.php`, `questionattempt.php`.
- **Quiz Tables:** `mdl_quiz`, `mdl_quiz_slots`, `mdl_quiz_sections`, `mdl_quiz_grade_items`, `mdl_quiz_feedback`, `mdl_quiz_overrides`, `mdl_quiz_attempts`, `mdl_quiz_grades`.
- **Question Engine Tables:** `mdl_question_categories`, `mdl_question_bank_entries`, `mdl_question_versions`, `mdl_question`, `mdl_question_answers`, `mdl_question_usages`, `mdl_question_attempts`, `mdl_question_attempt_steps`, `mdl_question_attempt_step_data`.
- **Gradebook Tables:** `mdl_grade_items`, `mdl_grade_grades`.
