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
 * Displays the current user's submissions for this contest or across all contests.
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
$thisorall = optional_param('tha', 0, PARAM_INT) === 1 ? 1 : 0;
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 25;

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);

if (!\mod_contester\local\access::can_view_own_solutions($contester, $context)) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

if ($thisorall === 1 && !isguestuser()) {
    redirect(new moodle_url('/mod/contester/user_solutions.php', ['a' => (int)$contester->id]));
}

$url = new moodle_url('/mod/contester/my_solutions.php', ['a' => $contester->id, 'tha' => $thisorall, 'page' => $page]);
contester_page_header($cm, $course, $contester, $context, $url, get_string('mysolutions', 'mod_contester'), 'mysolutions');

$qnum = $DB->count_records_select('contester_submits', '(processed IS NULL) OR (processed = 1)');
$cnum = $DB->count_records_select('contester_submits', 'processed = 255');
echo html_writer::tag(
    'p',
    s(get_string('numinqueue', 'mod_contester') . ': ' . $qnum . ' (' . get_string('numchecked', 'mod_contester') . ' ' . $cnum . ')'),
    ['class' => 'text-muted mb-2']
);

$thislabel = html_writer::tag('strong', s(get_string('thiscontester', 'mod_contester')));
if (!isguestuser()) {
    $alllabel = html_writer::link(
        new moodle_url('/mod/contester/user_solutions.php', ['a' => (int)$contester->id]),
        s(get_string('allhistory', 'mod_contester'))
    );
    echo html_writer::tag('p', s(get_string('solutionlist', 'mod_contester')) . ' (' . $thislabel . ' / ' . $alllabel . ')', ['class' => 'mb-3']);
} else {
    echo html_writer::tag('p', s(get_string('solutionlist', 'mod_contester')) . ' (' . $thislabel . ')', ['class' => 'mb-3']);
}

$where = 's.student = :userid';
$params = ['userid' => (int)$USER->id];
if ($thisorall === 0) {
    $where .= ' AND s.contester = :contesterid';
    $params['contesterid'] = (int)$contester->id;
}

$total = $DB->count_records_sql("SELECT COUNT(s.id) FROM {contester_submits} s WHERE {$where}", $params);

$subcolumns = $DB->get_columns('contester_submits');
$testingjoin = isset($subcolumns['testing_id'])
    ? 'COALESCE(s.testing_id, (SELECT MAX(t2.id) FROM {contester_testings} t2 WHERE t2.submitid = s.id))'
    : '(SELECT MAX(t2.id) FROM {contester_testings} t2 WHERE t2.submitid = s.id)';

$sql = "SELECT s.id,
               s.contester,
               s.student,
               s.problem,
               s.lang,
               s.submitted_uts,
               s.processed,
               c.name AS contestername,
               p.name AS problemname,
               pm.id AS pm_id,
               l.name AS langname,
               t.id AS testing_id,
               t.start_uts,
               t.finish_uts,
               t.compiled,
               t.taken,
               t.passed
          FROM {contester_submits} s
          LEFT JOIN {contester} c ON c.id = s.contester
          LEFT JOIN {contester_problems} p ON p.dbid = s.problem
          LEFT JOIN {contester_problemmap} pm ON pm.contesterid = s.contester AND pm.problemid = p.id
          LEFT JOIN {contester_languages} l ON l.id = s.lang
          LEFT JOIN {contester_testings} t ON t.id = {$testingjoin}
         WHERE {$where}
         ORDER BY s.submitted_uts DESC, s.id DESC";

$rows = $DB->get_records_sql($sql, $params, $page * $perpage, $perpage);

