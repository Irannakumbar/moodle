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
 * PHPUnit tests for W7D4 progress_helper grade retrieval and Chart.js datasets.
 *
 * @package    block_cynaris_stats
 * @category   test
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class progress_helper_test extends \advanced_testcase {
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest(true);
        require_once($CFG->libdir . '/gradelib.php');
    }

    /**
     * Test guest user cannot access student progress dashboard data.
     */
    public function test_guest_user_denied(): void {
        $this->setGuestUser();

        $data = progress_helper::get_student_progress_data();
        $this->assertFalse($data['authorized']);
        $this->assertEquals(get_string('loginrequired', 'block_cynaris_stats'), $data['message']);
    }

    /**
     * Test empty grade records render safe empty states without errors.
     */
    public function test_empty_grades_handled_gracefully(): void {
        $student = $this->getDataGenerator()->create_user(['firstname' => 'Iranna', 'lastname' => 'Student']);
        $course = $this->getDataGenerator()->create_course(['visible' => 1]);
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $this->setUser($student);
        $data = progress_helper::get_student_progress_data();

        $this->assertTrue($data['authorized']);
        $this->assertStringContainsString('Iranna', $data['studentname']);
        $this->assertEquals(1, $data['enrolledcourses']);
        $this->assertEquals(0, $data['gradedactivities']);
        $this->assertFalse($data['hasgrades']);
        $this->assertFalse($data['hascoursedata']);
        $this->assertFalse($data['hasdistdata']);
        $this->assertFalse($data['hastimedata']);
        $this->assertFalse($data['hasassigndata']);
        $this->assertFalse($data['hasassessments']);
        $this->assertEmpty($data['assessments']);
        $this->assertJson($data['chartjson']);
    }

    /**
     * Helper to insert a grade_item and grade_grades record for testing.
     */
    protected function create_grade_record(
        int $courseid,
        int $userid,
        string $itemname,
        string $itemmodule,
        float $finalgrade,
        float $grademax = 100.0,
        int $timemodified = 0,
        int $hidden = 0,
        int $excluded = 0
    ): void {
        global $DB;

        $now = time();
        $item = new \stdClass();
        $item->courseid = $courseid;
        $item->itemname = $itemname;
        $item->itemtype = 'mod';
        $item->itemmodule = $itemmodule;
        $item->iteminstance = 1;
        $item->itemnumber = 0;
        $item->gradetype = GRADE_TYPE_VALUE;
        $item->grademax = $grademax;
        $item->grademin = 0.0;
        $item->hidden = 0;
        $item->timecreated = $now;
        $item->timemodified = $now;
        $itemid = $DB->insert_record('grade_items', $item);

        $grade = new \stdClass();
        $grade->itemid = $itemid;
        $grade->userid = $userid;
        $grade->rawgrade = $finalgrade;
        $grade->rawgrademax = $grademax;
        $grade->rawgrademin = 0.0;
        $grade->finalgrade = $finalgrade;
        $grade->hidden = $hidden;
        $grade->excluded = $excluded;
        $grade->timecreated = $timemodified;
        $grade->timemodified = $timemodified;
        $DB->insert_record('grade_grades', $grade);
    }

    /**
     * Test student sees only their own visible grades and accurate charts/KPIs.
     */
    public function test_student_privacy_charts_and_missing_dates(): void {
        global $DB;

        set_config('enablecompletion', 1);
        $studenta = $this->getDataGenerator()->create_user(['firstname' => 'Alice', 'lastname' => 'Learner']);
        $studentb = $this->getDataGenerator()->create_user(['firstname' => 'Bob', 'lastname' => 'Other']);

        $course1 = $this->getDataGenerator()->create_course(['shortname' => 'CRS1', 'visible' => 1, 'enablecompletion' => 1]);
        $course2 = $this->getDataGenerator()->create_course(['shortname' => 'CRS2', 'visible' => 1, 'enablecompletion' => 1]);

        $this->getDataGenerator()->enrol_user($studenta->id, $course1->id, 'student');
        $this->getDataGenerator()->enrol_user($studenta->id, $course2->id, 'student');
        $this->getDataGenerator()->enrol_user($studentb->id, $course1->id, 'student');

        // Student A: 4 grades spanning all 4 distribution buckets, including 1 missing timestamp (0).
        $t1 = strtotime('2026-12-01 10:00:00');
        $t2 = strtotime('2026-12-05 10:00:00');
        $this->create_grade_record($course1->id, $studenta->id, 'Assign 1', 'assign', 90.0, 100.0, $t1); // Excellent.
        $this->create_grade_record($course1->id, $studenta->id, 'Quiz 1', 'quiz', 15.0, 20.0, $t2);      // 75% Good.
        $this->create_grade_record($course2->id, $studenta->id, 'Assign 2', 'assign', 60.0, 100.0, 0);   // Average, no timestamp.
        $this->create_grade_record($course2->id, $studenta->id, 'Assign 3', 'assign', 40.0, 100.0, $t2); // Needs Improvement.

        // Hidden & excluded grades for Student A should be ignored.
        $this->create_grade_record($course1->id, $studenta->id, 'Hidden Assign', 'assign', 10.0, 100.0, $t2, 1, 0);
        $this->create_grade_record($course1->id, $studenta->id, 'Excluded Assign', 'assign', 10.0, 100.0, $t2, 0, 1);

        // Student B grade must never appear in Student A's dashboard.
        $this->create_grade_record($course1->id, $studentb->id, 'Bob Secret', 'assign', 100.0, 100.0, $t2);

        // Completion for Course 1 only.
        $completion = new \stdClass();
        $completion->userid = $studenta->id;
        $completion->course = $course1->id;
        $completion->timeenrolled = $t1;
        $completion->timestarted = $t1;
        $completion->timecompleted = $t2;
        $completion->reaggregate = 0;
        $DB->insert_record('course_completions', $completion);

        $this->setUser($studenta);
        $data = progress_helper::get_student_progress_data();

        $this->assertTrue($data['authorized']);
        $this->assertEquals(2, $data['enrolledcourses']);
        $this->assertEquals(4, $data['gradedactivities']);
        // (90 + 75 + 60 + 40) / 4 = 66.25%.
        $this->assertEquals('66.25%', $data['averagegrade']);
        $this->assertEquals('90.00%', $data['highestgrade']);
        $this->assertEquals('40.00%', $data['lowestgrade']);
        $this->assertTrue($data['completionavailable']);
        $this->assertEquals('1 / 2 (50%)', $data['completionvalue']);

        $payload = json_decode($data['chartjson'], true);
        $this->assertIsArray($payload);

        // Performance by course: CRS1 avg (90+75)/2=82.5, CRS2 avg (60+40)/2=50.
        $this->assertEquals(['CRS1', 'CRS2'], $payload['coursePerformance']['labels']);
        $this->assertEquals([82.5, 50], $payload['coursePerformance']['values']);

        // Grade distribution: 1 Excellent, 1 Good, 1 Average, 1 Needs Improvement.
        $this->assertEquals([1, 1, 1, 1], $payload['gradeDistribution']['values']);

        // Progress over time: missing timestamp grade (Assign 2) skipped cleanly -> 3 dated points.
        $this->assertCount(3, $payload['progressOverTime']['values']);

        // Assignment performance: 3 assign activities only (Assign 1, Assign 2, Assign 3), excludes Quiz 1 & Bob Secret.
        $this->assertEquals(['Assign 1', 'Assign 2', 'Assign 3'], $payload['assignmentPerformance']['labels']);
        $this->assertEquals([90, 60, 40], $payload['assignmentPerformance']['values']);

        // Recent assessments list includes Quiz 1 alongside Assignments, excluding Bob Secret and hidden grades.
        $this->assertTrue($data['hasassessments']);
        $this->assertCount(4, $data['assessments']);
        $assessmentnames = array_column($data['assessments'], 'activity');
        $this->assertContains('Quiz 1', $assessmentnames);
        $this->assertNotContains('Bob Secret', $assessmentnames);
        $this->assertNotContains('Hidden Assign', $assessmentnames);
    }
}
