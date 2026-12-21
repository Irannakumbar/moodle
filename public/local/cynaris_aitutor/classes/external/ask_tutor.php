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
 * External AJAX API endpoint for submitting questions to the Cynaris AI Tutor.
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cynaris_aitutor\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_cynaris_aitutor\ai_service;

defined('MOODLE_INTERNAL') || die();

/**
 * Handles authenticated, capability-checked student AI Tutor requests.
 */
class ask_tutor extends external_api {
    /**
     * Define external function parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'question' => new external_value(PARAM_TEXT, 'Student study question'),
            'courseid' => new external_value(PARAM_INT, 'Optional enrolled course ID context', VALUE_DEFAULT, 0),
            'history' => new external_value(PARAM_RAW, 'Optional JSON-encoded recent conversation turns', VALUE_DEFAULT, '[]'),
        ]);
    }

    /**
     * Validate user session/capability, verify course access, and call ai_service.
     *
     * @param string $question Student question.
     * @param int $courseid Optional course ID.
     * @param string $history JSON conversation turns.
     * @return array
     */
    public static function execute(string $question, int $courseid = 0, string $history = '[]'): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'question' => $question,
            'courseid' => $courseid,
            'history' => $history,
        ]);

        if (!isloggedin() || isguestuser()) {
            throw new \moodle_exception('error_guest_denied', 'local_cynaris_aitutor');
        }

        $systemcontext = \context_system::instance();
        self::validate_context($systemcontext);
        require_capability('local/cynaris_aitutor:use', $systemcontext);

        $coursetitle = '';
        if ((int)$params['courseid'] > SITEID) {
            $course = get_course((int)$params['courseid']);
            $coursecontext = \context_course::instance($course->id);
            if (!can_access_course($course, null, '', true) && !has_capability('moodle/course:viewhiddencourses', $coursecontext)) {
                throw new \moodle_exception('error_invalid_course', 'local_cynaris_aitutor');
            }
            $coursetitle = format_string($course->fullname, true, ['context' => $coursecontext, 'escape' => false]);
        }

        $decodedhistory = json_decode((string)$params['history'], true);
        if (!is_array($decodedhistory)) {
            $decodedhistory = [];
        }

        $service = ai_service::from_config();
        return $service->ask_question(
            (int)$USER->id,
            (string)$params['question'],
            $decodedhistory,
            $coursetitle
        );
    }

    /**
     * Define normalized JSON return schema.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether an AI response was generated'),
            'provider' => new external_value(PARAM_TEXT, 'Provider that answered: groq, openrouter, or empty on failure'),
            'fallbackused' => new external_value(PARAM_BOOL, 'True if automatic OpenRouter fallback was triggered'),
            'model' => new external_value(PARAM_TEXT, 'Model name returned or configured'),
            'response' => new external_value(PARAM_RAW, 'AI Tutor plain-text educational explanation'),
            'error' => new external_value(PARAM_TEXT, 'Safe user-facing error message when success is false'),
        ]);
    }
}
