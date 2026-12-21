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
 * Reusable AI Tutor backend service with Groq primary and OpenRouter fallback.
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cynaris_aitutor;

use core\http_client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;

defined('MOODLE_INTERNAL') || die();

/**
 * Orchestrates validated educational Q&A across Groq (primary) and OpenRouter (fallback).
 */
class ai_service {
    /** @var string Primary provider identifier. */
    public const PROVIDER_GROQ = 'groq';

    /** @var string Fallback provider identifier. */
    public const PROVIDER_OPENROUTER = 'openrouter';

    /** @var int Default max conversation turns retained for follow-up context. */
    private const MAX_HISTORY_MESSAGES = 6;

    /** @var http_client Moodle Guzzle-backed HTTP client. */
    private http_client $httpclient;

    /** @var array Normalized plugin configuration. */
    private array $config;

    /**
     * Construct service with explicit config and HTTP client (allows PHPUnit mocking).
     *
     * @param array|null $config Override configuration values (defaults to plugin config).
     * @param http_client|null $httpclient Optional injected HTTP client.
     */
    public function __construct(?array $config = null, ?http_client $httpclient = null) {
        $this->config = self::normalize_config($config ?? self::load_plugin_config());
        $this->httpclient = $httpclient ?? new http_client();
    }

    /**
     * Convenience factory reading current Moodle admin configuration.
     *
     * @param http_client|null $httpclient Optional injected HTTP client.
     * @return self
     */
    public static function from_config(?http_client $httpclient = null): self {
        return new self(null, $httpclient);
    }

    /**
     * Load plugin configuration stored via Moodle admin settings.
     *
     * @return array
     */
    public static function load_plugin_config(): array {
        $cfg = get_config('local_cynaris_aitutor');
        return [
            'enabled' => isset($cfg->enabled) ? (bool)$cfg->enabled : true,
            'groqapikey' => (string)($cfg->groqapikey ?? ''),
            'groqmodel' => (string)($cfg->groqmodel ?? 'llama-3.3-70b-versatile'),
            'groqendpoint' => (string)($cfg->groqendpoint ?? 'https://api.groq.com/openai/v1/chat/completions'),
            'openrouterapikey' => (string)($cfg->openrouterapikey ?? ''),
            'openroutermodel' => (string)($cfg->openroutermodel ?? 'meta-llama/llama-3.3-70b-instruct:free'),
            'openrouterendpoint' => (string)($cfg->openrouterendpoint ?? 'https://openrouter.ai/api/v1/chat/completions'),
            'timeout' => isset($cfg->timeout) ? (int)$cfg->timeout : 20,
            'maxquestionlength' => isset($cfg->maxquestionlength) ? (int)$cfg->maxquestionlength : 2000,
            'ratelimitperminute' => isset($cfg->ratelimitperminute) ? (int)$cfg->ratelimitperminute : 10,
        ];
    }

    /**
     * Check whether at least one provider has a configured API key.
     *
     * @return bool
     */
    public function has_any_provider_configured(): bool {
        return $this->config['groqapikey'] !== '' || $this->config['openrouterapikey'] !== '';
    }

    /**
     * Return safe provider health and availability metadata without exposing API keys.
     *
     * @return array
     */
    public function get_health_status(): array {
        $groqready = ($this->config['groqapikey'] !== '' && filter_var($this->config['groqendpoint'], FILTER_VALIDATE_URL) !== false);
        $openrouterready = (
            $this->config['openrouterapikey'] !== ''
            && filter_var($this->config['openrouterendpoint'], FILTER_VALIDATE_URL) !== false
        );

        return [
            'ok' => $this->config['enabled'] && ($groqready || $openrouterready),
            'enabled' => $this->config['enabled'],
            'primaryprovider' => self::PROVIDER_GROQ,
            'fallbackprovider' => self::PROVIDER_OPENROUTER,
            'providers' => [
                self::PROVIDER_GROQ => [
                    'configured' => $groqready,
                    'model' => $this->config['groqmodel'],
                ],
                self::PROVIDER_OPENROUTER => [
                    'configured' => $openrouterready,
                    'model' => $this->config['openroutermodel'],
                ],
            ],
            'timeoutseconds' => $this->config['timeout'],
            'maxquestionlength' => $this->config['maxquestionlength'],
            'ratelimitperminute' => $this->config['ratelimitperminute'],
        ];
    }

