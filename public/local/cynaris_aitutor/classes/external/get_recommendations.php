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
 * External AJAX API returning personalized learning recommendations for the logged-in student.
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cynaris_aitutor\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_cynaris_aitutor\recommendation_service;

defined('MOODLE_INTERNAL') || die();

class get_recommendations extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    public static function execute(): array {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            throw new \moodle_exception('error_guest_denied', 'local_cynaris_aitutor');
        }

        $systemcontext = \context_system::instance();
        self::validate_context($systemcontext);
        require_capability('local/cynaris_aitutor:use', $systemcontext);

        $service = new recommendation_service();
        $result = $service->get_recommendations((int)$USER->id);

        return [
            'success' => (bool)$result['success'],
            'provider' => (string)$result['provider'],
            'fallbackused' => (bool)$result['fallbackused'],
            'model' => (string)$result['model'],
            'summary' => (string)$result['summary'],
            'recommendations' => $result['recommendations'],
        ];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether recommendations were generated'),
            'provider' => new external_value(PARAM_TEXT, 'groq, openrouter, or rule_based'),
            'fallbackused' => new external_value(PARAM_BOOL, 'True if fallback provider or rules were used'),
            'model' => new external_value(PARAM_TEXT, 'Model or rule engine version'),
            'summary' => new external_value(PARAM_TEXT, 'Short study summary'),
            'recommendations' => new external_multiple_structure(new external_single_structure([
                'title' => new external_value(PARAM_TEXT, 'Recommendation headline'),
                'priority' => new external_value(PARAM_TEXT, 'High, Medium, or Low'),
                'category' => new external_value(PARAM_TEXT, 'Category label'),
                'reason' => new external_value(PARAM_TEXT, 'Data-backed reason'),
                'action' => new external_value(PARAM_TEXT, 'Concrete next study action'),
            ])),
        ]);
    }
}
