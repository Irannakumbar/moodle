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
 * Student AI Learning Recommendations page driven by real Moodle grade and completion data.
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_cynaris_aitutor\ai_service;
use local_cynaris_aitutor\recommendation_service;

require_login();
if (isguestuser()) {
    throw new moodle_exception('error_guest_denied', 'local_cynaris_aitutor');
}

$systemcontext = context_system::instance();
require_capability('local/cynaris_aitutor:use', $systemcontext);

$PAGE->set_context($systemcontext);
$PAGE->set_url(new moodle_url('/local/cynaris_aitutor/recommendations.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('recheading', 'local_cynaris_aitutor'));
$PAGE->set_heading(get_string('recheading', 'local_cynaris_aitutor'));

$service = new recommendation_service();
$result = $service->get_recommendations((int)$USER->id);
$snapshot = $result['snapshot'];

$providerlabel = match ($result['provider']) {
    ai_service::PROVIDER_GROQ => get_string('provider_groq', 'local_cynaris_aitutor'),
    ai_service::PROVIDER_OPENROUTER => get_string('provider_openrouter', 'local_cynaris_aitutor'),
    default => get_string('provider_rules', 'local_cynaris_aitutor'),
};

$cards = [];
foreach ($result['recommendations'] as $item) {
    $priority = (string)($item['priority'] ?? 'Medium');
    $cards[] = [
        'title' => $item['title'],
        'priority' => $priority,
        'priorityclass' => strtolower($priority),
        'category' => $item['category'],
        'reason' => $item['reason'],
        'action' => $item['action'],
    ];
}

$templatecontext = [
    'providerlabel' => $providerlabel,
    'model' => $result['model'],
    'summary' => $result['summary'],
    'enrolledcount' => $snapshot['enrolledCount'],
    'gradedcount' => $snapshot['gradedCount'],
    'overallaverage' => $snapshot['overallAverage'] !== null ? $snapshot['overallAverage'] . '%' : 'N/A',
    'completionpercent' => $snapshot['completionPercent'] !== null ? $snapshot['completionPercent'] . '%' : 'N/A',
    'recommendations' => $cards,
    'hasrecommendations' => !empty($cards),
    'courses' => array_map(static fn($c) => [
        'course' => $c['course'],
        'averagegrade' => $c['averageGrade'] !== null ? $c['averageGrade'] . '%' : 'N/A',
        'gradedcount' => $c['gradedCount'],
        'completionstatus' => ucfirst(str_replace('_', ' ', $c['completionStatus'])),
    ], $snapshot['courses']),
    'hascourses' => !empty($snapshot['courses']),
    'tutorurl' => (new moodle_url('/local/cynaris_aitutor/index.php'))->out(false),
    'dashboardurl' => (new moodle_url('/my/'))->out(false),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_cynaris_aitutor/recommendations_page', $templatecontext);
echo $OUTPUT->footer();
