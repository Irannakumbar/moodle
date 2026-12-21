<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Core service for idempotent MCQ question import and Moodle quiz creation.
 *
 * @package    local_cynaris_quizbridge
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cynaris_quizbridge;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/mod/quiz/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->libdir . '/questionlib.php');

/**
 * Bridges external AI Quiz Generator services with native Moodle question bank and mod_quiz APIs.
 */
class quiz_service {
    /**
     * Find or create a named question category inside a given context.
     *
     * @param int $contextid Target context ID (course or quiz module context).
     * @param string $categoryname Desired category name.
     * @return \stdClass Question category record.
     */
    public static function get_or_create_category(int $contextid, string $categoryname = ''): \stdClass {
        global $DB;

        $defaultcat = question_get_default_category($contextid, true);
        if (!$defaultcat) {
            throw new \moodle_exception('error', 'question', '', null, 'Could not initialize default question category.');
        }

        $cleanname = trim($categoryname);
        if ($cleanname === '') {
            return $defaultcat;
        }

        $existing = $DB->get_record('question_categories', [
            'contextid' => $contextid,
            'name' => $cleanname,
        ]);
        if ($existing) {
            return $existing;
        }

        $cat = new \stdClass();
        $cat->name = $cleanname;
        $cat->contextid = $contextid;
        $cat->info = 'AI-generated questions imported by Cynaris AI Quiz Bridge.';
        $cat->infoformat = FORMAT_PLAIN;
        $cat->stamp = make_unique_id_code();
        $cat->parent = (int)$defaultcat->id;
        $cat->sortorder = 999;
        $cat->id = $DB->insert_record('question_categories', $cat);

        return $cat;
    }

    /**
     * Resolve the Moodle 5.2+ module-level question bank context for a course.
     *
     * @param \stdClass $course Course record.
     * @return \context_module
     */
    public static function get_course_qbank_context(\stdClass $course): \context_module {
        $qbank = \core_question\local\bank\question_bank_helper::get_default_open_instance_system_type($course, true);
        if (!$qbank) {
            $qbank = \core_question\local\bank\question_bank_helper::create_default_open_instance($course);
        }
        return \context_module::instance($qbank->id);
    }

