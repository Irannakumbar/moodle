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
 * External API: idempotently import single-correct MCQs into Moodle question bank.
 *
 * @package    local_cynaris_quizbridge
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cynaris_quizbridge\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_cynaris_quizbridge\quiz_service;

defined('MOODLE_INTERNAL') || die();

class import_questions extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Moodle course ID'),
            'categoryname' => new external_value(PARAM_TEXT, 'Optional question category name', VALUE_DEFAULT, ''),
            'questions' => new external_multiple_structure(
                new external_single_structure([
                    'externalId' => new external_value(PARAM_TEXT, 'Unique external ID for idempotency', VALUE_DEFAULT, ''),
                    'question' => new external_value(PARAM_TEXT, 'Question stem text'),
                    'correctAnswer' => new external_value(PARAM_ALPHA, 'Correct option ID (e.g., A)'),
                    'explanation' => new external_value(PARAM_TEXT, 'Answer explanation', VALUE_DEFAULT, ''),
                    'marks' => new external_value(PARAM_FLOAT, 'Default mark', VALUE_DEFAULT, 1.0),
                    'options' => new external_multiple_structure(
                        new external_single_structure([
                            'id' => new external_value(PARAM_ALPHA, 'Option letter ID'),
                            'text' => new external_value(PARAM_TEXT, 'Option text'),
                        ])
                    ),
                ])
            ),
        ]);
    }

    public static function execute(int $courseid, string $categoryname = '', array $questions = []): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'categoryname' => $categoryname,
            'questions' => $questions,
        ]);

        $coursecontext = \context_course::instance($params['courseid']);
        self::validate_context($coursecontext);
        require_capability('local/cynaris_quizbridge:manage', $coursecontext);
        require_capability('moodle/question:add', $coursecontext);

        return quiz_service::import_mcqs($params['courseid'], $params['questions'], $params['categoryname']);
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'courseId' => new external_value(PARAM_INT, 'Course ID'),
            'categoryId' => new external_value(PARAM_INT, 'Question category ID'),
            'categoryName' => new external_value(PARAM_TEXT, 'Question category name'),
            'importedCount' => new external_value(PARAM_INT, 'Newly imported questions'),
            'skippedCount' => new external_value(PARAM_INT, 'Existing questions reused'),
            'questions' => new external_multiple_structure(
                new external_single_structure([
                    'externalId' => new external_value(PARAM_TEXT, 'Idempotency key'),
                    'questionId' => new external_value(PARAM_INT, 'Moodle question ID'),
                    'status' => new external_value(PARAM_ALPHA, 'imported or existing'),
                ])
            ),
        ]);
    }
}