    /**
     * Ask a study question: validates input, checks rate limit, calls Groq then falls back to OpenRouter.
     *
     * @param int $userid Authenticated non-guest user ID (used only for local rate limiting).
     * @param string $question Student's study question.
     * @param array $history Optional recent chat turns [['role' => 'user'|'assistant', 'content' => '...']].
     * @param string $coursetitle Optional verified course title (never student PII).
     * @return array Normalized result ['success' => bool, 'provider' => string, 'fallbackused' => bool, ...].
     */
    public function ask_question(
        int $userid,
        string $question,
        array $history = [],
        string $coursetitle = ''
    ): array {
        if (!$this->config['enabled']) {
            return $this->build_error_response(get_string('error_disabled', 'local_cynaris_aitutor'));
        }

        $cleanquestion = trim($question);
        if ($cleanquestion === '') {
            return $this->build_error_response(get_string('error_empty_question', 'local_cynaris_aitutor'));
        }

        $maxlength = $this->config['maxquestionlength'];
        if (\core_text::strlen($cleanquestion) > $maxlength) {
            return $this->build_error_response(
                get_string('error_question_too_long', 'local_cynaris_aitutor', $maxlength)
            );
        }

        if (!$this->has_any_provider_configured()) {
            return $this->build_error_response(get_string('error_not_configured', 'local_cynaris_aitutor'));
        }

        if (!$this->consume_rate_limit($userid)) {
            return $this->build_error_response(get_string('error_rate_limited', 'local_cynaris_aitutor'));
        }

        $messages = $this->build_messages($cleanquestion, $history, $coursetitle);

        // 1. Always attempt Groq primary provider first.
        $groqresult = $this->call_groq($messages);
        if ($groqresult['success']) {
            return [
                'success' => true,
                'provider' => self::PROVIDER_GROQ,
                'fallbackused' => false,
                'model' => $groqresult['model'],
                'response' => $groqresult['response'],
                'error' => '',
            ];
        }

        // Log failure reason without secrets or student prompts.
        debugging(
            'local_cynaris_aitutor: primary provider groq failed (' . $groqresult['reason'] . '), attempting openrouter fallback.',
            DEBUG_DEVELOPER
        );

        // 2. Automatically attempt OpenRouter fallback once (no retry loops).
        $openrouterresult = $this->call_openrouter($messages);
        if ($openrouterresult['success']) {
            return [
                'success' => true,
                'provider' => self::PROVIDER_OPENROUTER,
                'fallbackused' => true,
                'model' => $openrouterresult['model'],
                'response' => $openrouterresult['response'],
                'error' => '',
            ];
        }

        debugging(
            'local_cynaris_aitutor: fallback provider openrouter failed (' . $openrouterresult['reason'] . ').',
            DEBUG_DEVELOPER
        );

        return $this->build_error_response(
            get_string('error_providers_unavailable', 'local_cynaris_aitutor'),
            true
        );
    }

    /**
     * Call the primary Groq Chat Completions provider.
     *
     * @param array $messages Chat message payload.
     * @return array Internal provider result.
     */
    public function call_groq(array $messages): array {
        return $this->call_chat_completion_provider(
            self::PROVIDER_GROQ,
            $this->config['groqendpoint'],
            $this->config['groqapikey'],
            $this->config['groqmodel'],
            $messages
        );
    }

