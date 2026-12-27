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
 * Displays the Import/Sync from Polygon form, ZIP upload form, and collapsible user guide.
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

$canmanage = \mod_contester\local\access::can_manage_problems($context);
$url = new moodle_url('/mod/contester/upload_problem_form.php', ['a' => (int)$contester->id]);
$manageurl = new moodle_url('/mod/contester/problems_details.php', ['a' => (int)$contester->id]);
$previewurl = new moodle_url('/mod/contester/problems_preview.php', ['a' => (int)$contester->id]);

$prefillurl = optional_param('problem_url', '', PARAM_RAW_TRIMMED);
$prefilldbid = max(0, optional_param('dbid', 0, PARAM_INT));
$prefillrev = max(0, optional_param('revision', 0, PARAM_INT));
$prefilllang = optional_param('language', 'russian', PARAM_ALPHA);
if (!in_array($prefilllang, ['russian', 'english'], true)) {
    $prefilllang = 'russian';
}
$prefilladd = optional_param('add_to_contest', $canmanage ? 1 : 0, PARAM_INT) !== 0;

$mform = new \mod_contester\form\upload_problem_form($url, [
    'a' => (int)$contester->id,
    'can_manage_problems' => $canmanage,
]);

if ($mform->is_cancelled()) {
    redirect($manageurl);
}

$inlineerror = '';
if ($data = $mform->get_data()) {
    $slug = trim((string)$data->slug);
    $format = (string)$data->format;
    $language = (string)($data->language ?? 'russian');
    if (!in_array($language, ['russian', 'english'], true)) {
        $language = 'russian';
    }
    $spec = ($format === 'direct_bundle') ? trim((string)($data->spec ?? '')) : null;
    $forcedbid = max(0, (int)($data->dbid ?? 0));
    $addtocontest = $canmanage && !empty($data->add_to_contest);
    $filename = $mform->get_new_filename('package');
    if (!$filename) {
        $filename = 'problem.zip';
    }

    $tmpfile = $mform->save_temp_file('package');
    if (!$tmpfile) {
        $inlineerror = s(get_string('fileerror', 'mod_contester'));
    } else {
        $uploadedref = '';
        $saved = null;
        $warnings = [];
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

            $uploadedref = $problemurl;
            $syncresp = $client->sync_problem($problemurl, $revision, $language, 'html');
            $saved = \mod_contester\local\problem_sync::apply_sync_to_problem(
                $syncresp,
                null,
                $forcedbid > 0 ? $forcedbid : null,
                $warnings
            );
        } catch (\mod_contester\local\bridge_exception $e) {
            $inlineerror = \mod_contester\local\problem_ref::format_bridge_error_html($e, true);
            if ($uploadedref !== '') {
                $inlineerror .= html_writer::tag(
                    'div',
                    get_string('upload_succeeded_sync_failed', 'mod_contester', html_writer::tag('code', s($uploadedref))),
                    ['class' => 'mt-2']
                );
                $prefillurl = $uploadedref;
            }
        } catch (\Throwable $e) {
            $inlineerror = s($e->getMessage());
            if ($uploadedref !== '') {
                $inlineerror .= html_writer::tag(
                    'div',
                    get_string('upload_succeeded_sync_failed', 'mod_contester', html_writer::tag('code', s($uploadedref))),
                    ['class' => 'mt-2']
                );
                $prefillurl = $uploadedref;
            }
        } finally {
            if (is_file($tmpfile)) {
                @unlink($tmpfile);
            }
        }

        if ($saved !== null) {
            $addedtocontest = false;
            if ($addtocontest) {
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
        }
    }
}

contester_page_header($cm, $course, $contester, $context, $url, get_string('addoruploadtask', 'mod_contester'), 'problems');

echo html_writer::div(
    html_writer::link($manageurl, get_string('manageproblems', 'mod_contester'), ['class' => 'btn btn-outline-secondary btn-sm']) .
    html_writer::link($previewurl, get_string('problemspreview', 'mod_contester'), ['class' => 'btn btn-outline-secondary btn-sm']),
    'd-flex flex-wrap gap-2 mb-3'
);

