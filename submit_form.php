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
 * Displays and handles the solution submission form using bridge-moodle capabilities.
 *
 * bridge_client::create_submit inserts into mdl_contester_submits and
 * mdl_contester_testings itself, so this page must never pre-insert.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/locallib.php');

$id = optional_param('id', 0, PARAM_INT);
$a = optional_param('a', 0, PARAM_INT);
$pid = optional_param('pid', 0, PARAM_INT); // Optional contester_problemmap.id.

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);
require_capability('mod/contester:submit', $context);

$mappedproblems = $DB->get_records_sql(
    'SELECT pm.id AS mapid, p.id AS problemid, p.dbid, p.name
       FROM {contester_problemmap} pm
       JOIN {contester_problems} p ON p.id = pm.problemid
      WHERE pm.contesterid = ?
      ORDER BY pm.sortorder ASC, pm.id ASC',
    [(int)$contester->id]
);

$problemoptions = [];
$selecteddbid = 0;
foreach ($mappedproblems as $mp) {
    $problemoptions[(int)$mp->dbid] = $mp->name;
    if ($pid > 0 && (int)$mp->mapid === $pid) {
        $selecteddbid = (int)$mp->dbid;
    }
}

$activelangs = $DB->get_records_select('contester_languages', 'display IS NOT NULL', [], 'display ASC, name ASC');
$langoptions = [];
$bridgewarning = null;

try {
    $caps = \mod_contester\local\bridge_client::from_config()->get_capabilities(false);
    $modules = is_array($caps['modules'] ?? null) ? $caps['modules'] : [];
    $availableids = [];
    $availableexts = [];
    foreach ($modules as $mod) {
        if (empty($mod['available'])) {
            continue;
        }
        if (!empty($mod['lang_id'])) {
            $availableids[(int)$mod['lang_id']] = true;
        }
        if (!empty($mod['ext'])) {
            $availableexts[strtolower((string)$mod['ext'])] = true;
        }
    }

    foreach ($activelangs as $lang) {
        $lid = (int)$lang->id;
        $ext = strtolower((string)($lang->ext ?? ''));
        if (isset($availableids[$lid]) || ($ext !== '' && isset($availableexts[$ext]))) {
            $langoptions[$lid] = $lang->name;
        }
    }
    if (!$langoptions && $activelangs) {
        $bridgewarning = get_string('nolanguagesavailable', 'mod_contester');
    }
} catch (\Throwable $e) {
    $bridgewarning = get_string('bridgeunreachablefallback', 'mod_contester', $e->getMessage());
    foreach ($activelangs as $lang) {
        $langoptions[(int)$lang->id] = $lang->name;
    }
}

$urlparams = ['a' => (int)$contester->id];
if ($pid > 0) {
    $urlparams['pid'] = $pid;
}
$url = new moodle_url('/mod/contester/submit_form.php', $urlparams);

$mform = new \mod_contester\form\submit_form($url, [
    'a' => (int)$contester->id,
    'problems' => $problemoptions,
    'languages' => $langoptions,
    'iomethodmode' => (int)$contester->iomethodmode,
    'selected_dbid' => $selecteddbid,
]);

if ($data = $mform->get_data()) {
    $problemdbid = (int)$data->problem;
    if (!isset($problemoptions[$problemdbid])) {
        throw new \moodle_exception('noproblem', 'mod_contester');
    }

    $langid = (int)$data->lang;
    $langrecord = $DB->get_record_select('contester_languages', 'id = ? AND display IS NOT NULL', [$langid]);
    if (!$langrecord) {
        throw new \moodle_exception('shudchuzlang', 'mod_contester');
    }

    $iomethodmode = (int)$contester->iomethodmode;
    if ($iomethodmode < 2) {
        $iomethod = $iomethodmode === 1 ? 1 : 0;
    } else {
        $iomethod = ((int)($data->iomethod ?? 1) === 0) ? 0 : 1;
    }

    $filebytes = $mform->get_file_content('solutionfile');
    if ($filebytes !== false && strlen($filebytes) > 0) {
        $source = $filebytes;
    } else {
        $source = (string)($data->code ?? '');
    }

    if (trim($source) === '') {
        throw new \moodle_exception('shudchuzcode', 'mod_contester');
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
            $problemdbid,
            (int)$langrecord->id,
            $source,
            $iomethod
        );
    } catch (\mod_contester\local\bridge_exception $e) {
        redirect(
            $url,
            $e->getMessage() . ' (HTTP ' . $e->get_http_status() . ')',
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    } catch (\Throwable $e) {
        redirect($url, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }

    $submitid = (int)($resp['submit_id'] ?? 0);
    $event = \mod_contester\event\submission_created::create([
        'context' => $context,
        'objectid' => $submitid,
        'other' => [
            'problem_dbid' => $problemdbid,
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
}

contester_page_header($cm, $course, $contester, $context, $url, get_string('submit', 'mod_contester'), 'submit');

if ($bridgewarning !== null) {
    echo $OUTPUT->notification(s($bridgewarning), \core\output\notification::NOTIFY_WARNING);
}

if (!$problemoptions) {
    echo $OUTPUT->notification(get_string('noproblems', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
} else {
    $mform->display();
}

echo $OUTPUT->footer();
