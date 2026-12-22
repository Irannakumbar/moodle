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
 * English language strings for local_cynaris_aitutor.
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Cynaris AI Tutor';
$string['cynaris_aitutor:use'] = 'Use the Cynaris AI Tutor';
$string['cynaris_aitutor:configure'] = 'Configure Cynaris AI Tutor API settings';

// Settings.
$string['setting_enabled'] = 'Enable AI Tutor';
$string['setting_enabled_desc'] = 'Allow authorized users to ask study questions via the Cynaris AI Tutor.';
$string['setting_groq_heading'] = 'Primary Provider — Groq API';
$string['setting_groq_heading_desc'] = 'Groq is always attempted first. Credentials are stored securely in Moodle config and never exposed to browsers.';
$string['setting_groq_apikey'] = 'Groq API Key';
$string['setting_groq_apikey_desc'] = 'API key from your Groq developer account. Leave blank only to test fallback behavior.';
$string['setting_groq_model'] = 'Groq Model';
$string['setting_groq_model_desc'] = 'Model ID passed to Groq (for example, llama-3.3-70b-versatile).';
$string['setting_groq_endpoint'] = 'Groq Endpoint URL';
$string['setting_groq_endpoint_desc'] = 'OpenAI-compatible chat completions endpoint URL for Groq.';

$string['setting_openrouter_heading'] = 'Automatic Fallback Provider — OpenRouter API';
$string['setting_openrouter_heading_desc'] = 'OpenRouter is called automatically only when Groq fails or returns an invalid response.';
$string['setting_openrouter_apikey'] = 'OpenRouter API Key';
$string['setting_openrouter_apikey_desc'] = 'API key from your OpenRouter account used as the automatic fallback.';
$string['setting_openrouter_model'] = 'OpenRouter Model';
$string['setting_openrouter_model_desc'] = 'Model ID passed to OpenRouter (for example, meta-llama/llama-3.3-70b-instruct:free).';
$string['setting_openrouter_endpoint'] = 'OpenRouter Endpoint URL';
$string['setting_openrouter_endpoint_desc'] = 'OpenAI-compatible chat completions endpoint URL for OpenRouter.';

$string['setting_limits_heading'] = 'Request Guardrails & Timeouts';
$string['setting_timeout'] = 'Request Timeout (seconds)';
$string['setting_timeout_desc'] = 'Maximum seconds to wait for each provider HTTP request (5 to 60 seconds).';
$string['setting_maxquestionlength'] = 'Maximum Question Length';
$string['setting_maxquestionlength_desc'] = 'Maximum allowed characters in a single student question.';
$string['setting_ratelimit'] = 'Requests Per User Per Minute';
$string['setting_ratelimit_desc'] = 'Rate limit per authenticated user per minute to prevent abuse (0 disables rate limiting).';

// Tutor UI.
$string['tutorheading'] = 'Cynaris AI Study Tutor';
$string['tutorsubtitle'] = 'Ask course concepts, step-by-step explanations, and follow-up questions. Powered by Groq with automatic OpenRouter fallback.';
$string['coursecontextlabel'] = 'Course context';
$string['generalstudies'] = 'General Learning (All Courses)';
$string['questionlabel'] = 'Your study question';
$string['questionplaceholder'] = 'Ask about a topic, concept, or quiz preparation question...';
$string['askbutton'] = 'Ask AI Tutor';
$string['retrybutton'] = 'Retry';
$string['clearbutton'] = 'New Topic';
$string['backtodashboard'] = 'Back to Dashboard';
$string['thinking'] = 'Thinking and checking tutor response...';
$string['emptythread'] = 'Ask a question below to start your study session. You can ask follow-up questions in the same thread.';
$string['starter_prompt_1'] = 'Explain recursion with a simple example.';
$string['starter_prompt_2'] = 'Summarize how SQL JOIN works.';
$string['starter_prompt_3'] = 'Quiz me with 3 short practice questions on PHP OOP.';
$string['provider_groq'] = 'Answered by Groq';
$string['provider_openrouter'] = 'Answered by OpenRouter (Automatic Fallback)';
$string['role_student'] = 'You';
$string['role_tutor'] = 'AI Tutor';
$string['openaitutor'] = 'Open AI Tutor';
$string['notconfigurednotice'] = 'AI Tutor providers are not configured yet. Ask a site administrator to add Groq and/or OpenRouter API keys under Site administration -> Plugins -> Local plugins -> Cynaris AI Tutor.';