    /**
     * Import single-correct MCQ items idempotently into a course question category.
     *
     * Uses question_bank_entries.idnumber (derived from externalid or content hash) to prevent duplicates on retry.
     *
     * @param int $courseid Moodle course ID.
     * @param array $questions Validated MCQ payload items.
     * @param string $categoryname Optional category name.
     * @return array Imported/skipped question records with Moodle question IDs.
     */
    public static function import_mcqs(int $courseid, array $questions, string $categoryname = ''): array {
        global $DB, $USER;

        $course = get_course($courseid);
        $coursecontext = self::get_course_qbank_context($course);
        $category = self::get_or_create_category($coursecontext->id, $categoryname);
        $qtype = \question_bank::get_qtype('multichoice');

        $results = [];
        $imported = 0;
        $skipped = 0;

        foreach ($questions as $index => $item) {
            $questiontext = trim((string)($item['question'] ?? ''));
            $options = $item['options'] ?? [];
            $correctid = strtoupper(trim((string)($item['correctAnswer'] ?? '')));
            $explanation = trim((string)($item['explanation'] ?? ''));
            $externalid = trim((string)($item['externalId'] ?? ''));
            $idnumber = $externalid !== ''
                ? \core_text::substr($externalid, 0, 100)
                : 'cynaris_' . substr(sha1(strtolower($questiontext)), 0, 24);

            if ($questiontext === '' || count($options) < 2) {
                throw new \invalid_parameter_exception("Invalid MCQ at index {$index}: missing question or options.");
            }

            // Idempotency check: reuse existing question if idnumber already imported in this category.
            $existingentry = $DB->get_record('question_bank_entries', [
                'questioncategoryid' => $category->id,
                'idnumber' => $idnumber,
            ]);
            if ($existingentry) {
                $existingqid = $DB->get_field_sql(
                    "SELECT qv.questionid
                       FROM {question_versions} qv
                      WHERE qv.questionbankentryid = :qbeid
                   ORDER BY qv.version DESC",
                    ['qbeid' => $existingentry->id],
                    IGNORE_MULTIPLE
                );
                if ($existingqid) {
                    $skipped++;
                    $results[] = [
                        'externalId' => $idnumber,
                        'questionId' => (int)$existingqid,
                        'status' => 'existing',
                    ];
                    continue;
                }
            }

            $form = new \stdClass();
            $form->category = $category->id . ',' . $coursecontext->id;
            $form->name = \core_text::substr($questiontext, 0, 120);
            $form->questiontext = ['text' => $questiontext, 'format' => FORMAT_PLAIN];
            $form->generalfeedback = ['text' => $explanation, 'format' => FORMAT_PLAIN];
            $form->defaultmark = isset($item['marks']) ? max(0.5, (float)$item['marks']) : 1.0;
            $form->penalty = 0.0;
            $form->qtype = 'multichoice';
            $form->single = 1;
            $form->shuffleanswers = 1;
            $form->answernumbering = 'abc';
            $form->showstandardinstruction = 0;
            $form->correctfeedback = ['text' => $explanation, 'format' => FORMAT_PLAIN];
            $form->partiallycorrectfeedback = ['text' => '', 'format' => FORMAT_PLAIN];
            $form->incorrectfeedback = ['text' => $explanation, 'format' => FORMAT_PLAIN];
            $form->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
            $form->idnumber = $idnumber;
            $form->answer = [];
            $form->fraction = [];
            $form->feedback = [];

            $foundcorrect = false;
            foreach ($options as $opt) {
                $optid = strtoupper(trim((string)($opt['id'] ?? '')));
                $opttext = trim((string)($opt['text'] ?? ''));
                $iscorrect = ($optid === $correctid);
                if ($iscorrect) {
                    $foundcorrect = true;
                }
                $form->answer[] = ['text' => $opttext, 'format' => FORMAT_PLAIN];
                $form->fraction[] = $iscorrect ? '1.0' : '0.0';
                $form->feedback[] = ['text' => $iscorrect ? $explanation : '', 'format' => FORMAT_PLAIN];
            }

            if (!$foundcorrect) {
                throw new \invalid_parameter_exception("Invalid MCQ at index {$index}: correctAnswer '{$correctid}' not found in options.");
            }

            $blank = new \stdClass();
            $blank->category = $category->id;
            $blank->createdby = $USER->id;
            $blank->modifiedby = $USER->id;
            $blank->timecreated = time();
            $blank->timemodified = time();
            $blank->qtype = 'multichoice';
            $saved = $qtype->save_question($blank, $form);

            $imported++;
            $results[] = [
                'externalId' => $idnumber,
                'questionId' => (int)$saved->id,
                'status' => 'imported',
            ];
        }

        return [
            'courseId' => (int)$course->id,
            'categoryId' => (int)$category->id,
            'categoryName' => $category->name,
            'importedCount' => $imported,
            'skippedCount' => $skipped,
            'questions' => $results,
        ];
    }

