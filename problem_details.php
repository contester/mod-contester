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
 * Problem editing form using Moodle formslib (replaces legacy print_textarea).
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
$pid = required_param('pid', PARAM_INT); // contester_problems.id.

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);

if (!\mod_contester\local\access::can_edit_problems()) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$problem = $DB->get_record('contester_problems', ['id' => $pid], '*', MUST_EXIST);

$url = new moodle_url('/mod/contester/problem_details.php', ['a' => (int)$contester->id, 'pid' => (int)$problem->id]);
$previewurl = new moodle_url('/mod/contester/problem_preview.php', ['a' => (int)$contester->id, 'pid' => (int)$problem->id]);

$mform = new \mod_contester\form\problem_edit_form($url, [
    'a' => (int)$contester->id,
    'pid' => (int)$problem->id,
]);

if ($mform->is_cancelled()) {
    redirect($previewurl);
}

if ($data = $mform->get_data()) {
    $update = new stdClass();
    $update->id = (int)$problem->id;
    $update->name = (string)$data->name;
    $update->description = (string)($data->description_editor['text'] ?? '');
    $update->input_format = (string)($data->input_format_editor['text'] ?? '');
    $update->output_format = (string)($data->output_format_editor['text'] ?? '');

    if (!empty($data->dbid) && (int)$data->dbid !== (int)$problem->dbid) {
        $newdbid = (int)$data->dbid;
        if (!$DB->record_exists('contester_problems', ['dbid' => $newdbid])) {
            $update->dbid = $newdbid;
        }
    }

    $columns = $DB->get_columns('contester_problems');
    if (isset($columns['backend_ref'])) {
        $ref = trim((string)($data->backend_ref ?? ''));
        $update->backend_ref = $ref !== '' ? $ref : null;
    }
    if (isset($columns['backend_revision'])) {
        $rev = (int)($data->backend_revision ?? 0);
        $update->backend_revision = $rev > 0 ? $rev : null;
    }
    if (isset($columns['timelimit_ms'])) {
        $tl = (int)($data->timelimit_ms ?? 0);
        $update->timelimit_ms = $tl > 0 ? $tl : null;
    }
    if (isset($columns['memorylimit_bytes'])) {
        $ml = (int)($data->memorylimit_bytes ?? 0);
        $update->memorylimit_bytes = $ml > 0 ? $ml : null;
    }
    if (isset($columns['statement_format'])) {
        $update->statement_format = FORMAT_HTML;
    }

    $DB->update_record('contester_problems', $update);

    redirect(
        $previewurl,
        get_string('updatesuccess', 'mod_contester'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$mform->set_data((object)[
    'a' => (int)$contester->id,
    'pid' => (int)$problem->id,
    'dbid' => (int)$problem->dbid,
    'name' => (string)$problem->name,
    'backend_ref' => (string)($problem->backend_ref ?? ''),
    'backend_revision' => !empty($problem->backend_revision) ? (int)$problem->backend_revision : 0,
    'timelimit_ms' => !empty($problem->timelimit_ms) ? (int)$problem->timelimit_ms : 0,
    'memorylimit_bytes' => !empty($problem->memorylimit_bytes) ? (int)$problem->memorylimit_bytes : 0,
    'description_editor' => [
        'text' => (string)($problem->description ?? ''),
        'format' => FORMAT_HTML,
    ],
    'input_format_editor' => [
        'text' => (string)($problem->input_format ?? ''),
        'format' => FORMAT_HTML,
    ],
    'output_format_editor' => [
        'text' => (string)($problem->output_format ?? ''),
        'format' => FORMAT_HTML,
    ],
]);

contester_page_header(
    $cm,
    $course,
    $contester,
    $context,
    $url,
    get_string('problemdetails', 'mod_contester') . ' — ' . $problem->name,
    'problems'
);

echo html_writer::div(
    html_writer::link($previewurl, get_string('preview'), ['class' => 'btn btn-outline-secondary btn-sm me-2']) .
    html_writer::link(
        new moodle_url('/mod/contester/problem_tags_details.php', ['a' => (int)$contester->id, 'pid' => (int)$problem->id]),
        get_string('tagsdetails', 'mod_contester'),
        ['class' => 'btn btn-outline-secondary btn-sm']
    ),
    'mb-3'
);

$mform->display();

echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => (new moodle_url('/mod/contester/sync_problem.php'))->out(false),
    'class' => 'card card-body mt-4',
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'pid', 'value' => (string)(int)$problem->id]);

echo html_writer::tag('h4', s(get_string('syncfrombridge', 'mod_contester')), ['class' => 'h5']);
echo html_writer::start_div('row g-2 align-items-end');

echo html_writer::start_div('col-md-5');
echo html_writer::tag('label', s(get_string('backend_ref', 'mod_contester')), ['for' => 'sync-url', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'class' => 'form-control',
    'id' => 'sync-url',
    'name' => 'problem_url',
    'value' => (string)($problem->backend_ref ?? ''),
    'placeholder' => 'polygon://...',
]);
echo html_writer::end_div();

echo html_writer::start_div('col-md-2');
echo html_writer::tag('label', s(get_string('backend_revision', 'mod_contester')), ['for' => 'sync-rev', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'min' => 0,
    'class' => 'form-control',
    'id' => 'sync-rev',
    'name' => 'revision',
    'value' => (string)(int)($problem->backend_revision ?? 0),
]);
echo html_writer::end_div();

echo html_writer::start_div('col-md-2');
echo html_writer::tag('label', s(get_string('lang', 'mod_contester')), ['for' => 'sync-lang', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'language', 'id' => 'sync-lang', 'class' => 'form-select']);
echo html_writer::tag('option', 'russian', ['value' => 'russian', 'selected' => 'selected']);
echo html_writer::tag('option', 'english', ['value' => 'english']);
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-md-3');
echo html_writer::tag('button', s(get_string('syncfrombridge', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-info']);
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
