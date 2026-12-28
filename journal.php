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
 * Displays the contest scoreboard/journal with batched scoring queries and sorting.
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
$groupraw = optional_param('group', '0', PARAM_ALPHANUM);
$datetimefrom = trim(optional_param('datetime_from', '', PARAM_TEXT));
$datetimeto = trim(optional_param('datetime_to', '', PARAM_TEXT));
$sortraw = optional_param('sort', 'name', PARAM_ALPHA);
$dirraw = optional_param('dir', '', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHANUMEXT);

$sort = in_array($sortraw, ['name', 'solved', 'points'], true) ? $sortraw : 'name';
$dir = in_array($dirraw, ['asc', 'desc'], true) ? $dirraw : ($sort === 'name' ? 'asc' : 'desc');
$ariasort = ($dir === 'desc') ? 'descending' : 'ascending';

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);

$groupid = ($groupraw === 'none' || $groupraw === '') ? 0 : max(0, (int)$groupraw);
$canteacher = \mod_contester\local\access::can_view_teacher_artifacts($context);
$canrejudge = \mod_contester\local\access::can_rejudge($context);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $action === 'recalc_grades') {
    if (!$canrejudge && !$canteacher) {
        throw new \moodle_exception('accessdenied', 'mod_contester');
    }
    require_sesskey();
    \mod_contester\local\scoring::update_grades($contester, 0, true);
    redirect(
        new moodle_url('/mod/contester/journal.php', [
            'a' => (int)$contester->id,
            'group' => $groupid,
            'datetime_from' => $datetimefrom,
            'datetime_to' => $datetimeto,
            'sort' => $sort,
            'dir' => $dir,
        ]),
        get_string('gradesrecalculated', 'mod_contester'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$url = new moodle_url('/mod/contester/journal.php', [
    'a' => (int)$contester->id,
    'group' => $groupid,
    'datetime_from' => $datetimefrom,
    'datetime_to' => $datetimeto,
    'sort' => $sort,
    'dir' => $dir,
]);
contester_page_header($cm, $course, $contester, $context, $url, get_string('journal', 'mod_contester'), 'journal');

$tz = \core_date::get_user_timezone_object();
$datewarning = null;

if ($datetimeto !== '') {
    try {
        $dtto = new DateTimeImmutable($datetimeto, $tz);
    } catch (Exception $e) {
        $dtto = (new DateTimeImmutable('now', $tz))->modify('+1 hour');
        $datewarning = get_string('invaliddate', 'mod_contester');
    }
} else {
    $dtto = (new DateTimeImmutable('now', $tz))->modify('+1 hour');
}

if ($datetimefrom !== '') {
    try {
        $dtfrom = new DateTimeImmutable($datetimefrom, $tz);
    } catch (Exception $e) {
        $dtfrom = $dtto->modify('-2 years');
        $datewarning = get_string('invaliddate', 'mod_contester');
    }
} else {
    $dtfrom = $dtto->modify('-2 years');
}

$fromuts = $dtfrom->getTimestamp();
$touts = $dtto->getTimestamp();

if ($datewarning !== null) {
    echo $OUTPUT->notification(s($datewarning), \core\output\notification::NOTIFY_WARNING);
}

$groups = groups_get_all_groups($course->id);

echo html_writer::start_tag('form', [
    'method' => 'get',
    'action' => (new moodle_url('/mod/contester/journal.php'))->out(false),
    'class' => 'card card-body mb-3',
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);
echo html_writer::start_div('row g-2 align-items-end');

echo html_writer::start_div('col-lg-3 col-md-6');
echo html_writer::tag('label', s(get_string('group', 'mod_contester')), ['for' => 'journal-group', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'group', 'id' => 'journal-group', 'class' => 'form-select']);
echo html_writer::tag('option', '---', ['value' => '0'] + ($groupid === 0 ? ['selected' => 'selected'] : []));
foreach ($groups as $grp) {
    $attrs = ['value' => (string)(int)$grp->id];
    if ($groupid === (int)$grp->id) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($grp->name), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-lg-3 col-md-6');
echo html_writer::tag('label', s(get_string('datefrom', 'mod_contester')), ['for' => 'datetime_from', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'datetime-local',
    'id' => 'datetime_from',
    'name' => 'datetime_from',
    'class' => 'form-control',
    'value' => $datetimefrom,
]);
echo html_writer::end_div();

echo html_writer::start_div('col-lg-3 col-md-6');
echo html_writer::tag('label', s(get_string('to', 'mod_contester')), ['for' => 'datetime_to', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'datetime-local',
    'id' => 'datetime_to',
    'name' => 'datetime_to',
    'class' => 'form-control',
    'value' => $datetimeto,
]);
echo html_writer::end_div();

echo html_writer::start_div('col-lg-3 col-md-6');
echo html_writer::tag('label', s(get_string('sortby', 'mod_contester')), ['for' => 'journal-sort', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'sort', 'id' => 'journal-sort', 'class' => 'form-select']);
$sortoptions = [
    'name' => get_string('sort_name', 'mod_contester'),
    'solved' => get_string('sort_solved', 'mod_contester'),
    'points' => get_string('sort_points', 'mod_contester'),
];
foreach ($sortoptions as $val => $label) {
    $attrs = ['value' => $val];
    if ($sort === $val) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($label), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-12 mt-2');
echo html_writer::tag('button', s(get_string('find', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_tag('form');

if ($canrejudge || $canteacher) {
    $tbuttons = [];
    if ($canrejudge) {
        $rjform = html_writer::start_tag('form', [
            'method' => 'post',
            'action' => (new moodle_url('/mod/contester/rejudge.php'))->out(false),
            'class' => 'd-inline',
        ]);
        $rjform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        $rjform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);
        $rjform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'scope', 'value' => 'contest']);
        $rjform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'confirm', 'value' => '1']);
        $rjform .= html_writer::tag('button', s(get_string('rejudgecontest', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-warning btn-sm']);
        $rjform .= html_writer::end_tag('form');
        $tbuttons[] = $rjform;
    }

    $rcform = html_writer::start_tag('form', [
        'method' => 'post',
        'action' => (new moodle_url('/mod/contester/journal.php'))->out(false),
        'class' => 'd-inline',
        'id' => 'contester-recalc-form',
    ]);
    $rcform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    $rcform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);
    $rcform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'group', 'value' => (string)$groupid]);
    $rcform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'datetime_from', 'value' => $datetimefrom]);
    $rcform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'datetime_to', 'value' => $datetimeto]);
    $rcform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sort', 'value' => $sort, 'id' => 'recalc-sort']);
    $rcform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'dir', 'value' => $dir, 'id' => 'recalc-dir']);
    $rcform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'recalc_grades']);
    $rcform .= html_writer::tag('button', s(get_string('recalcgrades', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-outline-secondary btn-sm']);
    $rcform .= html_writer::end_tag('form');
    $tbuttons[] = $rcform;

    echo html_writer::div(implode(' ', $tbuttons), 'd-flex flex-wrap gap-2 mb-3');
}

$problems = $DB->get_records_sql(
    'SELECT p.id, pm.id AS pm_id, p.dbid, p.name
       FROM {contester_problemmap} pm
       JOIN {contester_problems} p ON p.id = pm.problemid
      WHERE pm.contesterid = ?
      ORDER BY pm.sortorder ASC, pm.id ASC',
    [(int)$contester->id]
);
$problemslist = array_values($problems);

$journal = \mod_contester\local\scoring::get_contest_journal($contester, $problemslist, $groupid, $fromuts, $touts);
$journal = \mod_contester\local\scoring::sort_journal_entries($journal, $sort, $dir);

if (!$journal) {
    echo $OUTPUT->notification(get_string('nosolutions', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
} else {
    $tableid = 'contester-journal-table';
    $captionid = 'contester-journal-caption';
    $statusid = 'contester-journal-status';
    $sortabledesc = get_string('sortable_column', 'mod_contester');

    $rendersortheader = static function (
        string $key,
        string $label,
        string $type,
        string $defaultdir
    ) use ($tableid, $sort, $ariasort, $sortabledesc): string {
        $thattrs = [
            'scope' => 'col',
            'data-sort-key' => $key,
            'data-type' => $type,
            'data-default-dir' => $defaultdir,
        ];
        if ($sort === $key) {
            $thattrs['aria-sort'] = $ariasort;
        }
        $btn = html_writer::tag(
            'button',
            s($label) . ' ' . html_writer::span('', 'contester-sort-icon', ['aria-hidden' => 'true']),
            [
                'type' => 'button',
                'class' => 'contester-sort-btn',
                'commandfor' => $tableid,
                'command' => '--sort',
                'aria-description' => $sortabledesc,
            ]
        );
        return html_writer::tag('th', $btn, $thattrs);
    };

    echo html_writer::div('', 'contester-sr-status', ['id' => $statusid, 'role' => 'status']);
    echo html_writer::start_div('table-responsive', [
        'role' => 'region',
        'aria-labelledby' => $captionid,
        'tabindex' => '0',
    ]);
    echo html_writer::start_tag('table', [
        'id' => $tableid,
        'class' => 'table table-bordered table-striped table-sm generaltable contester-journal',
    ]);
    echo html_writer::tag(
        'caption',
        s($contester->name . ' — ' . get_string('journal', 'mod_contester')),
        ['id' => $captionid, 'class' => 'visually-hidden']
    );

    echo html_writer::start_tag('thead');
    echo html_writer::start_tag('tr');
    echo $rendersortheader('name', get_string('student', 'mod_contester'), 'text', 'ascending');
    foreach ($problemslist as $pr) {
        echo html_writer::tag(
            'th',
            html_writer::link(
                new moodle_url('/mod/contester/problem.php', ['a' => (int)$contester->id, 'pid' => (int)$pr->pm_id]),
                s($pr->name)
            ),
            ['scope' => 'col']
        );
    }
    echo $rendersortheader('solved', get_string('totalsolved', 'mod_contester'), 'number', 'descending');
    echo $rendersortheader('points', get_string('totalpoints', 'mod_contester'), 'number', 'descending');
    echo html_writer::end_tag('tr');
    echo html_writer::end_tag('thead');

    echo html_writer::start_tag('tbody');
    $currentuid = (int)$USER->id;
    foreach ($journal as $uid => $entry) {
        $userobj = $entry['user'];
        $studentid = (int)$uid;
        $studentfullname = fullname($userobj);
        $sortname = trim(((string)($userobj->lastname ?? '')) . ' ' . ((string)($userobj->firstname ?? '')));
        if ($sortname === '') {
            $sortname = $studentfullname;
        }
        $solved = (int)($entry['solved'] ?? 0);
        $pts = (float)($entry['total_points'] ?? 0.0);
        $ptsformatted = number_format($pts, 2, '.', '');

        echo html_writer::start_tag('tr', [
            'data-sort-name' => $sortname,
            'data-sort-solved' => (string)$solved,
            'data-sort-points' => $ptsformatted,
            'data-sort-uid' => (string)$studentid,
        ]);

        $studentcell = html_writer::link(
            new moodle_url('/user/view.php', ['id' => $studentid, 'course' => (int)$course->id]),
            s($studentfullname)
        );
        if (!isguestuser() && ($canteacher || $studentid === $currentuid || \mod_contester\local\access::can_edit_problems())) {
            $studentcell .= ' ' . html_writer::link(
                new moodle_url('/mod/contester/user_solutions.php', ['a' => (int)$contester->id, 'userid' => $studentid]),
                s(get_string('historylink', 'mod_contester')),
                [
                    'class' => 'contester-history-link badge bg-light text-secondary border text-decoration-none ms-1',
                    'title' => get_string('historylink_title', 'mod_contester', $studentfullname),
                ]
            );
        }
        echo html_writer::tag('td', $studentcell, ['data-value' => $sortname]);

        $perproblem = is_array($entry['problems'] ?? null) ? $entry['problems'] : [];
        $cansee = $canteacher || !empty($contester->freeview) || ($studentid === $currentuid);
        foreach ($problemslist as $pr) {
            $dbid = (int)$pr->dbid;
            $agg = $perproblem[$dbid] ?? null;
            $cellcontent = '—';
            $cellattrs = [];
            if (is_array($agg)) {
                $display = (string)($agg['text'] ?? '');
                $submitid = (int)($agg['sid'] ?? 0);
                if (!empty($agg['pending']) && $display === '') {
                    $display = '…';
                } else if (!empty($agg['has_attempts']) && $display === '') {
                    $display = 'CE';
                }
                if ($display !== '') {
                    $cellcontent = ($cansee && $submitid > 0)
                        ? html_writer::link(
                            new moodle_url('/mod/contester/details.php', ['a' => (int)$contester->id, 'sid' => $submitid]),
                            s($display)
                        )
                        : s($display);
                    if (!empty($agg['correct'])) {
                        $cellattrs['class'] = 'table-success fw-bold';
                    } else if (!empty($agg['attempted'])) {
                        $cellattrs['class'] = 'table-danger';
                    } else if (!empty($agg['pending'])) {
                        $cellattrs['class'] = 'table-info';
                    } else if (!empty($agg['has_attempts'])) {
                        $cellattrs['class'] = 'table-warning';
                    }
                }
            }
            echo html_writer::tag('td', $cellcontent, $cellattrs);
        }

        echo html_writer::tag('td', (string)$solved, ['data-value' => (string)$solved]);
        echo html_writer::tag('td', $ptsformatted, ['data-value' => $ptsformatted]);
        echo html_writer::end_tag('tr');
    }
    echo html_writer::end_tag('tbody');
    echo html_writer::end_tag('table');
    echo html_writer::end_div();

    $PAGE->requires->js_call_amd('mod_contester/journal_sort', 'init', [
        $tableid,
        $statusid,
        'journal-sort',
        get_string('sorted_status', 'mod_contester'),
    ]);
}

echo $OUTPUT->footer();
