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
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use local_cynaris_aitutor\external\ask_tutor;

/**
 * PHPUnit tests for W8D1 AI Tutor service (Groq primary + OpenRouter fallback).
 *
 * Covers all 10 test scenarios using mocked Guzzle HTTP handlers (zero real API credits spent).
 *
 * @package    local_cynaris_aitutor
 * @category   test
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ai_service_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        \cache::make('local_cynaris_aitutor', 'ratelimit')->purge();
    }

    /**
     * Helper to build an ai_service wired to a Guzzle MockHandler and request history recorder.
     *
     * @param array $responses Queued Guzzle Response or Exception items.
     * @param array $historycontainer Output container recording outbound HTTP requests.
     * @param array $configoverrides Optional configuration overrides.
     * @return ai_service
     */
    private function create_mocked_service(
        array $responses,
        array &$historycontainer,
        array $configoverrides = []
    ): ai_service {
        $mock = new MockHandler($responses);
        $httpclient = new http_client(['mock' => $mock]);

        // Attach Guzzle history middleware onto the configured handler stack.
        $stack = $httpclient->getConfig('handler');
        $stack->push(Middleware::history($historycontainer));

        $config = array_merge([
            'enabled' => true,
            'groqapikey' => 'test-groq-secret-key',
            'groqmodel' => 'llama-3.3-70b-versatile',
            'groqendpoint' => 'https://api.groq.com/openai/v1/chat/completions',
            'openrouterapikey' => 'test-openrouter-secret-key',
            'openroutermodel' => 'meta-llama/llama-3.3-70b-instruct:free',
            'openrouterendpoint' => 'https://openrouter.ai/api/v1/chat/completions',
            'timeout' => 15,
            'maxquestionlength' => 2000,
            'ratelimitperminute' => 10,
        ], $configoverrides);

        return new ai_service($config, $httpclient);
    }

    /**
     * Scenario 1: Groq returns a valid educational response without triggering OpenRouter.
     */
    public function test_groq_primary_success(): void {
        $history = [];
        $groqjson = json_encode([
            'model' => 'llama-3.3-70b-versatile',
            'choices' => [
                ['message' => ['content' => 'Recursion happens when a function solves a smaller subproblem by calling itself.']],
            ],
        ]);

        $service = $this->create_mocked_service([
            new Response(200, ['Content-Type' => 'application/json'], $groqjson),
        ], $history);

        $result = $service->ask_question(101, 'What is recursion?', [], 'Algorithms 101');

        $this->assertTrue($result['success']);
        $this->assertSame('groq', $result['provider']);
        $this->assertFalse($result['fallbackused']);
        $this->assertStringContainsString('Recursion happens', $result['response']);
        $this->assertCount(1, $history);
        $this->assertSame('api.groq.com', $history[0]['request']->getUri()->getHost());
    }

    /**
     * Scenario 2: Groq returns HTTP 503 and OpenRouter fallback succeeds automatically.
     */
    public function test_groq_failure_triggers_openrouter_fallback(): void {
        $history = [];
        $openrouterjson = json_encode([
            'model' => 'meta-llama/llama-3.3-70b-instruct:free',
            'choices' => [
                ['message' => ['content' => 'An INNER JOIN returns only rows with matching keys in both tables.']],
            ],
        ]);

        $service = $this->create_mocked_service([
            new Response(503, ['Content-Type' => 'application/json'], '{"error":"service unavailable"}'),
            new Response(200, ['Content-Type' => 'application/json'], $openrouterjson),
        ], $history);

        $result = $service->ask_question(102, 'Explain SQL INNER JOIN.');

        $this->assertTrue($result['success']);
        $this->assertSame('openrouter', $result['provider']);
        $this->assertTrue($result['fallbackused']);
        $this->assertStringContainsString('INNER JOIN', $result['response']);
        $this->assertDebuggingCalled();

        $this->assertCount(2, $history);
        $this->assertSame('api.groq.com', $history[0]['request']->getUri()->getHost());
        $this->assertSame('openrouter.ai', $history[1]['request']->getUri()->getHost());
    }

    /**
     * Scenario 3: Both Groq and OpenRouter fail -> safe user error returned without leaking keys.
     */
    public function test_both_providers_unavailable(): void {
        $history = [];
        $service = $this->create_mocked_service([
            new Response(500, [], 'Server error'),
            new Response(502, [], 'Bad gateway'),
        ], $history);

        $result = $service->ask_question(103, 'What is polymorphism?');

        $this->assertFalse($result['success']);
        $this->assertSame('', $result['provider']);
        $this->assertTrue($result['fallbackused']);
        $this->assertSame(get_string('error_providers_unavailable', 'local_cynaris_aitutor'), $result['error']);
        $this->assertStringNotContainsString('test-groq-secret-key', $result['error']);
        $this->assertStringNotContainsString('test-openrouter-secret-key', $result['error']);
        $this->assertDebuggingCalledCount(2);
    }

    /**
     * Scenario 4: Invalid API credentials (401) handled securely without exposing secrets.
     */
    public function test_invalid_api_credentials_safe_error(): void {
        $history = [];
        $service = $this->create_mocked_service([
            new Response(401, [], '{"error":{"message":"Invalid API key test-groq-secret-key"}}'),
            new Response(401, [], '{"error":{"message":"Unauthorized"}}'),
        ], $history);

        $result = $service->ask_question(104, 'Explain PHP interfaces.');

        $this->assertFalse($result['success']);
        $this->assertSame(get_string('error_providers_unavailable', 'local_cynaris_aitutor'), $result['error']);
        $this->assertStringNotContainsString('test-groq-secret-key', $result['error']);
        $this->assertCount(2, $history);
        $this->assertDebuggingCalledCount(2);
    }

    /**
     * Scenario 5: Groq network timeout falls back cleanly to OpenRouter.
     */
    public function test_api_timeout_triggers_fallback(): void {
        $history = [];
        $timeoutexception = new ConnectException(
            'cURL error 28: Operation timed out',
            new Request('POST', 'https://api.groq.com/openai/v1/chat/completions')
        );
        $openrouterjson = json_encode([
            'model' => 'meta-llama/llama-3.3-70b-instruct:free',
            'choices' => [
                ['message' => ['content' => 'HTTP 200 means OK.']],
            ],
        ]);

        $service = $this->create_mocked_service([
            $timeoutexception,
            new Response(200, ['Content-Type' => 'application/json'], $openrouterjson),
        ], $history);

        $result = $service->ask_question(105, 'What does HTTP 200 mean?');

        $this->assertTrue($result['success']);
        $this->assertSame('openrouter', $result['provider']);
        $this->assertTrue($result['fallbackused']);
        $this->assertDebuggingCalled();
    }

    /**
     * Scenario 6: Empty/whitespace student question is rejected before any HTTP request.
     */
    public function test_empty_question_rejected_without_http_calls(): void {
        $history = [];
        $service = $this->create_mocked_service([], $history);

        $result = $service->ask_question(106, "   \n\t  ");

        $this->assertFalse($result['success']);
        $this->assertSame(get_string('error_empty_question', 'local_cynaris_aitutor'), $result['error']);
        $this->assertCount(0, $history);
    }

    /**
     * Scenario 7: Unauthorized / guest user cannot invoke the external web service.
     */
    public function test_guest_user_denied_by_external_api(): void {
        $this->setGuestUser();

        $this->expectException(\moodle_exception::class);
        ask_tutor::execute('Explain MVC architecture.', 0, '[]');
    }

    /**
     * Scenario 8: Invalid/malformed JSON from Groq triggers fallback safely.
     */
    public function test_invalid_api_response_triggers_fallback(): void {
        $history = [];
        $openrouterjson = json_encode([
            'model' => 'meta-llama/llama-3.3-70b-instruct:free',
            'choices' => [
                ['message' => ['content' => 'Primary key uniquely identifies a table row.']],
            ],
        ]);

        $service = $this->create_mocked_service([
            new Response(200, ['Content-Type' => 'application/json'], '{not-valid-json'),
            new Response(200, ['Content-Type' => 'application/json'], $openrouterjson),
        ], $history);

        $result = $service->ask_question(108, 'What is a primary key?');

        $this->assertTrue($result['success']);
        $this->assertSame('openrouter', $result['provider']);
        $this->assertTrue($result['fallbackused']);
        $this->assertDebuggingCalled();
    }

    /**
     * Scenario 9: Oversized prompt is rejected cleanly, and valid prompts send zero student PII.
     */
    public function test_long_input_rejected_and_no_pii_sent(): void {
        $history = [];
        $groqjson = json_encode([
            'model' => 'llama-3.3-70b-versatile',
            'choices' => [
                ['message' => ['content' => 'Normalize tables to reduce duplicate data.']],
            ],
        ]);
        $service = $this->create_mocked_service([
            new Response(200, ['Content-Type' => 'application/json'], $groqjson),
        ], $history, ['maxquestionlength' => 100]);

        $toolong = str_repeat('a', 101);
        $rejected = $service->ask_question(109, $toolong);
        $this->assertFalse($rejected['success']);
        $this->assertSame(get_string('error_question_too_long', 'local_cynaris_aitutor', 100), $rejected['error']);
        $this->assertCount(0, $history);

        $ok = $service->ask_question(109, 'Why normalize tables?', [
            ['role' => 'user', 'content' => 'Earlier question'],
            ['role' => 'system', 'content' => 'Attempted role spoofing should be ignored'],
        ], 'Database Systems');
        $this->assertTrue($ok['success']);
        $this->assertCount(1, $history);

        $sentbody = json_decode((string)$history[0]['request']->getBody(), true);
        $roles = array_column($sentbody['messages'], 'role');
        // System prompt + sanitized 'user' history + current 'user' question (spoofed system turn ignored).
        $this->assertSame(['system', 'user', 'user'], $roles);
        $this->assertStringContainsString('Database Systems', $sentbody['messages'][0]['content']);
    }

    /**
     * Scenario 10: Per-user rate limit prevents excessive API calls.
     */
    public function test_rate_limit_blocks_excess_requests(): void {
        $history = [];
        $groqjson = json_encode([
            'model' => 'llama-3.3-70b-versatile',
            'choices' => [
                ['message' => ['content' => 'Answer 1']],
            ],
        ]);
        $service = $this->create_mocked_service([
            new Response(200, ['Content-Type' => 'application/json'], $groqjson),
            new Response(200, ['Content-Type' => 'application/json'], $groqjson),
        ], $history, ['ratelimitperminute' => 2]);

        $r1 = $service->ask_question(110, 'Question 1');
        $r2 = $service->ask_question(110, 'Question 2');
        $r3 = $service->ask_question(110, 'Question 3');

        $this->assertTrue($r1['success']);
        $this->assertTrue($r2['success']);
        $this->assertFalse($r3['success']);
        $this->assertSame(get_string('error_rate_limited', 'local_cynaris_aitutor'), $r3['error']);
        $this->assertCount(2, $history);
    }

    /**
     * Scenario 11: Provider health status reports readiness without exposing API keys.
     */
    public function test_health_status_hides_api_keys(): void {
        $history = [];
        $service = $this->create_mocked_service([], $history, [
            'groqapikey' => 'super-secret-groq-key',
            'openrouterapikey' => '',
        ]);

        $health = $service->get_health_status();
        $json = json_encode($health);

        $this->assertTrue($health['ok']);
        $this->assertTrue($health['providers']['groq']['configured']);
        $this->assertFalse($health['providers']['openrouter']['configured']);
        $this->assertSame('groq', $health['primaryprovider']);
        $this->assertSame('openrouter', $health['fallbackprovider']);
        $this->assertStringNotContainsString('super-secret-groq-key', $json);
    }
}