    /**
     * Call the fallback OpenRouter Chat Completions provider.
     *
     * @param array $messages Chat message payload.
     * @return array Internal provider result.
     */
    public function call_openrouter(array $messages): array {
        global $CFG, $SITE;

        $extraheaders = [
            'HTTP-Referer' => $CFG->wwwroot ?? 'http://localhost:8000',
            'X-Title' => trim((string)($SITE->shortname ?? 'Moodle')) . ' AI Tutor',
        ];

        return $this->call_chat_completion_provider(
            self::PROVIDER_OPENROUTER,
            $this->config['openrouterendpoint'],
            $this->config['openrouterapikey'],
            $this->config['openroutermodel'],
            $messages,
            $extraheaders
        );
    }

    /**
     * Shared OpenAI-compatible HTTP POST caller and response normalizer.
     *
     * Never exposes API keys in return arrays or exception diagnostics.
     *
     * @param string $provider Provider key.
     * @param string $endpoint Target API endpoint URL.
     * @param string $apikey Bearer token.
     * @param string $model Model identifier.
     * @param array $messages System/history/user message list.
     * @param array $extraheaders Optional provider-specific headers.
     * @return array ['success' => bool, 'model' => string, 'response' => string, 'reason' => string]
     */
    protected function call_chat_completion_provider(
        string $provider,
        string $endpoint,
        string $apikey,
        string $model,
        array $messages,
        array $extraheaders = []
    ): array {
        if ($apikey === '') {
            return ['success' => false, 'model' => $model, 'response' => '', 'reason' => 'missing_api_key'];
        }
        if ($endpoint === '' || !filter_var($endpoint, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'model' => $model, 'response' => '', 'reason' => 'invalid_endpoint'];
        }
        if ($model === '') {
            return ['success' => false, 'model' => '', 'response' => '', 'reason' => 'missing_model'];
        }

        $headers = array_merge([
            'Authorization' => 'Bearer ' . $apikey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ], $extraheaders);

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.4,
            'max_tokens' => 800,
        ];

