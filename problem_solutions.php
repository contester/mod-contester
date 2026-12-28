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
 * Lists accepted solutions for a mapped problem in a contest.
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
$pid = required_param('pid', PARAM_INT); // contester_problemmap.id.

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);
$problem = \mod_contester\local\access::verify_problem_map((int)$contester->id, $pid);

$url = new moodle_url('/mod/contester/problem_solutions.php', ['a' => $contester->id, 'pid' => $pid]);
contester_page_header(
    $cm,
    $course,
    $contester,
    $context,
    $url,
    get_string('solutionlist', 'mod_contester') . ' — ' . $problem->name,
    'view'
);

echo $OUTPUT->heading(
    get_string('solutionlist', 'mod_contester') . ' ' . get_string('oftask', 'mod_contester') . ' ' . s($problem->name),
    3
);

$toolbar = [
    html_writer::link(
        new moodle_url('/mod/contester/problem.php', ['a' => $contester->id, 'pid' => (int)$problem->mapid]),
        get_string('problemstatement', 'mod_contester'),
        ['class' => 'btn btn-outline-secondary btn-sm']
    ),
];
if (!isguestuser() && \mod_contester\local\access::can_view_own_solutions($contester, $context)) {
    $myproburl = new moodle_url('/mod/contester/problem.php', [
        'a' => $contester->id,
        'pid' => (int)$problem->mapid,
        'myfilter' => 'ac',
    ]);
    $myproburl->set_anchor('contester-my-problem-solutions');
    $toolbar[] = html_writer::link(
        $myproburl,
        get_string('myproblemsolutions', 'mod_contester'),
        ['class' => 'btn btn-outline-primary btn-sm']
    );
}
if (\mod_contester\local\access::can_rejudge($context)) {
    $rejudgeform = html_writer::start_tag('form', [
        'method' => 'post',
        'action' => (new moodle_url('/mod/contester/rejudge.php'))->out(false),
        'class' => 'd-inline',
    ]);
    $rejudgeform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    $rejudgeform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);
    $rejudgeform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'scope', 'value' => 'problem']);
    $rejudgeform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'problem_dbid', 'value' => (string)(int)$problem->dbid]);
    $rejudgeform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'confirm', 'value' => '1']);
    $rejudgeform .= html_writer::tag('button', s(get_string('rejudgeproblem', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-warning btn-sm']);
    $rejudgeform .= html_writer::end_tag('form');
    $toolbar[] = $rejudgeform;
}
echo html_writer::div(implode(' ', $toolbar), 'mb-3');

$subcolumns = $DB->get_columns('contester_submits');
if (isset($subcolumns['source_size'])) {
    $sizeexpr = 'COALESCE(s.source_size, 0)';
} else if (isset($subcolumns['solution'])) {
    $sizeexpr = 'COALESCE(OCTET_LENGTH(s.solution), 0)';
} else {
    $sizeexpr = '0';
}

$testingjoin = isset($subcolumns['testing_id'])
    ? 'COALESCE(s.testing_id, (SELECT MAX(t2.id) FROM {contester_testings} t2 WHERE t2.submitid = s.id))'
    : '(SELECT MAX(t2.id) FROM {contester_testings} t2 WHERE t2.submitid = s.id)';

$sql = "SELECT s.id,
               s.student,
               {$sizeexpr} AS slen,
               t.id AS testing_id,
               l.name AS langname,
               u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename,
               MAX(res.timex) AS max_time
          FROM {contester_submits} s
          JOIN {contester_testings} t ON t.id = {$testingjoin}
          JOIN {user} u ON u.id = s.student
          LEFT JOIN {contester_languages} l ON l.id = s.lang
          LEFT JOIN {contester_results} res ON res.testingid = t.id
         WHERE s.problem = :dbid
           AND s.contester = :cid
           AND t.finish_uts IS NOT NULL
           AND t.compiled = 1
           AND t.taken > 0
           AND t.taken = t.passed
         GROUP BY s.id, s.student, {$sizeexpr}, t.id, l.name,
                  u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
         ORDER BY s.id DESC";

$solutions = $DB->get_records_sql($sql, [
    'dbid' => (int)$problem->dbid,
    'cid' => (int)$contester->id,
]);

if (!$solutions) {
    echo $OUTPUT->notification(get_string('nocorrectsolutions', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
} else {
    $canteacher = \mod_contester\local\access::can_view_teacher_artifacts($context);
    $freeview = !empty($contester->freeview);
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-hover table-sm generaltable';
    $table->head = [
        'ID',
        get_string('student', 'mod_contester'),
        get_string('prlanguage', 'mod_contester'),
        get_string('time', 'mod_contester'),
        get_string('size', 'mod_contester'),
    ];
    foreach ($solutions as $solution) {
        $cansee = $canteacher || $freeview || ((int)$solution->student === (int)$USER->id);
        $sizecell = (int)$solution->slen . ' B';
        if ($cansee) {
            $sizecell = html_writer::link(
                new moodle_url('/mod/contester/show_solution.php', ['a' => $contester->id, 'sid' => (int)$solution->id]),
                s($sizecell)
            );
        } else {
            $sizecell = s($sizecell);
        }
        $idcell = $cansee
            ? html_writer::link(
                new moodle_url('/mod/contester/details.php', ['a' => $contester->id, 'sid' => (int)$solution->id]),
                (string)(int)$solution->id
            )
            : (string)(int)$solution->id;
        $studentid = (int)$solution->student;
        $studentfullname = fullname($solution);
        $studentcell = s($studentfullname);
        if (!isguestuser() && ($canteacher || $studentid === (int)$USER->id || \mod_contester\local\access::can_edit_problems())) {
            $studentcell .= ' ' . html_writer::link(
                new moodle_url('/mod/contester/user_solutions.php', ['a' => (int)$contester->id, 'userid' => $studentid]),
                s(get_string('historylink', 'mod_contester')),
                [
                    'class' => 'contester-history-link badge bg-light text-secondary border text-decoration-none ms-1',
                    'title' => get_string('historylink_title', 'mod_contester', $studentfullname),
                ]
            );
        }
        $table->data[] = [
            $idcell,
            $studentcell,
            s((string)($solution->langname ?? '')),
            s(\mod_contester\local\verdict::format_time_ms($solution->max_time !== null ? (int)$solution->max_time : null)),
            $sizecell,
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