    /**
     * Create a Moodle quiz activity and attach the specified Moodle question IDs.
     *
     * @param int $courseid Target Moodle course ID.
     * @param array $config Quiz settings (title, description, timelimit, attempts, gradepass, shuffle, timeopen, timeclose, grade).
     * @param int[] $questionids Imported Moodle question IDs to attach.
     * @return array Created quiz metadata and real URL.
     */
    public static function create_quiz_with_questions(int $courseid, array $config, array $questionids): array {
        global $DB;

        $course = get_course($courseid);
        $title = trim((string)($config['title'] ?? ''));
        if ($title === '') {
            throw new \invalid_parameter_exception('Quiz title is required.');
        }

        $module = $DB->get_record('modules', ['name' => 'quiz'], '*', MUST_EXIST);

        $moduleinfo = new \stdClass();
        $moduleinfo->modulename = 'quiz';
        $moduleinfo->module = $module->id;
        $moduleinfo->course = $course->id;
        $moduleinfo->section = 0;
        $moduleinfo->visible = 1;
        $moduleinfo->visibleoncoursepage = 1;
        $moduleinfo->name = $title;
        $moduleinfo->intro = trim((string)($config['description'] ?? ''));
        $moduleinfo->introformat = FORMAT_PLAIN;
        $moduleinfo->timeopen = max(0, (int)($config['timeopen'] ?? 0));
        $moduleinfo->timeclose = max(0, (int)($config['timeclose'] ?? 0));
        $moduleinfo->timelimit = max(0, (int)($config['timelimit'] ?? 0));
        $moduleinfo->attempts = max(0, (int)($config['attempts'] ?? 1));
        $moduleinfo->grademethod = QUIZ_GRADEHIGHEST;
        $moduleinfo->overduehandling = 'autosubmit';
        $moduleinfo->graceperiod = 0;
        $moduleinfo->preferredbehaviour = 'deferredfeedback';
        $moduleinfo->questionsperpage = 1;
        $moduleinfo->navmethod = 'free';
        $moduleinfo->shuffleanswers = !empty($config['shuffleanswers']) ? 1 : 0;
        $moduleinfo->grade = isset($config['grade']) ? max(1.0, (float)$config['grade']) : max(1.0, (float)count($questionids));
        $moduleinfo->sumgrades = 0;
        $moduleinfo->decimalpoints = 2;
        $moduleinfo->questiondecimalpoints = -1;
        $moduleinfo->attemptimmediately = 1;
        $moduleinfo->correctnessimmediately = 1;
        $moduleinfo->marksimmediately = 1;
        $moduleinfo->specificfeedbackimmediately = 1;
        $moduleinfo->generalfeedbackimmediately = 1;
        $moduleinfo->rightanswerimmediately = 1;
        $moduleinfo->overallfeedbackimmediately = 1;
        $moduleinfo->attemptopen = 1;
        $moduleinfo->correctnessopen = 1;
        $moduleinfo->marksopen = 1;
        $moduleinfo->specificfeedbackopen = 1;
        $moduleinfo->generalfeedbackopen = 1;
        $moduleinfo->rightansweropen = 1;
        $moduleinfo->overallfeedbackopen = 1;
        $moduleinfo->attemptclosed = 1;
        $moduleinfo->correctnessclosed = 1;
        $moduleinfo->marksclosed = 1;
        $moduleinfo->specificfeedbackclosed = 1;
        $moduleinfo->generalfeedbackclosed = 1;
        $moduleinfo->rightanswerclosed = 1;
        $moduleinfo->overallfeedbackclosed = 1;
        $moduleinfo->browsersecurity = '-';
        $moduleinfo->subnet = '';
        $moduleinfo->quizpassword = '';
        $moduleinfo->completion = 0;
        $moduleinfo->cmidnumber = '';
        $moduleinfo->groupmode = 0;
        $moduleinfo->groupingid = 0;
        $moduleinfo->gradecat = 0;
        $moduleinfo->gradepass = isset($config['gradepass']) ? max(0.0, (float)$config['gradepass']) : 0.0;

        $created = add_moduleinfo($moduleinfo, $course);
        $quiz = $DB->get_record('quiz', ['id' => $created->instance], '*', MUST_EXIST);
        $quiz->cmid = $created->coursemodule;

        $added = 0;
        foreach ($questionids as $qid) {
            $qid = (int)$qid;
            if ($qid > 0 && quiz_add_quiz_question($qid, $quiz, 0, 1.0)) {
                $added++;
            }
        }

        // Recompute quiz sumgrades via Moodle's native grade_calculator.
        $quizsettings = \mod_quiz\quiz_settings::create($quiz->id);
        $quizsettings->get_grade_calculator()->recompute_quiz_sumgrades();

        $quizurl = (new \moodle_url('/mod/quiz/view.php', ['id' => $created->coursemodule]))->out(false);

        return [
            'quizId' => (int)$quiz->id,
            'cmid' => (int)$created->coursemodule,
            'courseId' => (int)$course->id,
            'title' => $quiz->name,
            'questionCount' => $added,
            'maxGrade' => (float)$quiz->grade,
            'timeLimit' => (int)$quiz->timelimit,
            'quizUrl' => $quizurl,
        ];
    }

    /**
     * Fetch verified metadata for an existing quiz.
     *
     * @param int $quizid Quiz instance ID.
     * @return array
     */
    public static function get_quiz_details(int $quizid): array {
        global $DB;

        $quiz = $DB->get_record('quiz', ['id' => $quizid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('quiz', $quiz->id, $quiz->course, false, MUST_EXIST);
        $slotcount = $DB->count_records('quiz_slots', ['quizid' => $quiz->id]);

        return [
            'quizId' => (int)$quiz->id,
            'cmid' => (int)$cm->id,
            'courseId' => (int)$quiz->course,
            'title' => $quiz->name,
            'questionCount' => (int)$slotcount,
            'maxGrade' => (float)$quiz->grade,
            'timeLimit' => (int)$quiz->timelimit,
            'quizUrl' => (new \moodle_url('/mod/quiz/view.php', ['id' => $cm->id]))->out(false),
        ];
    }
}
