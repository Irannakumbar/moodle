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
 * Web service function definitions for local_cynaris_quizbridge.
 *
 * @package    local_cynaris_quizbridge
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_cynaris_quizbridge_get_courses' => [
        'classname' => 'local_cynaris_quizbridge\external\get_courses',
        'methodname' => 'execute',
        'description' => 'List visible Moodle courses accessible to the authenticated instructor.',
        'type' => 'read',
        'capabilities' => 'local/cynaris_quizbridge:manage',
    ],
    'local_cynaris_quizbridge_import_questions' => [
        'classname' => 'local_cynaris_quizbridge\external\import_questions',
        'methodname' => 'execute',
        'description' => 'Idempotently import single-correct MCQs into a course question category.',
        'type' => 'write',
        'capabilities' => 'local/cynaris_quizbridge:manage, moodle/question:add',
    ],
    'local_cynaris_quizbridge_create_quiz' => [
        'classname' => 'local_cynaris_quizbridge\external\create_quiz',
        'methodname' => 'execute',
        'description' => 'Create a Moodle quiz activity and attach imported questions.',
        'type' => 'write',
        'capabilities' => 'local/cynaris_quizbridge:manage, mod/quiz:addinstance',
    ],
    'local_cynaris_quizbridge_get_quiz' => [
        'classname' => 'local_cynaris_quizbridge\external\get_quiz',
        'methodname' => 'execute',
        'description' => 'Verify and return metadata for an existing Moodle quiz.',
        'type' => 'read',
        'capabilities' => 'local/cynaris_quizbridge:manage',
    ],
];

$services = [
    'Cynaris AI Quiz Bridge' => [
        'functions' => [
            'local_cynaris_quizbridge_get_courses',
            'local_cynaris_quizbridge_import_questions',
            'local_cynaris_quizbridge_create_quiz',
            'local_cynaris_quizbridge_get_quiz',
        ],
        'restrictedusers' => 0,
        'enabled' => 1,
        'shortname' => 'cynaris_quizbridge',
    ],
];