// Errors & validation.
$string['error_disabled'] = 'The AI Tutor is currently disabled by the site administrator.';
$string['error_empty_question'] = 'Please enter a study question before submitting.';
$string['error_question_too_long'] = 'Your question is too long (maximum {$a} characters allowed).';
$string['error_rate_limited'] = 'You are sending questions too quickly. Please wait a minute and try again.';
$string['error_not_configured'] = 'AI Tutor providers are not configured yet. Please contact your administrator.';
$string['error_providers_unavailable'] = 'The AI Tutor is temporarily unavailable because both Groq and OpenRouter could not respond. Please try again shortly.';
$string['error_invalid_course'] = 'You do not have access to the selected course context.';
$string['error_guest_denied'] = 'Please sign in with a student or staff account to use the AI Tutor.';
$string['error_network'] = 'A temporary connection error occurred while contacting the AI Tutor service.';

// Privacy.
$string['privacy:metadata:external_groq'] = 'Student questions (without personal profile details) are sent transiently to Groq when Groq is active.';
$string['privacy:metadata:external_openrouter'] = 'Student questions (without personal profile details) are sent transiently to OpenRouter only when Groq fails.';
$string['privacy:metadata:question'] = 'The educational study question submitted by the user.';
$string['privacy:metadata:coursecontext'] = 'The optional course title selected to tailor the educational explanation.';

// W8D3 Recommendations.
$string['recheading'] = 'AI Learning Recommendations';
$string['recsubtitle'] = 'Personalized next steps generated from your real Moodle grades and course completion progress.';
$string['provider_rules'] = 'Rule-Based Analysis (AI Unconfigured/Offline)';
$string['rec_kpi_courses'] = 'Enrolled Courses';
$string['rec_kpi_graded'] = 'Graded Items';
$string['rec_kpi_average'] = 'Average Grade';
$string['rec_kpi_completion'] = 'Completion';
$string['rec_action_plan'] = 'Recommended Study Plan';
$string['rec_course_snapshot'] = 'Course Progress Snapshot';
$string['rec_summary_nocourses'] = 'You are not enrolled in any visible courses yet. Enrol in a course to unlock personalized recommendations.';
$string['rec_summary_data'] = 'Based on {$a->courses} course(s), average grade {$a->avg}, and {$a->completed}/{$a->tracked} tracked courses completed.';
$string['rec_enroll_title'] = 'Join your first course';
$string['rec_enroll_reason'] = 'No active course enrolments were found for your account.';
$string['rec_enroll_action'] = 'Open Site Home and enrol in an assigned training course to begin tracking progress.';
$string['rec_review_title'] = 'Review weak topic: {$a}';
$string['rec_review_reason'] = 'Your recent score in {$a->course} was {$a->score}%, which is below the 65% mastery target.';
$string['rec_review_action'] = 'Ask the Cynaris AI Tutor for a step-by-step explanation of {$a} and re-practice similar questions.';
$string['rec_finish_title'] = 'Complete {$a}';
$string['rec_finish_reason'] = 'Course completion tracking is enabled for {$a}, and your completion is still in progress.';
$string['rec_finish_action'] = 'Finish the remaining activities and verify your completion checklist.';
$string['rec_challenge_title'] = 'Advance beyond {$a}';
$string['rec_challenge_reason'] = 'Strong mastery detected with an average grade of {$a}%.';
$string['rec_challenge_action'] = 'Use the AI Tutor to attempt harder interview-style practice questions.';
$string['rec_steady_title'] = 'Keep your study momentum';
$string['rec_steady_reason'] = 'No urgent grade gaps were detected across your enrolled courses.';
$string['rec_steady_action'] = 'Continue regular review sessions and complete upcoming quizzes on schedule.';
