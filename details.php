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
 * Displays detailed testing results and artifacts for a submission.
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
$tid = optional_param('tid', 0, PARAM_INT);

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
            l.name AS langname,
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

$canteacher = \mod_contester\local\access::can_view_teacher_artifacts($context);
$canrejudge = \mod_contester\local\access::can_rejudge($context);
$showchecker = !empty($contester->show_checker_msg) || $canteacher;

$testings = $DB->get_records('contester_testings', ['submitid' => (int)$submit->id], 'id DESC');
$selectedtesting = null;
if ($tid > 0) {
    if (!isset($testings[$tid])) {
        throw new \moodle_exception('accessdenied', 'mod_contester');
    }
    $selectedtesting = $testings[$tid];
} else if ($testings) {
    $selectedtesting = reset($testings);
}

$summary = \mod_contester\local\verdict::submit_summary($submit, $selectedtesting);

/**
 * Decodes a base64 artifact blob returned by bridge-moodle.
 *
 * @param array<string, mixed>|null $blob Blob object
 * @return array{text: string, size: int, truncated: bool}|null
 */
function contester_decode_blob(?array $blob): ?array {
    if ($blob === null || !array_key_exists('data_base64', $blob)) {
        return null;
    }
    $raw = base64_decode((string)$blob['data_base64'], true);
    if ($raw === false) {
        $raw = '';
    }
    if (function_exists('mb_check_encoding') && !mb_check_encoding($raw, 'UTF-8')) {
        $raw = mb_convert_encoding($raw, 'UTF-8', 'UTF-8');
    }
    return [
        'text' => $raw,
        'size' => (int)($blob['original_size'] ?? strlen($raw)),
        'truncated' => !empty($blob['truncated']),
    ];
}

/**
 * Renders a safely escaped artifact preview block with an optional download link.
 *
 * @param string $title Section title
 * @param array{text: string, size: int, truncated: bool}|null $decoded Decoded blob
 * @param moodle_url|null $downloadurl Optional download link
 * @return string HTML
 */
function contester_render_blob_block(string $title, ?array $decoded, ?moodle_url $downloadurl = null): string {
    if ($decoded === null) {
        return '';
    }
    $header = html_writer::tag('strong', s($title));
    $meta = ' (' . $decoded['size'] . ' B' . ($decoded['truncated'] ? ', ' . get_string('truncated', 'mod_contester') : '') . ')';
    $link = $downloadurl !== null
        ? ' ' . html_writer::link($downloadurl, get_string('download', 'mod_contester'), ['class' => 'btn btn-outline-secondary btn-sm py-0 px-1'])
        : '';
    return html_writer::div(
        html_writer::div($header . s($meta) . $link, 'mb-1 small') .
        html_writer::tag('pre', s($decoded['text']), ['class' => 'contester-artifact-pre mb-2'])
    );
}

$urlparams = ['a' => (int)$contester->id, 'sid' => (int)$submit->id];
if ($selectedtesting !== null) {
    $urlparams['tid'] = (int)$selectedtesting->id;
}
$url = new moodle_url('/mod/contester/details.php', $urlparams);
contester_page_header(
    $cm,
    $course,
    $contester,
    $context,
    $url,
    get_string('details', 'mod_contester') . ' #' . (int)$submit->id,
    'mysolutions'
);

