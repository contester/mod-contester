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
 * Bearer-authenticated webhook called by bridge-moodle when a submission finishes judging.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_MOODLE_COOKIES', true);
define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

/**
 * Sends a JSON response and terminates execution.
 *
 * @param int $status HTTP status code
 * @param array<string, mixed> $payload JSON payload
 */
function contester_grade_ping_respond(int $status, array $payload): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? ''));
if ($method !== 'POST') {
    header('Allow: POST');
    contester_grade_ping_respond(405, ['ok' => false, 'error' => 'method not allowed']);
}

$configuredtoken = trim((string)get_config('mod_contester', 'grade_ping_token'));
if ($configuredtoken === '') {
    contester_grade_ping_respond(503, ['ok' => false, 'error' => 'grade_ping_token is not configured']);
}

$authheader = '';
if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
    $authheader = (string)$_SERVER['HTTP_AUTHORIZATION'];
} else if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
    $authheader = (string)$_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
} else if (function_exists('getallheaders')) {
    $headers = getallheaders();
    if (is_array($headers)) {
        foreach ($headers as $k => $v) {
            if (strcasecmp((string)$k, 'Authorization') === 0) {
                $authheader = (string)$v;
                break;
            }
        }
    }
}

if (!preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $authheader, $matches)) {
    contester_grade_ping_respond(401, ['ok' => false, 'error' => 'missing bearer token']);
}

$providedtoken = $matches[1];
if (!hash_equals($configuredtoken, $providedtoken)) {
    contester_grade_ping_respond(403, ['ok' => false, 'error' => 'invalid bearer token']);
}

$rawbody = file_get_contents('php://input', false, null, 0, 65537);
if ($rawbody === false || $rawbody === '') {
    contester_grade_ping_respond(400, ['ok' => false, 'error' => 'empty request body']);
}
if (strlen($rawbody) > 65536) {
    contester_grade_ping_respond(413, ['ok' => false, 'error' => 'request body too large']);
}

try {
    $payload = json_decode($rawbody, true, 16, JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    contester_grade_ping_respond(400, ['ok' => false, 'error' => 'invalid json']);
}

if (!is_array($payload)) {
    contester_grade_ping_respond(400, ['ok' => false, 'error' => 'json payload must be an object']);
}

$frontendid = isset($payload['frontend_id']) ? (string)$payload['frontend_id'] : '';
$expectedfrontend = trim((string)get_config('mod_contester', 'frontend_id'));
if ($expectedfrontend !== '' && $frontendid !== '' && !hash_equals($expectedfrontend, $frontendid)) {
    contester_grade_ping_respond(403, ['ok' => false, 'error' => 'frontend_id mismatch']);
}

$submitid = isset($payload['submit_id']) ? (int)$payload['submit_id'] : 0;
if ($submitid <= 0) {
    contester_grade_ping_respond(400, ['ok' => false, 'error' => 'submit_id must be positive']);
}

$submit = $DB->get_record('contester_submits', ['id' => $submitid], 'id, contester, student');
if (!$submit) {
    contester_grade_ping_respond(404, ['ok' => false, 'error' => 'submit not found']);
}

$contester = $DB->get_record('contester', ['id' => (int)$submit->contester]);
if (!$contester) {
    contester_grade_ping_respond(404, ['ok' => false, 'error' => 'contester not found']);
}

contester_update_grades($contester, (int)$submit->student);

contester_grade_ping_respond(200, ['ok' => true]);
