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
 * Student-facing Cynaris AI Tutor page.
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_cynaris_aitutor\ai_service;

$courseid = optional_param('courseid', 0, PARAM_INT);

if ($courseid > SITEID) {
    $course = get_course($courseid);
    require_login($course);
    $pagecontext = context_course::instance($course->id);
} else {
    require_login();
    $pagecontext = context_system::instance();
}

if (isguestuser()) {
    throw new moodle_exception('error_guest_denied', 'local_cynaris_aitutor');
}

$systemcontext = context_system::instance();
require_capability('local/cynaris_aitutor:use', $systemcontext);

$PAGE->set_context($pagecontext);
$PAGE->set_url(new moodle_url('/local/cynaris_aitutor/index.php', ['courseid' => $courseid]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('tutorheading', 'local_cynaris_aitutor'));
$PAGE->set_heading(get_string('tutorheading', 'local_cynaris_aitutor'));

// Build enrolled course options for safe topic selection.
$mycourses = enrol_get_my_courses(['id', 'fullname', 'shortname', 'visible']);
$courseoptions = [
    [
        'id' => 0,
        'label' => get_string('generalstudies', 'local_cynaris_aitutor'),
        'selected' => ($courseid <= SITEID),
    ],
];
$selectedcoursetitle = '';
foreach ($mycourses as $enrolledcourse) {
    $cctx = context_course::instance((int)$enrolledcourse->id);
    $label = format_string($enrolledcourse->fullname, true, ['context' => $cctx, 'escape' => false]);
    $isselected = ((int)$enrolledcourse->id === (int)$courseid);
    if ($isselected) {
        $selectedcoursetitle = $label;
    }
    $courseoptions[] = [
        'id' => (int)$enrolledcourse->id,
        'label' => $label,
        'selected' => $isselected,
    ];
}

// Optional progressive-enhancement POST handling with sesskey CSRF verification.
$submittedquestion = optional_param('question', '', PARAM_TEXT);
$initialmessages = [];
$initialerror = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $submittedquestion !== '') {
    require_sesskey();
    $service = ai_service::from_config();
    $result = $service->ask_question((int)$USER->id, $submittedquestion, [], $selectedcoursetitle);
    if (!empty($result['success'])) {
        $initialmessages[] = [
            'isstudent' => true,
            'rolelabel' => get_string('role_student', 'local_cynaris_aitutor'),
            'text' => trim($submittedquestion),
            'providerlabel' => '',
        ];
        $providerlabel = $result['provider'] === ai_service::PROVIDER_OPENROUTER
            ? get_string('provider_openrouter', 'local_cynaris_aitutor')
            : get_string('provider_groq', 'local_cynaris_aitutor');
        $initialmessages[] = [
            'isstudent' => false,
            'rolelabel' => get_string('role_tutor', 'local_cynaris_aitutor'),
            'text' => $result['response'],
            'providerlabel' => $providerlabel,
        ];
    } else {
        $initialerror = $result['error'];
    }
}

$service = ai_service::from_config();
$config = ai_service::load_plugin_config();

$containerid = html_writer::random_id('cynaris-aitutor');
$jsstrings = [
    'thinking' => get_string('thinking', 'local_cynaris_aitutor'),
    'emptyQuestion' => get_string('error_empty_question', 'local_cynaris_aitutor'),
    'tooLong' => get_string('error_question_too_long', 'local_cynaris_aitutor', (int)$config['maxquestionlength']),
    'networkError' => get_string('error_network', 'local_cynaris_aitutor'),
    'providerGroq' => get_string('provider_groq', 'local_cynaris_aitutor'),
    'providerOpenRouter' => get_string('provider_openrouter', 'local_cynaris_aitutor'),
    'roleStudent' => get_string('role_student', 'local_cynaris_aitutor'),
    'roleTutor' => get_string('role_tutor', 'local_cynaris_aitutor'),
    'emptyThread' => get_string('emptythread', 'local_cynaris_aitutor'),
];

$PAGE->requires->js_call_amd('local_cynaris_aitutor/tutor', 'init', [
    '#' . $containerid,
    (int)$config['maxquestionlength'],
    $jsstrings,
]);

$templatecontext = [
    'containerid' => $containerid,
    'sesskey' => sesskey(),
    'formaction' => (new moodle_url('/local/cynaris_aitutor/index.php', ['courseid' => $courseid]))->out(false),
    'backurl' => (new moodle_url('/my/'))->out(false),
    'courseoptions' => $courseoptions,
    'configured' => $service->has_any_provider_configured(),
    'maxlength' => (int)$config['maxquestionlength'],
    'hasinitialmessages' => !empty($initialmessages),
    'initialmessages' => $initialmessages,
    'hasinitialerror' => ($initialerror !== ''),
    'initialerror' => $initialerror,
    'starters' => [
        get_string('starter_prompt_1', 'local_cynaris_aitutor'),
        get_string('starter_prompt_2', 'local_cynaris_aitutor'),
        get_string('starter_prompt_3', 'local_cynaris_aitutor'),
    ],
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_cynaris_aitutor/tutor_page', $templatecontext);
echo $OUTPUT->footer();
