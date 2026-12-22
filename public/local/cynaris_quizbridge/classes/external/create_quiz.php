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
 * External API: create a Moodle quiz activity and attach imported questions.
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

class create_quiz extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Target course ID'),
            'title' => new external_value(PARAM_TEXT, 'Quiz title'),
            'description' => new external_value(PARAM_TEXT, 'Quiz description', VALUE_DEFAULT, ''),
            'timelimit' => new external_value(PARAM_INT, 'Time limit in seconds', VALUE_DEFAULT, 600),
            'attempts' => new external_value(PARAM_INT, 'Max attempts (0 = unlimited)', VALUE_DEFAULT, 1),
            'grade' => new external_value(PARAM_FLOAT, 'Maximum quiz grade', VALUE_DEFAULT, 10.0),
            'gradepass' => new external_value(PARAM_FLOAT, 'Passing grade', VALUE_DEFAULT, 0.0),
            'shuffleanswers' => new external_value(PARAM_BOOL, 'Shuffle answer options', VALUE_DEFAULT, true),
            'timeopen' => new external_value(PARAM_INT, 'Unix timestamp quiz opens', VALUE_DEFAULT, 0),
            'timeclose' => new external_value(PARAM_INT, 'Unix timestamp quiz closes', VALUE_DEFAULT, 0),
            'questionids' => new external_multiple_structure(new external_value(PARAM_INT, 'Moodle question ID')),
        ]);
    }

    public static function execute(
        int $courseid,
        string $title,
        string $description = '',
        int $timelimit = 600,
        int $attempts = 1,
        float $grade = 10.0,
        float $gradepass = 0.0,
        bool $shuffleanswers = true,
        int $timeopen = 0,
        int $timeclose = 0,
        array $questionids = []
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'title' => $title,
            'description' => $description,
            'timelimit' => $timelimit,
            'attempts' => $attempts,
            'grade' => $grade,
            'gradepass' => $gradepass,
            'shuffleanswers' => $shuffleanswers,
            'timeopen' => $timeopen,
            'timeclose' => $timeclose,
            'questionids' => $questionids,
        ]);

        $coursecontext = \context_course::instance($params['courseid']);
        self::validate_context($coursecontext);
        require_capability('local/cynaris_quizbridge:manage', $coursecontext);
        require_capability('mod/quiz:addinstance', $coursecontext);

        return quiz_service::create_quiz_with_questions($params['courseid'], $params, $params['questionids']);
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
