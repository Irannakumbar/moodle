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
 * External service definitions for local_cynaris_aitutor.
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_cynaris_aitutor_ask_tutor' => [
        'classname' => 'local_cynaris_aitutor\external\ask_tutor',
        'methodname' => 'execute',
        'description' => 'Submit a learning question to the AI Tutor using Groq primary and OpenRouter fallback.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
        'capabilities' => 'local/cynaris_aitutor:use',
    ],
    'local_cynaris_aitutor_get_recommendations' => [
        'classname' => 'local_cynaris_aitutor\external\get_recommendations',
        'methodname' => 'execute',
        'description' => 'Generate personalized AI learning recommendations from grade and completion data.',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => true,
        'capabilities' => 'local/cynaris_aitutor:use',
    ],
];
