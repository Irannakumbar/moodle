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

namespace local_cynaris_quizbridge;

/**
 * PHPUnit tests for local_cynaris_quizbridge idempotent import and quiz creation.
 *
 * @package    local_cynaris_quizbridge
 * @category   test
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class quiz_service_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        $this->setAdminUser();
    }

    public function test_idempotent_import_and_quiz_creation(): void {
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Python Programming']);

        $questions = [
            [
                'externalId' => 'mongo_q_1',
                'question' => 'What is the purpose of the return statement in Python?',
                'correctAnswer' => 'A',
                'explanation' => 'It sends a result back to the caller.',
                'options' => [
                    ['id' => 'A', 'text' => 'To send a value back from a function'],
                    ['id' => 'B', 'text' => 'To stop the entire OS'],
                    ['id' => 'C', 'text' => 'To create a database'],
                    ['id' => 'D', 'text' => 'To import a library'],
                ],
            ],
            [
                'externalId' => 'mongo_q_2',
                'question' => 'Which keyword defines a function in Python?',
                'correctAnswer' => 'B',
                'explanation' => 'Functions are defined with def.',
                'options' => [
                    ['id' => 'A', 'text' => 'func'],
                    ['id' => 'B', 'text' => 'def'],
                    ['id' => 'C', 'text' => 'function'],
                    ['id' => 'D', 'text' => 'lambda_def'],
                ],
            ],
        ];

        $firstimport = quiz_service::import_mcqs($course->id, $questions, 'AI Functions');
        $this->assertSame(2, $firstimport['importedCount']);
        $this->assertSame(0, $firstimport['skippedCount']);

        // Re-importing the exact same external IDs must not duplicate questions.
        $secondimport = quiz_service::import_mcqs($course->id, $questions, 'AI Functions');
        $this->assertSame(0, $secondimport['importedCount']);
        $this->assertSame(2, $secondimport['skippedCount']);
        $this->assertSame(
            $firstimport['questions'][0]['questionId'],
            $secondimport['questions'][0]['questionId']
        );

        $qids = array_column($firstimport['questions'], 'questionId');
        $quiz = quiz_service::create_quiz_with_questions($course->id, [
            'title' => 'Python Functions Quiz',
            'description' => 'Generated via AI Quiz Bridge',
            'timelimit' => 600,
            'attempts' => 2,
            'grade' => 10,
            'shuffleanswers' => true,
        ], $qids);

        $this->assertGreaterThan(0, $quiz['quizId']);
        $this->assertSame(2, $quiz['questionCount']);
        $this->assertStringContainsString('/mod/quiz/view.php?id=' . $quiz['cmid'], $quiz['quizUrl']);

        $verified = quiz_service::get_quiz_details($quiz['quizId']);
        $this->assertSame($quiz['quizId'], $verified['quizId']);
        $this->assertSame(2, $verified['questionCount']);
    }
}
