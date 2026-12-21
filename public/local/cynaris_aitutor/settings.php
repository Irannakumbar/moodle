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
 * Admin settings for local_cynaris_aitutor.
 *
 * Stores API keys securely inside Moodle plugin configuration without exposing
 * credentials in version control or frontend code.
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_cynaris_aitutor', get_string('pluginname', 'local_cynaris_aitutor'));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configcheckbox(
            'local_cynaris_aitutor/enabled',
            get_string('setting_enabled', 'local_cynaris_aitutor'),
            get_string('setting_enabled_desc', 'local_cynaris_aitutor'),
            1
        ));

        // Primary provider: Groq.
        $settings->add(new admin_setting_heading(
            'local_cynaris_aitutor/groqheading',
            get_string('setting_groq_heading', 'local_cynaris_aitutor'),
            get_string('setting_groq_heading_desc', 'local_cynaris_aitutor')
        ));

        $settings->add(new admin_setting_configpasswordunmask(
            'local_cynaris_aitutor/groqapikey',
            get_string('setting_groq_apikey', 'local_cynaris_aitutor'),
            get_string('setting_groq_apikey_desc', 'local_cynaris_aitutor'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_cynaris_aitutor/groqmodel',
            get_string('setting_groq_model', 'local_cynaris_aitutor'),
            get_string('setting_groq_model_desc', 'local_cynaris_aitutor'),
            'llama-3.3-70b-versatile',
            PARAM_TEXT
        ));

        $settings->add(new admin_setting_configtext(
            'local_cynaris_aitutor/groqendpoint',
            get_string('setting_groq_endpoint', 'local_cynaris_aitutor'),
            get_string('setting_groq_endpoint_desc', 'local_cynaris_aitutor'),
            'https://api.groq.com/openai/v1/chat/completions',
            PARAM_URL
        ));

        // Fallback provider: OpenRouter.
        $settings->add(new admin_setting_heading(
            'local_cynaris_aitutor/openrouterheading',
            get_string('setting_openrouter_heading', 'local_cynaris_aitutor'),
            get_string('setting_openrouter_heading_desc', 'local_cynaris_aitutor')
        ));

        $settings->add(new admin_setting_configpasswordunmask(
            'local_cynaris_aitutor/openrouterapikey',
            get_string('setting_openrouter_apikey', 'local_cynaris_aitutor'),
            get_string('setting_openrouter_apikey_desc', 'local_cynaris_aitutor'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_cynaris_aitutor/openroutermodel',
            get_string('setting_openrouter_model', 'local_cynaris_aitutor'),
            get_string('setting_openrouter_model_desc', 'local_cynaris_aitutor'),
            'meta-llama/llama-3.3-70b-instruct:free',
            PARAM_TEXT
        ));

        $settings->add(new admin_setting_configtext(
            'local_cynaris_aitutor/openrouterendpoint',
            get_string('setting_openrouter_endpoint', 'local_cynaris_aitutor'),
            get_string('setting_openrouter_endpoint_desc', 'local_cynaris_aitutor'),
            'https://openrouter.ai/api/v1/chat/completions',
            PARAM_URL
        ));

        // Guardrails & timeout limits.
        $settings->add(new admin_setting_heading(
            'local_cynaris_aitutor/limitsheading',
            get_string('setting_limits_heading', 'local_cynaris_aitutor'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_cynaris_aitutor/timeout',
            get_string('setting_timeout', 'local_cynaris_aitutor'),
            get_string('setting_timeout_desc', 'local_cynaris_aitutor'),
            20,
            PARAM_INT
        ));

        $settings->add(new admin_setting_configtext(
            'local_cynaris_aitutor/maxquestionlength',
            get_string('setting_maxquestionlength', 'local_cynaris_aitutor'),
            get_string('setting_maxquestionlength_desc', 'local_cynaris_aitutor'),
            2000,
            PARAM_INT
        ));

        $settings->add(new admin_setting_configtext(
            'local_cynaris_aitutor/ratelimitperminute',
            get_string('setting_ratelimit', 'local_cynaris_aitutor'),
            get_string('setting_ratelimit_desc', 'local_cynaris_aitutor'),
            10,
            PARAM_INT
        ));
    }
}
