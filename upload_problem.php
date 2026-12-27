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
 * Uploads a Polygon ZIP or Direct Bundle problem package to bridge-moodle and syncs it.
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

if (!\mod_contester\local\access::can_edit_problems()) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

require_sesskey();

$returnurl = new moodle_url('/mod/contester/upload_problem_form.php', ['a' => (int)$contester->id]);

$slug = trim(optional_param('slug', '', PARAM_RAW_TRIMMED));
$format = optional_param('format', 'polygon_zip', PARAM_ALPHANUMEXT);
$specjson = trim(optional_param('spec', optional_param('spec_json', '', PARAM_RAW), PARAM_RAW));
$language = optional_param('language', 'russian', PARAM_ALPHA);
$forcedbid = optional_param('dbid', 0, PARAM_INT);
$addtocontest = optional_param('add_to_contest', 0, PARAM_INT) !== 0;

if (!in_array($language, ['russian', 'english'], true)) {
    $language = 'russian';
}

$slugcheck = \mod_contester\local\problem_ref::validate_slug($slug);
if (!$slugcheck['ok']) {
    $msg = $slugcheck['code'] === 'empty'
        ? get_string('missingslug', 'mod_contester')
        : \mod_contester\local\problem_ref::format_validation_error_text($slugcheck);
    redirect($returnurl, s($msg), null, \core\output\notification::NOTIFY_ERROR);
}
if ($forcedbid < 0) {
    redirect($returnurl, s(get_string('err_dbid_non_negative', 'mod_contester')), null, \core\output\notification::NOTIFY_ERROR);
}
if (!in_array($format, ['polygon_zip', 'direct_bundle'], true)) {
    redirect($returnurl, s(get_string('invalidformat', 'mod_contester')), null, \core\output\notification::NOTIFY_ERROR);
}
if ($format === 'direct_bundle' && $specjson === '') {
    redirect($returnurl, s(get_string('missingspec', 'mod_contester')), null, \core\output\notification::NOTIFY_ERROR);
}

$filekey = isset($_FILES['package']) ? 'package' : (isset($_FILES['definition']) ? 'definition' : '');
if ($filekey === '' || !is_array($_FILES[$filekey])) {
    redirect($returnurl, s(get_string('fileerror', 'mod_contester')), null, \core\output\notification::NOTIFY_ERROR);
}

$fileinfo = $_FILES[$filekey];
$errcode = (int)($fileinfo['error'] ?? UPLOAD_ERR_NO_FILE);
$tmpname = (string)($fileinfo['tmp_name'] ?? '');
$filename = basename((string)($fileinfo['name'] ?? 'problem.zip'));
if ($errcode !== UPLOAD_ERR_OK || !is_uploaded_file($tmpname)) {
    redirect($returnurl, s(get_string('fileerror', 'mod_contester')), null, \core\output\notification::NOTIFY_ERROR);
}

$uploadedref = '';
$warnings = [];
try {
    $client = \mod_contester\local\bridge_client::from_config();
    $summary = $client->upload_problem(
        $slug,
        $format,
        $tmpname,
        $filename,
        $format === 'direct_bundle' ? $specjson : null
    );

    $problemurl = (string)($summary['problemUrl'] ?? $summary['problem_url'] ?? $summary['url'] ?? '');
    $revision = (int)($summary['revision'] ?? $summary['problemRevision'] ?? $summary['problem_revision'] ?? 0);

    if ($problemurl === '') {
        redirect(
            $returnurl,
            get_string('uploadsuccessnosync', 'mod_contester'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    $uploadedref = $problemurl;
    $syncresp = $client->sync_problem($problemurl, $revision, $language, 'html');
    $saved = \mod_contester\local\problem_sync::apply_sync_to_problem(
        $syncresp,
        null,
        $forcedbid > 0 ? $forcedbid : null,
        $warnings
    );
} catch (\mod_contester\local\bridge_exception $e) {
    $msg = \mod_contester\local\problem_ref::format_bridge_error_html($e, true);
    $errreturn = new moodle_url('/mod/contester/upload_problem_form.php', ['a' => (int)$contester->id]);
    if ($uploadedref !== '') {
        $msg .= html_writer::tag(
            'div',
            get_string('upload_succeeded_sync_failed', 'mod_contester', html_writer::tag('code', s($uploadedref))),
            ['class' => 'mt-2']
        );
        $errreturn->param('problem_url', substr($uploadedref, 0, 255));
    }
    redirect($errreturn, $msg, null, \core\output\notification::NOTIFY_ERROR);
} catch (\Throwable $e) {
    $msg = s($e->getMessage());
    $errreturn = new moodle_url('/mod/contester/upload_problem_form.php', ['a' => (int)$contester->id]);
    if ($uploadedref !== '') {
        $msg .= html_writer::tag(
            'div',
            get_string('upload_succeeded_sync_failed', 'mod_contester', html_writer::tag('code', s($uploadedref))),
            ['class' => 'mt-2']
        );
        $errreturn->param('problem_url', substr($uploadedref, 0, 255));
    }
    redirect($errreturn, $msg, null, \core\output\notification::NOTIFY_ERROR);
}

$addedtocontest = false;
if ($addtocontest && \mod_contester\local\access::can_manage_problems($context)) {
    if (!$DB->record_exists('contester_problemmap', ['contesterid' => (int)$contester->id, 'problemid' => (int)$saved->id])) {
        $DB->insert_record('contester_problemmap', (object)[
            'contesterid' => (int)$contester->id,
            'problemid' => (int)$saved->id,
        ]);
        $addedtocontest = true;
    }
}

foreach (\mod_contester\local\problem_sync::format_warnings($warnings) as $wmsg) {
    \core\notification::warning(s($wmsg));
}

redirect(
    new moodle_url('/mod/contester/problem_preview.php', ['a' => (int)$contester->id, 'pid' => (int)$saved->id]),
    get_string($addedtocontest ? 'uploadsuccessadded' : 'uploadsuccess', 'mod_contester'),
    null,
    \core\output\notification::NOTIFY_SUCCESS
);
