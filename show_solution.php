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
 * Displays the source code of a submission fetched through bridge-moodle.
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
$sid = required_param('sid', PARAM_INT);

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);

$subcolumns = $DB->get_columns('contester_submits');
$metaselect = '';
if (isset($subcolumns['source_size'])) {
    $metaselect .= ', s.source_size';
}
if (isset($subcolumns['source_digest'])) {
    $metaselect .= ', s.source_digest';
}

$submit = $DB->get_record_sql(
    "SELECT s.id, s.contester, s.student, s.problem, s.lang, s.iomethod, s.submitted_uts, s.processed{$metaselect},
            p.name AS problemname, pm.id AS pm_id,
            l.name AS langname, l.ext AS langext,
            u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
       FROM {contester_submits} s
       LEFT JOIN {contester_problems} p ON p.dbid = s.problem
       LEFT JOIN {contester_problemmap} pm ON pm.contesterid = s.contester AND pm.problemid = p.id
       LEFT JOIN {contester_languages} l ON l.id = s.lang
       LEFT JOIN {user} u ON u.id = s.student
      WHERE s.id = ? AND s.contester = ?",
    [$sid, $contester->id],
    MUST_EXIST
);

if (!\mod_contester\local\access::can_view_submit($contester, $submit, $context, (int)$USER->id)) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$testings = $DB->get_records('contester_testings', ['submitid' => $submit->id], 'id DESC', '*', 0, 1);
$latesttesting = $testings ? reset($testings) : null;
$summary = \mod_contester\local\verdict::submit_summary($submit, $latesttesting ?: null);

$event = \mod_contester\event\solution_viewed::create([
    'context' => $context,
    'objectid' => (int)$submit->id,
    'relateduserid' => (int)$submit->student,
]);
$event->add_record_snapshot('contester', $contester);
$event->trigger();

$url = new moodle_url('/mod/contester/show_solution.php', ['a' => $contester->id, 'sid' => $submit->id]);
contester_page_header(
    $cm,
    $course,
    $contester,
    $context,
    $url,
    get_string('solution', 'mod_contester') . ' #' . (int)$submit->id,
    'mysolutions'
);

$source = null;
$sourceerror = null;
try {
    $source = \mod_contester\local\bridge_client::from_config()->get_submit_source((int)$submit->id, false);
} catch (\mod_contester\local\bridge_exception $e) {
    $sourceerror = $e->getMessage() . ' (HTTP ' . $e->get_http_status() . ')';
} catch (\Throwable $e) {
    $sourceerror = $e->getMessage();
}

$problemlink = !empty($submit->pm_id)
    ? html_writer::link(new moodle_url('/mod/contester/problem.php', ['a' => $contester->id, 'pid' => (int)$submit->pm_id]), s((string)$submit->problemname))
    : s((string)($submit->problemname ?? ('#' . (int)$submit->problem)));

$studentname = s(fullname($submit));
$artifactsource = is_array($source) ? (string)($source['source'] ?? '') : '';
$sourcesize = isset($submit->source_size)
    ? (int)$submit->source_size
    : (is_array($source) ? (int)($source['size'] ?? strlen((string)($source['body'] ?? ''))) : 0);
$sourcedigest = isset($submit->source_digest) ? (string)$submit->source_digest : '';

$infotable = new html_table();
$infotable->attributes['class'] = 'table table-bordered table-sm generaltable mb-3';
$rows = [
    [get_string('id', 'mod_contester'), (string)(int)$submit->id],
    [get_string('student', 'mod_contester'), $studentname],
    [get_string('problem', 'mod_contester'), $problemlink],
    [get_string('prlanguage', 'mod_contester'), s((string)($submit->langname ?? ('#' . (int)$submit->lang)))],
    [get_string('submitted', 'mod_contester'), userdate((int)$submit->submitted_uts)],
    [get_string('status', 'mod_contester'), html_writer::span(s($summary['label']), $summary['badge'])],
    [get_string('size', 'mod_contester'), s(display_size($sourcesize) . ' (' . $sourcesize . ' B)')],
];
if ($sourcedigest !== '') {
    $rows[] = [get_string('digest', 'mod_contester'), html_writer::tag('code', s($sourcedigest))];
}
if ($artifactsource !== '') {
    $rows[] = [get_string('artifactsource', 'mod_contester'), html_writer::span(s($artifactsource), 'badge bg-info text-dark')];
}
$infotable->data = $rows;
echo html_writer::table($infotable);

$actions = [];
$actions[] = html_writer::link(
    new moodle_url('/mod/contester/details.php', ['a' => $contester->id, 'sid' => (int)$submit->id]),
    get_string('details', 'mod_contester'),
    ['class' => 'btn btn-outline-primary btn-sm']
);
$actions[] = html_writer::link(
    new moodle_url('/mod/contester/artifact.php', ['a' => $contester->id, 'sid' => (int)$submit->id, 'kind' => 'source', 'download' => 1]),
    get_string('downloadsource', 'mod_contester'),
    ['class' => 'btn btn-outline-secondary btn-sm']
);
echo html_writer::div(implode(' ', $actions), 'mb-3');

if ($sourceerror !== null) {
    echo $OUTPUT->notification(s($sourceerror), \core\output\notification::NOTIFY_ERROR);
} else {
    $body = (string)($source['body'] ?? '');
    if (function_exists('mb_check_encoding') && !mb_check_encoding($body, 'UTF-8')) {
        echo $OUTPUT->notification(get_string('nonutf8warning', 'mod_contester'), \core\output\notification::NOTIFY_WARNING);
        $body = mb_convert_encoding($body, 'UTF-8', 'UTF-8');
    }
    echo html_writer::tag(
        'pre',
        html_writer::tag('code', s($body)),
        ['class' => 'contester-source']
    );
}

echo $OUTPUT->footer();