if (!$rows) {
    echo $OUTPUT->notification(get_string('nosolutions', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-hover table-sm generaltable';
    $table->head = [
        'ID',
        get_string('problem', 'mod_contester'),
        get_string('prlanguage', 'mod_contester'),
        get_string('date'),
        get_string('status', 'mod_contester'),
        get_string('passed', 'mod_contester'),
        get_string('modulename', 'mod_contester'),
        get_string('action', 'mod_contester'),
    ];

    $haspendinginthiscontest = false;
    foreach ($rows as $row) {
        $hascontest = $row->contestername !== null;
        $hasproblem = $row->problemname !== null;
        $hasmap = !empty($row->pm_id);

        if ($hascontest && $hasmap) {
            $problemcell = html_writer::link(
                new moodle_url('/mod/contester/problem.php', ['a' => (int)$row->contester, 'pid' => (int)$row->pm_id]),
                s((string)$row->problemname)
            );
        } else if ($hasproblem) {
            $problemcell = s((string)$row->problemname) . ' ' .
                html_writer::span(s(get_string('deletedproblem', 'mod_contester')), 'badge bg-secondary text-white');
        } else {
            $problemcell = html_writer::span('#' . (int)$row->problem . ' ' . s(get_string('deletedproblem', 'mod_contester')), 'badge bg-secondary text-white');
        }

        if ($hascontest) {
            $contestcell = html_writer::link(
                new moodle_url('/mod/contester/view.php', ['a' => (int)$row->contester]),
                s((string)$row->contestername)
            );
        } else {
            $contestcell = html_writer::span(s(get_string('deletedcontest', 'mod_contester')), 'badge bg-secondary text-white');
        }

        $testing = $row->testing_id !== null ? (object)[
            'id' => (int)$row->testing_id,
            'submitid' => (int)$row->id,
            'start_uts' => (int)$row->start_uts,
            'finish_uts' => $row->finish_uts !== null ? (int)$row->finish_uts : null,
            'compiled' => $row->compiled !== null ? (int)$row->compiled : null,
            'taken' => $row->taken !== null ? (int)$row->taken : null,
            'passed' => $row->passed !== null ? (int)$row->passed : null,
        ] : null;
        $summary = \mod_contester\local\verdict::submit_summary($row, $testing);
        $ispending = !empty($summary['pending']) && $hascontest && ((int)$row->contester === (int)$contester->id);
        if ($ispending) {
            $haspendinginthiscontest = true;
        }

        $badge = html_writer::span(
            s((string)$summary['label']),
            (string)$summary['badge'],
            ['data-contester-badge' => '1']
        );

        $passedtext = $summary['taken'] > 0
            ? ((int)$summary['passed'] . ' / ' . (int)$summary['taken'])
            : '—';
        $passedcell = html_writer::span(
            s($passedtext),
            '',
            ['data-contester-tests' => '1']
        );

        if ($hascontest) {
            $actions = html_writer::link(
                new moodle_url('/mod/contester/details.php', ['a' => (int)$row->contester, 'sid' => (int)$row->id]),
                get_string('details', 'mod_contester'),
                ['class' => 'btn btn-outline-primary btn-sm me-1']
            ) . html_writer::link(
                new moodle_url('/mod/contester/show_solution.php', ['a' => (int)$row->contester, 'sid' => (int)$row->id]),
                get_string('code', 'mod_contester'),
                ['class' => 'btn btn-outline-secondary btn-sm']
            );
            $idcell = html_writer::link(
                new moodle_url('/mod/contester/details.php', ['a' => (int)$row->contester, 'sid' => (int)$row->id]),
                (string)(int)$row->id
            );
        } else {
            $actions = '—';
            $idcell = (string)(int)$row->id;
        }

        $tr = new html_table_row([
            $idcell,
            $problemcell,
            s((string)($row->langname ?? ('#' . (int)$row->lang))),
            userdate((int)$row->submitted_uts),
            $badge,
            $passedcell,
            $contestcell,
            $actions,
        ]);
        if ($hascontest && ((int)$row->contester === (int)$contester->id)) {
            $tr->attributes['data-contester-submit-id'] = (string)(int)$row->id;
            $tr->attributes['data-contester-pending'] = $ispending ? '1' : '0';
        }
        $table->data[] = $tr;
    }

    echo html_writer::table($table);
    echo $OUTPUT->paging_bar($total, $page, $perpage, new moodle_url('/mod/contester/my_solutions.php', ['a' => $contester->id, 'tha' => $thisorall]));

    if ($haspendinginthiscontest) {
        $PAGE->requires->js_call_amd('mod_contester/live_status', 'init', [(int)$cm->id, ['reloadOnFinish' => false]]);
    }
}

echo $OUTPUT->footer();
