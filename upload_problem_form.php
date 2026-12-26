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
 * Displays the Polygon ZIP / Direct Bundle upload form and Link & Sync form.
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

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);

if (!\mod_contester\local\access::can_edit_problems()) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$url = new moodle_url('/mod/contester/upload_problem_form.php', ['a' => (int)$contester->id]);
$manageurl = new moodle_url('/mod/contester/problems_details.php', ['a' => (int)$contester->id]);

$mform = new \mod_contester\form\upload_problem_form($url, [
    'a' => (int)$contester->id,
]);

if ($mform->is_cancelled()) {
    redirect($manageurl);
}

if ($data = $mform->get_data()) {
    $slug = trim((string)$data->slug);
    $format = (string)$data->format;
    $spec = ($format === 'direct_bundle') ? trim((string)($data->spec ?? '')) : null;
    $forcedbid = max(0, (int)($data->dbid ?? 0));
    $filename = $mform->get_new_filename('package');
    if (!$filename) {
        $filename = 'problem.zip';
    }

    $tmpfile = $mform->save_temp_file('package');
    if (!$tmpfile) {
        redirect($url, get_string('fileerror', 'mod_contester'), null, \core\output\notification::NOTIFY_ERROR);
    }

    try {
        $client = \mod_contester\local\bridge_client::from_config();
        $summary = $client->upload_problem($slug, $format, $tmpfile, $filename, $spec);
        $problemurl = (string)($summary['problemUrl'] ?? $summary['problem_url'] ?? $summary['url'] ?? '');
        $revision = (int)($summary['revision'] ?? $summary['problemRevision'] ?? $summary['problem_revision'] ?? 0);

        if ($problemurl === '') {
            redirect(
                $url,
                get_string('uploadsuccessnosync', 'mod_contester'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }

        $syncresp = $client->sync_problem($problemurl, $revision, 'russian', 'html');
        $saved = \mod_contester\local\problem_sync::apply_sync_to_problem(
            $syncresp,
            null,
            $forcedbid > 0 ? $forcedbid : null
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
    } finally {
        if (is_file($tmpfile)) {
            @unlink($tmpfile);
        }
    }

    redirect(
        new moodle_url('/mod/contester/problem_preview.php', ['a' => (int)$contester->id, 'pid' => (int)$saved->id]),
        get_string('uploadsuccess', 'mod_contester'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

contester_page_header($cm, $course, $contester, $context, $url, get_string('uploadtask', 'mod_contester'), 'problems');

echo $OUTPUT->heading(get_string('uploadtask', 'mod_contester'), 4);
$mform->display();

echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => (new moodle_url('/mod/contester/sync_problem.php'))->out(false),
    'class' => 'card card-body mt-4',
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);

echo html_writer::tag('h4', s(get_string('linkandsync', 'mod_contester')), ['class' => 'h5']);
echo html_writer::start_div('row g-2 align-items-end');

echo html_writer::start_div('col-md-4');
echo html_writer::tag('label', s(get_string('backend_ref', 'mod_contester')), ['for' => 'link-problem-url', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'class' => 'form-control',
    'id' => 'link-problem-url',
    'name' => 'problem_url',
    'placeholder' => 'polygon://...',
    'required' => 'required',
]);
echo html_writer::end_div();

echo html_writer::start_div('col-md-2');
echo html_writer::tag('label', s(get_string('dbid', 'mod_contester')), ['for' => 'link-dbid', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'min' => 0,
    'class' => 'form-control',
    'id' => 'link-dbid',
    'name' => 'dbid',
    'value' => '0',
]);
echo html_writer::end_div();

echo html_writer::start_div('col-md-2');
echo html_writer::tag('label', s(get_string('backend_revision', 'mod_contester')), ['for' => 'link-rev', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'min' => 0,
    'class' => 'form-control',
    'id' => 'link-rev',
    'name' => 'revision',
    'value' => '0',
]);
echo html_writer::end_div();

echo html_writer::start_div('col-md-2');
echo html_writer::tag('label', s(get_string('lang', 'mod_contester')), ['for' => 'link-lang', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'language', 'id' => 'link-lang', 'class' => 'form-select']);
echo html_writer::tag('option', 'russian', ['value' => 'russian', 'selected' => 'selected']);
echo html_writer::tag('option', 'english', ['value' => 'english']);
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-md-2');
echo html_writer::tag('button', s(get_string('syncfrombridge', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-info w-100']);
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
