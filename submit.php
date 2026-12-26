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
 * Handles submission creation via bridge-moodle.
 *
 * bridge_client::create_submit inserts into mdl_contester_submits and
 * mdl_contester_testings itself, so this script must never pre-insert.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = optional_param('id', 0, PARAM_INT);
$a = optional_param('a', 0, PARAM_INT);

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);
unset($cm, $course);

require_capability('mod/contester:submit', $context);
require_sesskey();

$return = new moodle_url('/mod/contester/submit_form.php', ['a' => (int)$contester->id]);

$problemdbid = optional_param('problem', -1, PARAM_INT);
$pid = optional_param('pid', 0, PARAM_INT);

if ($problemdbid <= 0 && $pid > 0) {
    $mapped = \mod_contester\local\access::verify_problem_map((int)$contester->id, $pid);
    $problemdbid = (int)$mapped->dbid;
}

if ($problemdbid <= 0) {
    redirect($return, get_string('shudchuzprob', 'mod_contester'), null, \core\output\notification::NOTIFY_ERROR);
}

$mappedproblem = $DB->get_record_sql(
    'SELECT pm.id AS pm_id, p.id AS problemid, p.dbid
       FROM {contester_problemmap} pm
       JOIN {contester_problems} p ON p.id = pm.problemid
      WHERE pm.contesterid = ? AND p.dbid = ?',
    [(int)$contester->id, $problemdbid]
);
if (!$mappedproblem) {
    redirect($return, get_string('noproblem', 'mod_contester'), null, \core\output\notification::NOTIFY_ERROR);
}

$return = new moodle_url('/mod/contester/submit_form.php', [
    'a' => (int)$contester->id,
    'pid' => (int)$mappedproblem->pm_id,
]);

$langid = optional_param('lang', -1, PARAM_INT);
if ($langid <= 0) {
    redirect($return, get_string('shudchuzlang', 'mod_contester'), null, \core\output\notification::NOTIFY_ERROR);
}

$langrecord = $DB->get_record_select('contester_languages', 'id = ? AND display IS NOT NULL', [$langid]);
if (!$langrecord) {
    redirect($return, get_string('shudchuzlang', 'mod_contester'), null, \core\output\notification::NOTIFY_ERROR);
}

$iomethodmode = (int)$contester->iomethodmode;
if ($iomethodmode < 2) {
    $iomethod = $iomethodmode === 1 ? 1 : 0;
} else {
    $iomethod = optional_param('iomethod', 1, PARAM_INT) === 0 ? 0 : 1;
}

$source = '';
$maxbytes = 16 * 1024 * 1024;
$hasupload = isset($_FILES['sourcefile']) && is_array($_FILES['sourcefile']) && (int)($_FILES['sourcefile']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
$uploadkey = $hasupload ? 'sourcefile' : (isset($_FILES['file']) && is_array($_FILES['file']) && (int)($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? 'file' : '');

if ($uploadkey !== '') {
    $fileinfo = $_FILES[$uploadkey];
    $errcode = (int)($fileinfo['error'] ?? UPLOAD_ERR_NO_FILE);
    $tmpname = (string)($fileinfo['tmp_name'] ?? '');
    if ($errcode !== UPLOAD_ERR_OK || !is_uploaded_file($tmpname)) {
        redirect($return, get_string('fileerror', 'mod_contester'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $size = (int)filesize($tmpname);
    if ($size <= 0 || $size > $maxbytes) {
        redirect($return, get_string('fileerror', 'mod_contester'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $bytes = file_get_contents($tmpname);
    if ($bytes === false) {
        redirect($return, get_string('fileerror', 'mod_contester'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $source = $bytes;
} else {
    $source = optional_param('code', '', PARAM_RAW);
}

if (trim($source) === '') {
    redirect($return, get_string('shudchuzcode', 'mod_contester'), null, \core\output\notification::NOTIFY_ERROR);
}
if (strlen($source) > $maxbytes) {
    redirect($return, get_string('fileerror', 'mod_contester'), null, \core\output\notification::NOTIFY_ERROR);
}

if ((bool)get_config('mod_contester', 'legacy_sanitize_code')) {
    if ($iomethod === 0) {
        $source = str_replace('Console.Read', '//Console.Read', $source);
    }
    $pattern = '/system\s*\(\s*\\\\?"\s*pause\s*\\\\?"\s*\)\s*;/i';
    $source = preg_replace($pattern, '/* system("pause"); */', $source) ?? $source;
}

try {
    $resp = \mod_contester\local\bridge_client::from_config()->create_submit(
        (int)$USER->id,
        (int)$contester->id,
        (int)$mappedproblem->dbid,
        (int)$langrecord->id,
        $source,
        $iomethod
    );
} catch (\mod_contester\local\bridge_exception $e) {
    redirect(
        $return,
        $e->getMessage() . ' (HTTP ' . $e->get_http_status() . ')',
        null,
        \core\output\notification::NOTIFY_ERROR
    );
} catch (\Throwable $e) {
    redirect($return, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
}

$submitid = (int)($resp['submit_id'] ?? 0);
$event = \mod_contester\event\submission_created::create([
    'context' => $context,
    'objectid' => $submitid,
    'other' => [
        'problem_dbid' => (int)$mappedproblem->dbid,
        'lang_id' => (int)$langrecord->id,
        'testing_id' => (int)($resp['testing_id'] ?? 0),
    ],
]);
$event->add_record_snapshot('contester', $contester);
$event->trigger();

redirect(
    new moodle_url('/mod/contester/details.php', ['a' => (int)$contester->id, 'sid' => $submitid]),
    get_string('successsubmit', 'mod_contester'),
    null,
    \core\output\notification::NOTIFY_SUCCESS
);
