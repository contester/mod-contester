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
 * Syncs problem metadata, statement, samples, and assets from bridge-moodle.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = optional_param('id', 0, PARAM_INT);
$a = optional_param('a', 0, PARAM_INT);
$pid = optional_param('pid', 0, PARAM_INT); // Optional contester_problems.id.
$problemurl = trim(optional_param('problem_url', '', PARAM_RAW_TRIMMED));
$revision = max(0, optional_param('revision', 0, PARAM_INT));
$language = optional_param('language', 'russian', PARAM_ALPHA);
$format = optional_param('format', 'html', PARAM_ALPHA);
$forcedbid = optional_param('dbid', 0, PARAM_INT);
$addtocontest = optional_param('add_to_contest', 0, PARAM_INT) !== 0;

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);
unset($cm, $course);

if (!\mod_contester\local\access::can_edit_problems()) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

require_sesskey();

$allowedlanguages = ['russian', 'english'];
if (!in_array($language, $allowedlanguages, true)) {
    $language = 'russian';
}
$allowedformats = ['html', 'markdown', 'latex', 'text'];
if (!in_array($format, $allowedformats, true)) {
    $format = 'html';
}

$buildreturnurl = static function () use ($pid, $contester, $problemurl, $forcedbid, $revision, $language, $addtocontest): moodle_url {
    $params = [
        'a' => (int)$contester->id,
        'problem_url' => substr($problemurl, 0, 255),
        'revision' => $revision,
        'language' => $language,
    ];
    if ($pid > 0) {
        $params['pid'] = $pid;
        return new moodle_url('/mod/contester/problem_details.php', $params);
    }
    $params['dbid'] = max(0, $forcedbid);
    $params['add_to_contest'] = $addtocontest ? 1 : 0;
    return new moodle_url('/mod/contester/upload_problem_form.php', $params);
};

if ($problemurl === '' && $pid > 0) {
    $existing = $DB->get_record('contester_problems', ['id' => $pid], 'id, backend_ref', MUST_EXIST);
    $problemurl = trim((string)($existing->backend_ref ?? ''));
}

if ($forcedbid < 0) {
    redirect(
        $buildreturnurl(),
        s(get_string('err_dbid_non_negative', 'mod_contester')),
        null,
        \core\output\notification::NOTIFY_ERROR
    );
}

$urlcheck = \mod_contester\local\problem_ref::validate_url($problemurl);
if (!$urlcheck['ok']) {
    redirect(
        $buildreturnurl(),
        s(\mod_contester\local\problem_ref::format_validation_error_text($urlcheck)),
        null,
        \core\output\notification::NOTIFY_ERROR
    );
}

$warnings = [];
try {
    $resp = \mod_contester\local\bridge_client::from_config()->sync_problem($problemurl, $revision, $language, $format);
    $saved = \mod_contester\local\problem_sync::apply_sync_to_problem(
        $resp,
        $pid > 0 ? $pid : null,
        $forcedbid > 0 ? $forcedbid : null,
        $warnings
    );
} catch (\mod_contester\local\bridge_exception $e) {
    redirect(
        $buildreturnurl(),
        \mod_contester\local\problem_ref::format_bridge_error_html($e, false),
        null,
        \core\output\notification::NOTIFY_ERROR
    );
} catch (\Throwable $e) {
    redirect(
        $buildreturnurl(),
        s($e->getMessage()),
        null,
        \core\output\notification::NOTIFY_ERROR
    );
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
    get_string($addedtocontest ? 'syncsuccessadded' : 'syncsuccess', 'mod_contester'),
    null,
    \core\output\notification::NOTIFY_SUCCESS
);