        try {
            $response = $this->httpclient->request('POST', $endpoint, [
                RequestOptions::HEADERS => $headers,
                RequestOptions::JSON => $payload,
                RequestOptions::TIMEOUT => $this->config['timeout'],
                RequestOptions::CONNECT_TIMEOUT => min(10, $this->config['timeout']),
                RequestOptions::HTTP_ERRORS => false,
            ]);
        } catch (GuzzleException $e) {
            return [
                'success' => false,
                'model' => $model,
                'response' => '',
                'reason' => 'transport_' . (new \ReflectionClass($e))->getShortName(),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'model' => $model,
                'response' => '',
                'reason' => 'unexpected_client_error',
            ];
        }

        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            return [
                'success' => false,
                'model' => $model,
                'response' => '',
                'reason' => "http_{$status}",
            ];
        }

        $rawbody = (string)$response->getBody();
        $decoded = json_decode($rawbody, true);
        if (!is_array($decoded)) {
            return ['success' => false, 'model' => $model, 'response' => '', 'reason' => 'invalid_json'];
        }

        $content = $decoded['choices'][0]['message']['content'] ?? '';
        if (!is_string($content) || trim($content) === '') {
            return ['success' => false, 'model' => $model, 'response' => '', 'reason' => 'empty_choice_content'];
        }

        return [
            'success' => true,
            'model' => is_string($decoded['model'] ?? null) && $decoded['model'] !== '' ? $decoded['model'] : $model,
            'response' => trim($content),
            'reason' => 'ok',
        ];
    }

    /**
     * Build anonymized educational prompt messages (zero student PII included).
     *
     * @param string $question Validated student question.
     * @param array $history Raw client conversation history.
     * @param string $coursetitle Optional sanitized course title.
     * @return array
     */
    protected function build_messages(string $question, array $history, string $coursetitle): array {
        $systeminstruction = 'You are an encouraging, accurate educational AI Tutor inside a Moodle LMS. '
            . 'Explain concepts clearly step by step in simple language, check understanding, and stay focused on learning.';

        if ($coursetitle !== '') {
            $systeminstruction .= ' Current course topic context: ' . $coursetitle . '.';
        }

        $messages = [
            ['role' => 'system', 'content' => $systeminstruction],
        ];

        $validhistory = [];
        foreach ($history as $turn) {
            if (!is_array($turn)) {
                continue;
            }
            $role = $turn['role'] ?? '';
            $content = isset($turn['content']) && is_string($turn['content']) ? trim($turn['content']) : '';
            if (!in_array($role, ['user', 'assistant'], true) || $content === '') {
                continue;
            }
            $validhistory[] = [
                'role' => $role,
                'content' => \core_text::substr($content, 0, $this->config['maxquestionlength']),
            ];
        }

        if (count($validhistory) > self::MAX_HISTORY_MESSAGES) {
            $validhistory = array_slice($validhistory, -self::MAX_HISTORY_MESSAGES);
        }

        foreach ($validhistory as $turn) {
            $messages[] = $turn;
        }

        $messages[] = ['role' => 'user', 'content' => $question];
        return $messages;
    }

    /**
     * Enforce per-user sliding-window request limit using Moodle MUC.
     *
     * @param int $userid User ID.
     * @return bool True if request is permitted, false if rate-limited.
     */
    protected function consume_rate_limit(int $userid): bool {
        $limit = $this->config['ratelimitperminute'];
        if ($limit <= 0 || $userid <= 0) {
            return true;
        }

        $cache = \cache::make('local_cynaris_aitutor', 'ratelimit');
        $key = 'user_' . $userid;
        $now = time();
        $windowstart = $now - 60;

        $timestamps = $cache->get($key);
        if (!is_array($timestamps)) {
            $timestamps = [];
        }

        $recent = array_values(array_filter($timestamps, static fn($ts) => is_int($ts) && $ts >= $windowstart));
        if (count($recent) >= $limit) {
            return false;
        }

        $recent[] = $now;
        $cache->set($key, $recent);
        return true;
    }

    /**
     * Normalize plugin configuration boundaries.
     *
     * @param array $raw Raw config values.
     * @return array
     */
    protected static function normalize_config(array $raw): array {
        $timeout = (int)($raw['timeout'] ?? 20);
        $maxlength = (int)($raw['maxquestionlength'] ?? 2000);
        $ratelimit = (int)($raw['ratelimitperminute'] ?? 10);

        return [
            'enabled' => (bool)($raw['enabled'] ?? true),
            'groqapikey' => trim((string)($raw['groqapikey'] ?? '')),
            'groqmodel' => trim((string)($raw['groqmodel'] ?? 'llama-3.3-70b-versatile')),
            'groqendpoint' => trim((string)($raw['groqendpoint'] ?? 'https://api.groq.com/openai/v1/chat/completions')),
            'openrouterapikey' => trim((string)($raw['openrouterapikey'] ?? '')),
            'openroutermodel' => trim((string)($raw['openroutermodel'] ?? 'meta-llama/llama-3.3-70b-instruct:free')),
            'openrouterendpoint' => trim((string)($raw['openrouterendpoint'] ?? 'https://openrouter.ai/api/v1/chat/completions')),
            'timeout' => max(5, min(60, $timeout)),
            'maxquestionlength' => max(100, min(8000, $maxlength)),
            'ratelimitperminute' => max(0, min(120, $ratelimit)),
        ];
    }

    /**
     * Build consistent normalized error array.
     *
     * @param string $message Safe user-facing error message.
     * @param bool $fallbackused Whether fallback was attempted.
     * @return array
     */
    protected function build_error_response(string $message, bool $fallbackused = false): array {
        return [
            'success' => false,
            'provider' => '',
            'fallbackused' => $fallbackused,
            'model' => '',
            'response' => '',
            'error' => $message,
        ];
    }
}
