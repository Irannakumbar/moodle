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
 * Cynaris Learning Stats block main class.
 *
 * @package    block_cynaris_stats
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_cynaris_stats\stats_helper;

/**
 * Block plugin displaying permission-scoped Moodle learning statistics.
 */
class block_cynaris_stats extends block_base {
    /**
     * Initialize the block title.
     */
    public function init(): void {
        $this->title = get_string('pluginname', 'block_cynaris_stats');
    }

    /**
     * Allow the block on Dashboard, Site Home, and course pages.
     *
     * @return array
     */
    public function applicable_formats(): array {
        return [
            'all' => true,
            'mod' => false,
            'tag' => false,
        ];
    }

    /**
     * No global site configuration form is required for this block.
     *
     * @return bool
     */
    public function has_config(): bool {
        return false;
    }

    /**
     * Prevent adding duplicate instances of this statistics block in the same context.
     *
     * @return bool
     */
    public function instance_allow_multiple(): bool {
        return false;
    }

    /**
     * Build and cache the block content for the current user and context.
     *
     * @return \stdClass
     */
    public function get_content(): \stdClass {
        global $CFG, $OUTPUT;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new \stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        if (empty($this->instance)) {
            return $this->content;
        }

        $data = stats_helper::get_dashboard_data($this->page->context, $this->page->course);
        $this->content->text = $OUTPUT->render_from_template('block_cynaris_stats/stats_dashboard', $data);

        if (!empty($data['authorized'])) {
            $dashboardurl = new \moodle_url('/blocks/cynaris_stats/dashboard.php', [
                'courseid' => (int)$this->page->course->id,
            ]);
            $footerlinks = \html_writer::link(
                $dashboardurl,
                get_string('viewprogressdashboard', 'block_cynaris_stats'),
                ['class' => 'btn cynaris-btn-plum btn-sm w-100 mt-2']
            );

            $tutorpath = $CFG->dirroot . '/local/cynaris_aitutor/index.php';
            if (file_exists($tutorpath) && has_capability('local/cynaris_aitutor:use', \context_system::instance())) {
                $tutorurl = new \moodle_url('/local/cynaris_aitutor/index.php', [
                    'courseid' => (int)$this->page->course->id,
                ]);
                $footerlinks .= \html_writer::link(
                    $tutorurl,
                    get_string('openaitutor', 'block_cynaris_stats'),
                    ['class' => 'btn btn-outline-secondary btn-sm w-100 mt-2']
                );
            }

            $recpath = $CFG->dirroot . '/local/cynaris_aitutor/recommendations.php';
            if (file_exists($recpath) && has_capability('local/cynaris_aitutor:use', \context_system::instance())) {
                $recurl = new \moodle_url('/local/cynaris_aitutor/recommendations.php');
                $footerlinks .= \html_writer::link(
                    $recurl,
                    get_string('airecommendations', 'block_cynaris_stats'),
                    ['class' => 'btn btn-outline-secondary btn-sm w-100 mt-2']
                );
            }

            $this->content->footer = $footerlinks;
        }

        return $this->content;
    }
}
