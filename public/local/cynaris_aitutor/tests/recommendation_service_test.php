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

namespace local_cynaris_aitutor;

use core\http_client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use local_cynaris_aitutor\external\get_recommendations;

/**
 * PHPUnit tests for W8D3 AI Learning Recommendations from Grade + Completion Data.
 *
 * @package    local_cynaris_aitutor
 * @category   test
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class recommendation_service_test extends \advanced_testcase {
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest(true);
        require_once($CFG->libdir . '/gradelib.php');
        \cache::make('local_cynaris_aitutor', 'ratelimit')->purge();
    }

    private function create_mocked_ai(array $responses, array &$history, array $overrides = []): ai_service {
        $mock = new MockHandler($responses);
        $httpclient = new http_client(['mock' => $mock]);
        $httpclient->getConfig('handler')->push(Middleware::history($history));

        $config = array_merge([
            'enabled' => true,
            'groqapikey' => 'test-groq-key',
            'groqmodel' => 'llama-3.3-70b-versatile',
            'groqendpoint' => 'https://api.groq.com/openai/v1/chat/completions',
            'openrouterapikey' => 'test-or-key',
            'openroutermodel' => 'meta-llama/llama-3.3-70b-instruct:free',
            'openrouterendpoint' => 'https://openrouter.ai/api/v1/chat/completions',
            'timeout' => 15,
            'maxquestionlength' => 4000,
            'ratelimitperminute' => 10,
        ], $overrides);

        return new ai_service($config, $httpclient);
    }

    public function test_groq_recommendations_success_and_no_pii(): void {
        $history = [];
        $payload = json_encode([
            'model' => 'llama-3.3-70b-versatile',
            'choices' => [
                [
                    'message' => [
                        'content' => json_encode([
                            'summary' => 'Focus on SQL Joins this week to lift your overall average.',
                            'recommendations' => [
                                [
                                    'title' => 'Practice SQL Joins',
                                    'priority' => 'High',
                                    'category' => 'Grade Boost',
                                    'reason' => 'SQL Quiz score is 48%.',
                                    'action' => 'Review LEFT JOIN examples and retake practice questions.',
                                ],
                            ],
                        ]),
                    ],
                ],
            ],
        ]);

        $service = new recommendation_service($this->create_mocked_ai([
            new Response(200, ['Content-Type' => 'application/json'], $payload),
        ], $history));

        $snapshot = [
            'enrolledCount' => 1,
            'gradedCount' => 1,
            'overallAverage' => 48.0,
            'trackedCourses' => 1,
            'completedCourses' => 0,
            'completionPercent' => 0.0,
            'courses' => [
                [
                    'course' => 'Database Systems',
                    'averageGrade' => 48.0,
                    'gradedCount' => 1,
                    'completionStatus' => 'in_progress',
                    'weakAssessments' => [['name' => 'SQL Quiz', 'score' => 48.0]],
                ],
            ],
        ];

        $result = $service->get_recommendations(201, $snapshot);

        $this->assertTrue($result['success']);
        $this->assertSame('groq', $result['provider']);
        $this->assertFalse($result['fallbackused']);
        $this->assertCount(1, $result['recommendations']);
        $this->assertSame('High', $result['recommendations'][0]['priority']);

        $sentbody = (string)$history[0]['request']->getBody();
        $this->assertStringNotContainsString('@', $sentbody);
        $this->assertStringContainsString('Database Systems', $sentbody);
    }

    public function test_openrouter_fallback_recommendations(): void {
        $history = [];
        $payload = json_encode([
            'model' => 'meta-llama/llama-3.3-70b-instruct:free',
            'choices' => [
                [
                    'message' => [
                        'content' => json_encode([
                            'summary' => 'Complete remaining PHP modules.',
                            'recommendations' => [
                                [
                                    'title' => 'Finish Module 3',
                                    'priority' => 'Medium',
                                    'category' => 'Completion',
                                    'reason' => 'Course completion is still in progress.',
                                    'action' => 'Complete the pending assignment.',
                                ],
                            ],
                        ]),
                    ],
                ],
            ],
        ]);

        $service = new recommendation_service($this->create_mocked_ai([
            new Response(503, [], '{"error":"down"}'),
            new Response(200, ['Content-Type' => 'application/json'], $payload),
        ], $history));

        $snapshot = [
            'enrolledCount' => 1,
            'gradedCount' => 0,
            'overallAverage' => null,
            'trackedCourses' => 1,
            'completedCourses' => 0,
            'completionPercent' => 0.0,
            'courses' => [
                [
                    'course' => 'PHP Fundamentals',
                    'averageGrade' => null,
                    'gradedCount' => 0,
                    'completionStatus' => 'in_progress',
                    'weakAssessments' => [],
                ],
            ],
        ];

        $result = $service->get_recommendations(202, $snapshot);

        $this->assertTrue($result['success']);
        $this->assertSame('openrouter', $result['provider']);
        $this->assertTrue($result['fallbackused']);
        $this->assertDebuggingCalled();
    }

    public function test_malformed_ai_json_uses_rule_based_fallback(): void {
        $history = [];
        $service = new recommendation_service($this->create_mocked_ai([
            new Response(200, [], json_encode(['choices' => [['message' => ['content' => 'not json']]]])),
        ], $history));

        $snapshot = [
            'enrolledCount' => 1,
            'gradedCount' => 1,
            'overallAverage' => 42.0,
            'trackedCourses' => 1,
            'completedCourses' => 0,
            'completionPercent' => 0.0,
            'courses' => [
                [
                    'course' => 'Algorithms',
                    'averageGrade' => 42.0,
                    'gradedCount' => 1,
                    'completionStatus' => 'in_progress',
                    'weakAssessments' => [['name' => 'Recursion Quiz', 'score' => 42.0]],
                ],
            ],
        ];

        $result = $service->get_recommendations(203, $snapshot);

        $this->assertTrue($result['success']);
        $this->assertSame(recommendation_service::PROVIDER_RULES, $result['provider']);
        $this->assertTrue($result['fallbackused']);
        $this->assertSame('High', $result['recommendations'][0]['priority']);
        $this->assertStringContainsString('Recursion Quiz', $result['recommendations'][0]['title']);
    }

    public function test_real_moodle_grade_and_completion_snapshot(): void {
        set_config('enablecompletion', 1);
        $student = $this->getDataGenerator()->create_user(['firstname' => 'Private', 'lastname' => 'Student']);
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Moodle Dev 101', 'enablecompletion' => 1, 'visible' => 1]);
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $gradeitem = new \grade_item([
            'courseid' => $course->id,
            'itemtype' => 'manual',
            'itemname' => 'Unit Test Quiz',
            'gradetype' => GRADE_TYPE_VALUE,
            'grademax' => 100,
            'grademin' => 0,
        ], false);
        $gradeitem->insert();
        $gradeitem->update_final_grade($student->id, 45.0, 'test');

        $this->setUser($student);
        $snapshot = recommendation_service::build_learning_snapshot((int)$student->id);

        $this->assertSame(1, $snapshot['enrolledCount']);
        $this->assertSame(1, $snapshot['gradedCount']);
        $this->assertEquals(45.0, $snapshot['overallAverage']);
        $this->assertSame('in_progress', $snapshot['courses'][0]['completionStatus']);
        $this->assertSame('Unit Test Quiz', $snapshot['courses'][0]['weakAssessments'][0]['name']);
        $this->assertStringNotContainsString('Private', json_encode($snapshot));
    }

    public function test_guest_user_denied_recommendations(): void {
        $this->setGuestUser();
        $this->expectException(\moodle_exception::class);
        get_recommendations::execute();
    }
}