if ($inlineerror !== '') {
    echo $OUTPUT->notification($inlineerror, \core\output\notification::NOTIFY_ERROR);
}

// Card 1: Import / sync from Polygon (by URL).
echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => (new moodle_url('/mod/contester/sync_problem.php'))->out(false),
    'class' => 'card card-body mb-4',
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);

echo html_writer::tag('h4', s(get_string('linkandsync', 'mod_contester')), ['class' => 'h5']);
echo html_writer::start_div('row g-2 align-items-start');

echo html_writer::start_div('col-md-5');
echo html_writer::tag('label', s(get_string('backend_ref', 'mod_contester')), ['for' => 'link-problem-url', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'class' => 'form-control',
    'id' => 'link-problem-url',
    'name' => 'problem_url',
    'value' => $prefillurl,
    'placeholder' => 'https://polygon.codeforces.com/<token>/<owner>/<name>',
    'required' => 'required',
]);
echo html_writer::tag('div', s(get_string('problem_url_hint', 'mod_contester')), ['class' => 'form-text']);
echo html_writer::end_div();

echo html_writer::start_div('col-md-2');
echo html_writer::tag('label', s(get_string('dbid', 'mod_contester')), ['for' => 'link-dbid', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'min' => 0,
    'class' => 'form-control',
    'id' => 'link-dbid',
    'name' => 'dbid',
    'value' => (string)$prefilldbid,
]);
echo html_writer::tag('div', s(get_string('dbid_hint', 'mod_contester')), ['class' => 'form-text']);
echo html_writer::end_div();

echo html_writer::start_div('col-md-2');
echo html_writer::tag('label', s(get_string('backend_revision', 'mod_contester')), ['for' => 'link-rev', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'min' => 0,
    'class' => 'form-control',
    'id' => 'link-rev',
    'name' => 'revision',
    'value' => (string)$prefillrev,
]);
echo html_writer::tag('div', s(get_string('revision_hint', 'mod_contester')), ['class' => 'form-text']);
echo html_writer::end_div();

echo html_writer::start_div('col-md-3');
echo html_writer::tag('label', s(get_string('lang', 'mod_contester')), ['for' => 'link-lang', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'language', 'id' => 'link-lang', 'class' => 'form-select']);
foreach (['russian', 'english'] as $langopt) {
    $attrs = ['value' => $langopt];
    if ($prefilllang === $langopt) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', $langopt, $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::end_div();

echo html_writer::start_div('d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3');
if ($canmanage) {
    $cbattrs = [
        'type' => 'checkbox',
        'class' => 'form-check-input',
        'id' => 'link-add-to-contest',
        'name' => 'add_to_contest',
        'value' => '1',
    ];
    if ($prefilladd) {
        $cbattrs['checked'] = 'checked';
    }
    echo html_writer::div(
        html_writer::empty_tag('input', $cbattrs) . ' ' .
        html_writer::tag('label', s(get_string('addtocontest', 'mod_contester')), [
            'for' => 'link-add-to-contest',
            'class' => 'form-check-label',
        ]),
        'form-check'
    );
} else {
    echo html_writer::div('', '');
}
echo html_writer::tag('button', s(get_string('importandsync', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_div();

echo html_writer::end_tag('form');

// Card 2: Upload problem package (.zip).
echo html_writer::start_div('card card-body mb-4');
echo html_writer::tag('h4', s(get_string('uploadtask', 'mod_contester')), ['class' => 'h5 mb-3']);
$mform->display();
echo html_writer::end_div();

// Card 3: Collapsible portal user guide.
echo html_writer::start_tag('details', ['class' => 'card mt-4']);
echo html_writer::tag('summary', s(get_string('polygon_guide_summary', 'mod_contester')), ['class' => 'card-header fw-bold']);
echo html_writer::div(get_string('polygon_guide_html', 'mod_contester'), 'card-body');
echo html_writer::end_tag('details');

echo $OUTPUT->footer();
