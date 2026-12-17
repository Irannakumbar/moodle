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
 * Full-page Student Academic Progress Dashboard for block_cynaris_stats.
 *
 * @package    block_cynaris_stats
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use block_cynaris_stats\progress_helper;

$courseid = optional_param('courseid', 0, PARAM_INT);

if ($courseid > SITEID) {
    $course = get_course($courseid);
    require_login($course);
    $context = context_course::instance($course->id);
} else {
    require_login();
    $context = context_system::instance();
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/blocks/cynaris_stats/dashboard.php', ['courseid' => $courseid]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('progressdashboard', 'block_cynaris_stats'));
$PAGE->set_heading(get_string('progressdashboard', 'block_cynaris_stats'));

$data = progress_helper::get_student_progress_data($courseid);

if (!empty($data['authorized'])) {
    $PAGE->requires->js_call_amd('block_cynaris_stats/dashboard', 'init', ['#' . $data['containerid']]);
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('block_cynaris_stats/progress_dashboard', $data);
echo $OUTPUT->footer();
