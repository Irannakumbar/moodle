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

namespace block_cynaris_stats;

/**
 * PHPUnit tests for block_cynaris_stats.
 *
 * @package    block_cynaris_stats
 * @category   test
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class block_cynaris_stats_test extends \advanced_testcase {
    /**
     * Load block classes required for instantiating block_cynaris_stats directly.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest(true);
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/cynaris_stats/block_cynaris_stats.php');
    }

    /**
     * Test plugin class initialization, title, formats, and config flags.
     */
    public function test_block_initialization_and_metadata(): void {
        $block = new \block_cynaris_stats();
        $block->init();

        $this->assertEquals(get_string('pluginname', 'block_cynaris_stats'), $block->title);
        $this->assertFalse($block->has_config());
        $this->assertFalse($block->instance_allow_multiple());

        $formats = $block->applicable_formats();
        $this->assertTrue($formats['all']);
        $this->assertFalse($formats['mod']);
        $this->assertFalse($formats['tag']);
    }

    /**
     * Test all required language strings exist.
     */
    public function test_language_strings_exist(): void {
        $stringman = get_string_manager();
        $keys = [
            'pluginname',
            'plugindescription',
            'cynaris_stats:addinstance',
            'cynaris_stats:myaddinstance',
            'cynaris_stats:viewglobalstats',
            'statsheading',
            'totalcourses',
            'mycourses',
            'enrolledparticipants',
            'registeredusers',
            'totalusers',
            'completedcourses',
            'coursecompletion',
            'coursecompletions',
            'recentactivity',
            'nostatistics',
            'unavailable',
            'nopermission',
            'loginrequired',
            'privacy:metadata',
        ];

        foreach ($keys as $key) {
            $this->assertTrue(
                $stringman->string_exists($key, 'block_cynaris_stats'),
                "Missing language string '{$key}' in block_cynaris_stats"
            );
        }
    }

    /**
     * Test guest/unauthenticated access does not authorize statistics output.
     */
    public function test_guest_user_is_restricted(): void {
        $this->setGuestUser();

        $site = get_site();
        $data = stats_helper::get_dashboard_data(\context_system::instance(), $site);

        $this->assertFalse($data['authorized']);
        $this->assertEquals(get_string('loginrequired', 'block_cynaris_stats'), $data['message']);
    }

    /**
     * Test ordinary student does not receive global administrative statistics.
     */
    public function test_student_cannot_view_admin_statistics(): void {
        $student = $this->getDataGenerator()->create_user();
        $otheruser = $this->getDataGenerator()->create_user();
        $course1 = $this->getDataGenerator()->create_course(['visible' => 1]);
        $course2 = $this->getDataGenerator()->create_course(['visible' => 1]);
        $this->getDataGenerator()->enrol_user($student->id, $course1->id, 'student');
        $this->getDataGenerator()->enrol_user($otheruser->id, $course2->id, 'student');

        $this->setUser($student);
        $site = get_site();
        $data = stats_helper::get_dashboard_data(\context_system::instance(), $site);

        $this->assertTrue($data['authorized']);
        $this->assertEquals(get_string('scope_personal', 'block_cynaris_stats'), $data['scopelabel']);

        // Card 0: Student only sees their own 1 enrolled course, not the 2 global courses.
        $this->assertEquals('1', $data['cards'][0]['value']);
        $this->assertEquals(get_string('mycourses', 'block_cynaris_stats'), $data['cards'][0]['label']);

        // Card 1: Global enrolled participants is unavailable to ordinary student on Dashboard.
        $this->assertFalse($data['cards'][1]['available']);
        $this->assertEquals(get_string('unavailable', 'block_cynaris_stats'), $data['cards'][1]['value']);

        // Card 2: Total users is strictly unavailable to ordinary student.
        $this->assertFalse($data['cards'][2]['available']);
        $this->assertEquals(get_string('unavailable', 'block_cynaris_stats'), $data['cards'][2]['value']);
    }

    /**
     * Test administrator/manager can view site-wide statistics and capability checks hold.
     */
    public function test_admin_can_view_global_statistics(): void {
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course(['visible' => 1]);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $systemcontext = \context_system::instance();
        $this->assertTrue(has_capability('block/cynaris_stats:viewglobalstats', $systemcontext));

        $site = get_site();
        $data = stats_helper::get_dashboard_data($systemcontext, $site);

        $this->assertTrue($data['authorized']);
        $this->assertEquals(get_string('scope_global', 'block_cynaris_stats'), $data['scopelabel']);
        $this->assertTrue($data['cards'][0]['available']);
        $this->assertGreaterThanOrEqual(1, (int)$data['cards'][0]['value']);
        $this->assertTrue($data['cards'][1]['available']);
        $this->assertGreaterThanOrEqual(1, (int)$data['cards'][1]['value']);
        $this->assertTrue($data['cards'][2]['available']);
        $this->assertGreaterThanOrEqual(2, (int)$data['cards'][2]['value']);
    }

    /**
     * Test completion disabled state and completed course counting.
     */
    public function test_completion_handling_and_disabled_state(): void {
        global $DB;

        set_config('enablecompletion', 0);
        $this->setAdminUser();
        $site = get_site();

        $disableddata = stats_helper::get_dashboard_data(\context_system::instance(), $site);
        $this->assertFalse($disableddata['cards'][3]['available']);
        $this->assertEquals(get_string('unavailable', 'block_cynaris_stats'), $disableddata['cards'][3]['value']);

        // Enable completion and create a course completion record for a student.
        set_config('enablecompletion', 1);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $completion = new \stdClass();
        $completion->userid = $student->id;
        $completion->course = $course->id;
        $completion->timeenrolled = time() - 3600;
        $completion->timestarted = time() - 1800;
        $completion->timecompleted = time() - 60;
        $completion->reaggregate = 0;
        $DB->insert_record('course_completions', $completion);

        $this->setUser($student);
        $studentdata = stats_helper::get_dashboard_data(\context_system::instance(), $site);
        $this->assertTrue($studentdata['cards'][3]['available']);
        $this->assertEquals('1', $studentdata['cards'][3]['value']);
    }

    /**
     * Test block get_content() renders HTML cleanly and caches content per instance.
     */
    public function test_block_get_content_renders_and_caches(): void {
        global $PAGE;

        $this->setAdminUser();
        $site = get_site();
        $PAGE->set_course($site);
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/my/index.php');

        $block = new \block_cynaris_stats();
        $block->init();
        $block->page = $PAGE;
        $block->instance = (object)['id' => 999];
        $block->context = \context_system::instance();

        $content = $block->get_content();
        $this->assertNotEmpty($content->text);
        $this->assertStringContainsString('block-cynaris-stats', $content->text);
        $this->assertStringContainsString(get_string('totalcourses', 'block_cynaris_stats'), $content->text);

        // Second call returns cached object instance.
        $cached = $block->get_content();
        $this->assertSame($content, $cached);
    }

    /**
     * Test course-scoped permission enforcement for teachers vs students.
     */
    public function test_course_scope_teacher_vs_student_permissions(): void {
        global $DB;

        set_config('enablecompletion', 1);
        $course = $this->getDataGenerator()->create_course(['visible' => 1, 'enablecompletion' => 1]);
        $teacher = $this->getDataGenerator()->create_user();
        $student1 = $this->getDataGenerator()->create_user();
        $student2 = $this->getDataGenerator()->create_user();

        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->getDataGenerator()->enrol_user($student1->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($student2->id, $course->id, 'student');

        $completion = new \stdClass();
        $completion->userid = $student1->id;
        $completion->course = $course->id;
        $completion->timeenrolled = time() - 3600;
        $completion->timestarted = time() - 1800;
        $completion->timecompleted = time() - 60;
        $completion->reaggregate = 0;
        $DB->insert_record('course_completions', $completion);

        $coursecontext = \context_course::instance($course->id);

        // Teacher sees course participants (3) and course completions (1), but never global Total Users.
        $this->setUser($teacher);
        $teacherdata = stats_helper::get_dashboard_data($coursecontext, $course);
        $this->assertTrue($teacherdata['authorized']);
        $this->assertEquals('3', $teacherdata['cards'][1]['value']);
        $this->assertFalse($teacherdata['cards'][2]['available']);
        $this->assertEquals('1', $teacherdata['cards'][3]['value']);

        // Unenrolled user cannot access course-scoped stats.
        $outsider = $this->getDataGenerator()->create_user();
        $this->setUser($outsider);
        $outsiderdata = stats_helper::get_dashboard_data($coursecontext, $course);
        $this->assertFalse($outsiderdata['authorized']);
        $this->assertEquals(get_string('nopermission', 'block_cynaris_stats'), $outsiderdata['message']);
    }
}
