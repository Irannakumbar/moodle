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
 * Navigation hooks for local_cynaris_aitutor.
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Add AI Tutor navigation entry for authenticated non-guest users.
 *
 * @param global_navigation $navigation Moodle global navigation tree.
 */
function local_cynaris_aitutor_extend_navigation(global_navigation $navigation): void {
    if (!isloggedin() || isguestuser()) {
        return;
    }

    $context = context_system::instance();
    if (!has_capability('local/cynaris_aitutor:use', $context)) {
        return;
    }

    $node = $navigation->add(
        get_string('pluginname', 'local_cynaris_aitutor'),
        new moodle_url('/local/cynaris_aitutor/index.php'),
        navigation_node::TYPE_CUSTOM,
        null,
        'cynarisaitutor',
        new pix_icon('i/info', '')
    );
    $node->showinflatnavigation = true;
}
