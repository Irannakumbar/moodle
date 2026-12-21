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
 * Safe provider health endpoint for local_cynaris_aitutor.
 *
 * Returns non-sensitive provider configuration status (never exposes API keys).
 *
 * @package    local_cynaris_aitutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_cynaris_aitutor\ai_service;

require_login();
if (isguestuser()) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => get_string('error_guest_denied', 'local_cynaris_aitutor')]);
    exit;
}

require_capability('local/cynaris_aitutor:use', context_system::instance());

$service = ai_service::from_config();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($service->get_health_status(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