if (count($testings) > 1 || ($canteacher && $testings)) {
    echo html_writer::start_tag('form', [
        'method' => 'get',
        'action' => (new moodle_url('/mod/contester/details.php'))->out(false),
        'class' => 'd-flex flex-wrap align-items-center gap-2 mb-3',
    ]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sid', 'value' => (string)$submit->id]);
    echo html_writer::tag('label', s(get_string('testingrun', 'mod_contester')), ['for' => 'tid-select', 'class' => 'form-label mb-0 fw-bold']);
    echo html_writer::start_tag('select', ['name' => 'tid', 'id' => 'tid-select', 'class' => 'form-select form-select-sm w-auto']);
    foreach ($testings as $trow) {
        $attrs = ['value' => (string)(int)$trow->id];
        if ($selectedtesting !== null && (int)$selectedtesting->id === (int)$trow->id) {
            $attrs['selected'] = 'selected';
        }
        $tsum = \mod_contester\local\verdict::submit_summary($submit, $trow);
        $label = '#' . (int)$trow->id . ' — ' . userdate((int)$trow->start_uts) . ' — ' . $tsum['label'];
        if ($tsum['taken'] !== null) {
            $label .= ' (' . (int)$tsum['passed'] . '/' . (int)$tsum['taken'] . ')';
        }
        echo html_writer::tag('option', s($label), $attrs);
    }
    echo html_writer::end_tag('select');
    echo html_writer::tag('button', s(get_string('show', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-outline-secondary btn-sm']);
    echo html_writer::end_tag('form');
}

$problemlink = !empty($submit->pm_id)
    ? html_writer::link(new moodle_url('/mod/contester/problem.php', ['a' => (int)$contester->id, 'pid' => (int)$submit->pm_id]), s((string)$submit->problemname))
    : s((string)($submit->problemname ?? ('#' . (int)$submit->problem)));

$iolabel = ((int)$submit->iomethod === 0)
    ? get_string('fileioshort', 'mod_contester')
    : get_string('consoleioshort', 'mod_contester');

$statusbadge = html_writer::span(
    s((string)$summary['label']),
    (string)$summary['badge'],
    ['data-contester-badge' => '1']
);
$passedtext = $summary['taken'] > 0
    ? ((int)$summary['passed'] . ' / ' . (int)$summary['taken'])
    : '—';
$passedspan = html_writer::span(
    s($passedtext),
    '',
    ['data-contester-tests' => '1']
);

$ispending = !empty($summary['pending']) || empty($summary['finished']);
$infotable = new html_table();
$infotable->attributes['class'] = 'table table-bordered table-sm generaltable mb-3';
$infotable->attributes['data-contester-submit-id'] = (string)(int)$submit->id;
$infotable->attributes['data-contester-pending'] = $ispending ? '1' : '0';
$rows = [
    [get_string('id', 'mod_contester'), (string)(int)$submit->id],
    [get_string('student', 'mod_contester'), s(fullname($submit))],
    [get_string('problem', 'mod_contester'), $problemlink],
    [get_string('prlanguage', 'mod_contester'), s((string)($submit->langname ?? ('#' . (int)$submit->lang)))],
    [get_string('iomethodshort', 'mod_contester'), s($iolabel)],
    [get_string('submitted', 'mod_contester'), userdate((int)$submit->submitted_uts)],
    [get_string('status', 'mod_contester'), $statusbadge],
    [get_string('passed', 'mod_contester'), $passedspan],
];
if ($selectedtesting !== null) {
    $rows[] = [get_string('testingid', 'mod_contester'), (string)(int)$selectedtesting->id];
    $rows[] = [get_string('started', 'mod_contester'), userdate((int)$selectedtesting->start_uts)];
    if (!empty($selectedtesting->finish_uts)) {
        $rows[] = [get_string('processed', 'mod_contester'), userdate((int)$selectedtesting->finish_uts)];
    }
}
$infotable->data = $rows;
echo html_writer::table($infotable);

$actions = [
    html_writer::link(
        new moodle_url('/mod/contester/show_solution.php', ['a' => (int)$contester->id, 'sid' => (int)$submit->id]),
        get_string('viewsource', 'mod_contester'),
        ['class' => 'btn btn-outline-primary btn-sm']
    ),
    html_writer::link(
        new moodle_url('/mod/contester/artifact.php', ['a' => (int)$contester->id, 'sid' => (int)$submit->id, 'kind' => 'source', 'download' => 1]),
        get_string('downloadsource', 'mod_contester'),
        ['class' => 'btn btn-outline-secondary btn-sm']
    ),
];
if ($canrejudge) {
    $rejudgeform = html_writer::start_tag('form', [
        'method' => 'post',
        'action' => (new moodle_url('/mod/contester/rejudge.php'))->out(false),
        'class' => 'd-inline',
    ]);
    $rejudgeform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    $rejudgeform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);
    $rejudgeform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'scope', 'value' => 'submit']);
    $rejudgeform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sid', 'value' => (string)$submit->id]);
    $rejudgeform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'confirm', 'value' => '1']);
    $rejudgeform .= html_writer::tag('button', s(get_string('rejudgesinglesubmit', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-warning btn-sm']);
    $rejudgeform .= html_writer::end_tag('form');
    $actions[] = $rejudgeform;
}
echo html_writer::div(implode(' ', $actions), 'd-flex flex-wrap gap-2 mb-4');

$client = null;
try {
    $client = \mod_contester\local\bridge_client::from_config();
} catch (\Throwable $e) {
    echo $OUTPUT->notification(s($e->getMessage()), \core\output\notification::NOTIFY_WARNING);
}

if ($selectedtesting !== null && $client !== null) {
    try {
        $compile = $client->get_testing_compile((int)$selectedtesting->id, 65536);
        $stdout = contester_decode_blob(is_array($compile['stdout'] ?? null) ? $compile['stdout'] : null);
        $stderr = contester_decode_blob(is_array($compile['stderr'] ?? null) ? $compile['stderr'] : null);
        if (($stdout !== null && $stdout['text'] !== '') || ($stderr !== null && $stderr['text'] !== '')) {
            echo $OUTPUT->heading(get_string('compiled', 'mod_contester'), 4);
            if ($stdout !== null && $stdout['text'] !== '') {
                echo contester_render_blob_block(
                    get_string('compilestdout', 'mod_contester'),
                    $stdout,
                    new moodle_url('/mod/contester/artifact.php', [
                        'a' => (int)$contester->id,
                        'sid' => (int)$submit->id,
                        'tid' => (int)$selectedtesting->id,
                        'kind' => 'compile_stdout',
                        'download' => 1,
                    ])
                );
            }
            if ($stderr !== null && $stderr['text'] !== '') {
                echo contester_render_blob_block(
                    get_string('compilestderr', 'mod_contester'),
                    $stderr,
                    new moodle_url('/mod/contester/artifact.php', [
                        'a' => (int)$contester->id,
                        'sid' => (int)$submit->id,
                        'tid' => (int)$selectedtesting->id,
                        'kind' => 'compile_stderr',
                        'download' => 1,
                    ])
                );
            }
        }
    } catch (\mod_contester\local\bridge_exception $e) {
        if ($e->get_http_status() !== 404) {
            echo $OUTPUT->notification(s($e->getMessage()), \core\output\notification::NOTIFY_WARNING);
        }
    }
}

$results = $selectedtesting !== null
    ? $DB->get_records('contester_results', ['testingid' => (int)$selectedtesting->id], 'test ASC')
    : [];

if ($results) {
    echo $OUTPUT->heading(get_string('testresults', 'mod_contester'), 4);
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-bordered table-sm generaltable mb-4';
    $head = [
        get_string('number', 'mod_contester'),
        get_string('result', 'mod_contester'),
        get_string('time', 'mod_contester'),
        get_string('memory', 'mod_contester'),
    ];
    if ($showchecker) {
        $head[] = get_string('checkermsg', 'mod_contester');
    }
    if ($canteacher) {
        $head[] = get_string('exitcode', 'mod_contester');
    }
    $table->head = $head;

    foreach ($results as $res) {
        $testno = (int)$res->test;
        if ($testno === 0) {
            continue;
        }
        $code = (int)$res->result;
        $row = [
            (string)$testno,
            html_writer::span(s(\mod_contester\local\verdict::label($code)), \mod_contester\local\verdict::badge_class($code)),
            s(\mod_contester\local\verdict::format_time_ms($res->timex !== null ? (int)$res->timex : null)),
            s(\mod_contester\local\verdict::format_memory_bytes($res->memory !== null ? (int)$res->memory : null)),
        ];
        if ($showchecker) {
            $msg = trim((string)($res->testeroutput ?? ''));
            $msgcell = $msg !== '' ? html_writer::tag('pre', s($msg), ['class' => 'contester-checker-inline mb-0']) : '—';
            if ($selectedtesting !== null) {
                $msgcell .= ' ' . html_writer::link(
                    new moodle_url('/mod/contester/artifact.php', [
                        'a' => (int)$contester->id,
                        'sid' => (int)$submit->id,
                        'tid' => (int)$selectedtesting->id,
                        'kind' => 'tester_out',
                        'test' => $testno,
                    ]),
                    get_string('open', 'mod_contester'),
                    ['class' => 'small']
                );
            }
            $row[] = $msgcell;
        }
        if ($canteacher) {
            $row[] = $res->testerexitcode !== null ? (string)(int)$res->testerexitcode : '—';
        }
        $table->data[] = $row;
    }
    if ($table->data) {
        echo html_writer::table($table);
    }
}

if ($canteacher && $selectedtesting !== null) {
    echo $OUTPUT->heading(get_string('teacherartifacts', 'mod_contester'), 4);

    $fs2base = trim((string)get_config('mod_contester', 'bridge_ui_url'));
    if ($fs2base === '') {
        $fs2base = '/fs2';
    }
    $fs2archiveurl = rtrim($fs2base, '/') . '/mappings/testing/' . (int)$selectedtesting->id . '/archive';

    $tactions = [
        html_writer::link(
            new moodle_url('/mod/contester/artifact.php', [
                'a' => (int)$contester->id,
                'sid' => (int)$submit->id,
                'tid' => (int)$selectedtesting->id,
                'kind' => 'compiled',
                'download' => 1,
            ]),
            get_string('downloadcompiled', 'mod_contester'),
            ['class' => 'btn btn-outline-secondary btn-sm']
        ),
        html_writer::link(
            new moodle_url('/mod/contester/artifact.php', [
                'a' => (int)$contester->id,
                'sid' => (int)$submit->id,
                'tid' => (int)$selectedtesting->id,
                'kind' => 'archive',
                'download' => 1,
            ]),
            get_string('downloadarchive', 'mod_contester'),
            ['class' => 'btn btn-outline-primary btn-sm']
        ),
        html_writer::link(
            $fs2archiveurl,
            get_string('downloadarchivefs2', 'mod_contester'),
            ['class' => 'btn btn-outline-info btn-sm', 'rel' => 'noopener noreferrer']
        ),
    ];
    echo html_writer::div(implode(' ', $tactions), 'd-flex flex-wrap gap-2 mb-3');

    if ($client !== null) {
        try {
            $testsresp = $client->get_testing_tests((int)$selectedtesting->id, 2048);
            if (!empty($testsresp['source'])) {
                echo html_writer::tag(
                    'p',
                    s(get_string('artifactsource', 'mod_contester')) . ': ' .
                    html_writer::span(s((string)$testsresp['source']), 'badge bg-info text-dark'),
                    ['class' => 'small mb-2']
                );
            }
            $artifacttests = is_array($testsresp['tests'] ?? null) ? $testsresp['tests'] : [];
            $kindmap = [
                'input' => get_string('input', 'mod_contester'),
                'answer' => get_string('expectedanswer', 'mod_contester'),
                'output' => get_string('output', 'mod_contester'),
                'solution_stderr' => 'stderr',
                'tester_output' => get_string('checkermsg', 'mod_contester'),
                'tester_error' => 'tester_err',
                'interactor_error' => 'interactor_err',
            ];
            $endpointkind = [
                'input' => 'input',
                'answer' => 'answer',
                'output' => 'output',
                'solution_stderr' => 'stderr',
                'tester_output' => 'tester_out',
                'tester_error' => 'tester_err',
                'interactor_error' => 'interactor_err',
            ];
            foreach ($artifacttests as $tc) {
                $tno = (int)($tc['test_no'] ?? 0);
                if ($tno <= 0) {
                    continue;
                }
                $blocks = '';
                foreach ($kindmap as $jsonkey => $label) {
                    $decoded = contester_decode_blob(is_array($tc[$jsonkey] ?? null) ? $tc[$jsonkey] : null);
                    if ($decoded === null) {
                        continue;
                    }
                    $dlurl = new moodle_url('/mod/contester/artifact.php', [
                        'a' => (int)$contester->id,
                        'sid' => (int)$submit->id,
                        'tid' => (int)$selectedtesting->id,
                        'kind' => $endpointkind[$jsonkey],
                        'test' => $tno,
                        'download' => 1,
                    ]);
                    $blocks .= contester_render_blob_block($label, $decoded, $dlurl);
                }
                if ($blocks !== '') {
                    echo html_writer::tag(
                        'details',
                        html_writer::tag('summary', s(get_string('testno', 'mod_contester', $tno)), ['class' => 'fw-bold cursor-pointer']) .
                        html_writer::div($blocks, 'p-2'),
                        ['class' => 'border rounded mb-2 p-2 contester-test-details']
                    );
                }
            }
        } catch (\mod_contester\local\bridge_exception $e) {
            echo $OUTPUT->notification(s($e->getMessage()), \core\output\notification::NOTIFY_WARNING);
        }
    }
}

if ($ispending) {
    $PAGE->requires->js_call_amd('mod_contester/live_status', 'init', [(int)$cm->id, ['reloadOnFinish' => true]]);
}

echo $OUTPUT->footer();
