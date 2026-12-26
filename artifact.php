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
 * Authenticated streaming and download proxy for submission and testing artifacts.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = optional_param('id', 0, PARAM_INT);
$a = optional_param('a', 0, PARAM_INT);
$sid = required_param('sid', PARAM_INT);
$tid = optional_param('tid', 0, PARAM_INT);
$kind = required_param('kind', PARAM_ALPHANUMEXT);
$testno = optional_param('test', 0, PARAM_INT);
$download = optional_param('download', 0, PARAM_INT) !== 0;

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);
unset($cm, $course);

$submit = $DB->get_record('contester_submits', ['id' => $sid, 'contester' => $contester->id], '*', MUST_EXIST);

$canviewsubmit = \mod_contester\local\access::can_view_submit($contester, $submit, $context, (int)$USER->id);
$canteacher = \mod_contester\local\access::can_view_teacher_artifacts($context);
$showchecker = !empty($contester->show_checker_msg);

$allowed = false;
$needstesting = false;
$needstestno = false;

switch ($kind) {
    case 'source':
        $allowed = $canviewsubmit;
        $needstesting = false;
        break;
    case 'compile_stdout':
    case 'compile_stderr':
        $allowed = $canviewsubmit;
        $needstesting = true;
        $testno = 0;
        break;
    case 'archive':
    case 'compiled':
        $allowed = $canteacher;
        $needstesting = true;
        $testno = 0;
        break;
    case 'tester_out':
        $allowed = $canteacher || ($showchecker && $canviewsubmit);
        $needstesting = true;
        $needstestno = true;
        break;
    case 'input':
    case 'answer':
    case 'output':
    case 'stderr':
    case 'interactor_err':
    case 'tester_err':
        $allowed = $canteacher;
        $needstesting = true;
        $needstestno = true;
        break;
    default:
        throw new \moodle_exception('invalidartifact', 'mod_contester');
}

if (!$allowed) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

if ($needstestno && $testno <= 0) {
    throw new \moodle_exception('invalidartifact', 'mod_contester');
}

$testing = null;
if ($needstesting) {
    if ($tid > 0) {
        $testing = $DB->get_record('contester_testings', ['id' => $tid], '*', MUST_EXIST);
        if ((int)$testing->submitid !== (int)$submit->id) {
            throw new \moodle_exception('accessdenied', 'mod_contester');
        }
    } else {
        $testings = $DB->get_records('contester_testings', ['submitid' => $submit->id], 'id DESC', '*', 0, 1);
        $testing = $testings ? reset($testings) : null;
        if (!$testing) {
            throw new \moodle_exception('notesting', 'mod_contester');
        }
    }
}

/**
 * Sanitizes a header value to prevent header injection.
 *
 * @param string $value Raw header value
 * @return string
 */
function contester_clean_header_value(string $value): string {
    return preg_replace('/[\r\n\0]+/', '', $value) ?? '';
}

/**
 * Sanitizes a download filename for Content-Disposition.
 *
 * @param string $filename Raw filename
 * @param string $fallback Fallback filename
 * @return string
 */
function contester_clean_filename(string $filename, string $fallback): string {
    $clean = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($filename)) ?? '';
    return $clean !== '' ? $clean : $fallback;
}

\core\session\manager::write_close();

$client = \mod_contester\local\bridge_client::from_config();

if ($kind === 'archive') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $fallbackname = 'testing-' . (int)$testing->id . '.zip';
    $headerssent = false;
    try {
        $client->stream_testing_archive(
            (int)$testing->id,
            static function (string $name, string $value) use (&$headerssent, $fallbackname): void {
                if (!$headerssent) {
                    $headerssent = true;
                    header('X-Content-Type-Options: nosniff');
                    header("Content-Security-Policy: default-src 'none'");
                    header('Cache-Control: private, no-store');
                }
                $lower = strtolower(trim($name));
                $cleanval = contester_clean_header_value($value);
                if ($lower === 'content-type' || $lower === 'content-disposition' || $lower === 'x-bridge-artifact-source') {
                    header($name . ': ' . $cleanval);
                }
            },
            static function (string $chunk): void {
                echo $chunk;
                flush();
            }
        );
        if (!$headerssent) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $fallbackname . '"');
            header('X-Content-Type-Options: nosniff');
            header("Content-Security-Policy: default-src 'none'");
            header('Cache-Control: private, no-store');
        }
    } catch (\mod_contester\local\bridge_exception $e) {
        if (!headers_sent()) {
            $status = $e->get_http_status();
            http_response_code($status >= 400 && $status < 600 ? $status : 502);
            header('Content-Type: text/plain; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
            echo $e->getMessage();
        }
    }
    exit;
}

try {
    if ($kind === 'source') {
        $resp = $client->get_submit_source((int)$submit->id, $download);
        $fallbackname = 'submit-' . (int)$submit->id . ($download ? '-source.bin' : '-source.txt');
    } else {
        $resp = $client->get_testing_artifact((int)$testing->id, $kind, $testno, $download);
        $fallbackname = $testno > 0
            ? 'testing-' . (int)$testing->id . '-test-' . $testno . '-' . $kind . '.txt'
            : 'testing-' . (int)$testing->id . '-' . $kind . ($kind === 'compiled' ? '.bin' : '.txt');
    }
} catch (\mod_contester\local\bridge_exception $e) {
    $status = $e->get_http_status();
    http_response_code($status >= 400 && $status < 600 ? $status : 502);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    echo $e->getMessage();
    exit;
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

$forcedownload = $download || $kind === 'compiled';
$body = (string)($resp['body'] ?? '');
$contenttype = $forcedownload
    ? 'application/octet-stream'
    : contester_clean_header_value((string)($resp['content_type'] ?? 'text/plain; charset=utf-8'));
if ($contenttype === '') {
    $contenttype = $forcedownload ? 'application/octet-stream' : 'text/plain; charset=utf-8';
}
$filename = contester_clean_filename((string)($resp['filename'] ?? ''), $fallbackname);
$disposition = $forcedownload ? 'attachment' : 'inline';

header('Content-Type: ' . $contenttype);
header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
header('Content-Length: ' . strlen($body));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'");
header('Cache-Control: private, no-store');
if (!empty($resp['source'])) {
    header('X-Bridge-Artifact-Source: ' . contester_clean_header_value((string)$resp['source']));
}

echo $body;
exit;
