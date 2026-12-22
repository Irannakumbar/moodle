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
 * External API: verify and fetch Moodle quiz details.
 *
 * @package    local_cynaris_quizbridge
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cynaris_quizbridge\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_cynaris_quizbridge\quiz_service;

defined('MOODLE_INTERNAL') || die();

class get_quiz extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'quizid' => new external_value(PARAM_INT, 'Moodle quiz instance ID'),
        ]);
    }

    public static function execute(int $quizid): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), ['quizid' => $quizid]);
        $quiz = $DB->get_record('quiz', ['id' => $params['quizid']], '*', MUST_EXIST);
        $coursecontext = \context_course::instance($quiz->course);
        self::validate_context($coursecontext);
        require_capability('local/cynaris_quizbridge:manage', $coursecontext);

        return quiz_service::get_quiz_details($params['quizid']);
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'quizId' => new external_value(PARAM_INT, 'Quiz instance ID'),
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'courseId' => new external_value(PARAM_INT, 'Course ID'),
            'title' => new external_value(PARAM_TEXT, 'Quiz title'),
            'questionCount' => new external_value(PARAM_INT, 'Number of questions attached'),
            'maxGrade' => new external_value(PARAM_FLOAT, 'Maximum quiz grade'),
            'timeLimit' => new external_value(PARAM_INT, 'Time limit in seconds'),
            'quizUrl' => new external_value(PARAM_URL, 'Direct Moodle quiz URL'),
        ]);
    }
}
