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
 * Manages mapped problems, their display order, and contest settings for a contester instance.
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

if (!\mod_contester\local\access::can_manage_problems($context)) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$url = new moodle_url('/mod/contester/problems_details.php', ['a' => $contester->id]);
contester_page_header($cm, $course, $contester, $context, $url, get_string('manageproblems', 'mod_contester'), 'problems');

$canedit = \mod_contester\local\access::can_edit_problems();
$canrejudge = \mod_contester\local\access::can_rejudge($context);

$toolbar = [
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview.php', ['a' => $contester->id]),
        get_string('problemspreview', 'mod_contester'),
        ['class' => 'btn btn-outline-secondary btn-sm']
    ),
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview_all.php', ['a' => $contester->id]),
        get_string('problemspreviewall', 'mod_contester'),
        ['class' => 'btn btn-outline-secondary btn-sm']
    ),
];
if ($canedit) {
    $toolbar[] = html_writer::link(
        new moodle_url('/mod/contester/upload_problem_form.php', ['a' => $contester->id]),
        get_string('uploadtask', 'mod_contester'),
        ['class' => 'btn btn-outline-primary btn-sm']
    );
    $toolbar[] = html_writer::link(
        new moodle_url('/mod/contester/bridge_status.php', ['a' => $contester->id]),
        get_string('bridge_status', 'mod_contester'),
        ['class' => 'btn btn-outline-info btn-sm']
    );
}
if ($canrejudge) {
    $toolbar[] = html_writer::link(
        new moodle_url('/mod/contester/rejudge.php', ['a' => $contester->id]),
        get_string('rejudge', 'mod_contester'),
        ['class' => 'btn btn-outline-warning btn-sm']
    );
}
echo html_writer::div(implode(' ', $toolbar), 'd-flex flex-wrap gap-2 mb-4');

$mapped = array_values($DB->get_records_sql(
    'SELECT p.id, p.dbid, p.name, p.backend_ref, p.backend_revision, pm.id AS pm_id, pm.sortorder
       FROM {contester_problemmap} pm
       JOIN {contester_problems} p ON p.id = pm.problemid
      WHERE pm.contesterid = ?
      ORDER BY pm.sortorder ASC, pm.id ASC',
    [$contester->id]
));

$available = $DB->get_records_sql(
    'SELECT p.id, p.dbid, p.name, p.backend_ref
       FROM {contester_problems} p
      WHERE p.id NOT IN (
          SELECT pm.problemid FROM {contester_problemmap} pm WHERE pm.contesterid = ?
      )
      ORDER BY p.dbid ASC, p.name ASC',
    [$contester->id]
);

echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => (new moodle_url('/mod/contester/save_problems.php'))->out(false),
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);

echo $OUTPUT->heading(get_string('problemstodelete', 'mod_contester'), 4);
if (!$mapped) {
    echo $OUTPUT->notification(get_string('noproblems', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
} else {
    $tbodyid = 'contester-mapped-problems-body';
    $statusid = 'contester-order-status';
    $liveid = 'contester-order-live';

    echo html_writer::div(
        html_writer::span(s(get_string('reorder_hint', 'mod_contester')), 'small text-muted') .
        html_writer::span('', 'small text-muted ms-auto', ['id' => $statusid, 'role' => 'status', 'aria-live' => 'polite']),
        'd-flex flex-wrap align-items-center gap-2 mb-2'
    );
    echo html_writer::div('', 'contester-sr-status', ['id' => $liveid, 'role' => 'status', 'aria-live' => 'polite']);

    echo html_writer::start_div('table-responsive mb-4');
    echo html_writer::start_tag('table', [
        'class' => 'table table-striped table-bordered table-sm generaltable contester-problems-order-table mb-0',
    ]);
    echo html_writer::start_tag('thead');
    echo html_writer::tag(
        'tr',
        html_writer::tag('th', s(get_string('order', 'mod_contester')), ['scope' => 'col', 'class' => 'text-nowrap']) .
        html_writer::tag('th', s(get_string('remove', 'mod_contester')), ['scope' => 'col', 'class' => 'text-center']) .
        html_writer::tag('th', 'dbid', ['scope' => 'col']) .
        html_writer::tag('th', s(get_string('name', 'mod_contester')), ['scope' => 'col']) .
        html_writer::tag('th', s(get_string('backend_ref', 'mod_contester')), ['scope' => 'col']) .
        html_writer::tag('th', s(get_string('action', 'mod_contester')), ['scope' => 'col'])
    );
    echo html_writer::end_tag('thead');

    echo html_writer::start_tag('tbody', [
        'id' => $tbodyid,
        'data-cmid' => (string)(int)$cm->id,
    ]);

    $total = count($mapped);
    foreach ($mapped as $idx => $p) {
        $pm = (int)$p->pm_id;
        $pos = $idx + 1;
        $links = [
            html_writer::link(
                new moodle_url('/mod/contester/problem_preview.php', ['a' => $contester->id, 'pid' => (int)$p->id]),
                get_string('preview')
            ),
        ];
        if ($canedit) {
            $links[] = html_writer::link(
                new moodle_url('/mod/contester/problem_details.php', ['a' => $contester->id, 'pid' => (int)$p->id]),
                get_string('problemdetails', 'mod_contester')
            );
            $links[] = html_writer::link(
                new moodle_url('/mod/contester/problem_tags_details.php', ['a' => $contester->id, 'pid' => (int)$p->id]),
                get_string('tagsdetails', 'mod_contester')
            );
        }
        if ($canrejudge) {
            $links[] = html_writer::link(
                new moodle_url('/mod/contester/rejudge.php', ['a' => $contester->id, 'pid' => $pm]),
                get_string('rejudge', 'mod_contester')
            );
        }
        $backendcell = !empty($p->backend_ref)
            ? html_writer::span(
                s((string)$p->backend_ref . (!empty($p->backend_revision) ? '@' . (int)$p->backend_revision : '')),
                'badge bg-info text-dark'
            )
            : html_writer::span(s(get_string('legacyproblem', 'mod_contester')), 'badge bg-secondary text-white');

        $handlelabel = get_string('reorder_handle_label', 'mod_contester', $p->name);
        $uplabel = get_string('reorder_move_up', 'mod_contester', $p->name);
        $downlabel = get_string('reorder_move_down', 'mod_contester', $p->name);

        $upattrs = [
            'type' => 'submit',
            'name' => 'move_up',
            'value' => (string)$pm,
            'class' => 'btn btn-outline-secondary btn-sm contester-move-up',
            'aria-label' => $uplabel,
            'title' => $uplabel,
        ];
        if ($idx === 0) {
            $upattrs['disabled'] = 'disabled';
        }
        $downattrs = [
            'type' => 'submit',
            'name' => 'move_down',
            'value' => (string)$pm,
            'class' => 'btn btn-outline-secondary btn-sm contester-move-down',
            'aria-label' => $downlabel,
            'title' => $downlabel,
        ];
        if ($idx === $total - 1) {
            $downattrs['disabled'] = 'disabled';
        }

        $ordercontrols = html_writer::div(
            html_writer::tag('button', '⋮⋮', [
                'type' => 'button',
                'class' => 'btn btn-sm btn-link contester-drag-handle',
                'aria-label' => $handlelabel,
                'aria-pressed' => 'false',
                'title' => $handlelabel,
            ]) .
            html_writer::span((string)$pos, 'contester-problem-pos badge bg-light text-dark border') .
            html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'probsorder[]', 'value' => (string)$pm]) .
            html_writer::tag('button', '↑', $upattrs) .
            html_writer::tag('button', '↓', $downattrs),
            'contester-order-controls'
        );

        echo html_writer::start_tag('tr', [
            'class' => 'contester-problem-row',
            'data-mapid' => (string)$pm,
            'data-problem-name' => (string)$p->name,
        ]);
        echo html_writer::tag('td', $ordercontrols, ['class' => 'text-nowrap']);
        echo html_writer::tag(
            'td',
            html_writer::empty_tag('input', [
                'type' => 'checkbox',
                'name' => 'probsdel[]',
                'value' => (string)(int)$p->id,
                'class' => 'form-check-input',
            ]),
            ['class' => 'text-center']
        );
        echo html_writer::tag('td', (string)(int)$p->dbid);
        echo html_writer::tag('td', s($p->name));
        echo html_writer::tag('td', $backendcell);
        echo html_writer::tag('td', implode(' · ', $links));
        echo html_writer::end_tag('tr');
    }

    echo html_writer::end_tag('tbody');
    echo html_writer::end_tag('table');
    echo html_writer::end_div();

    $PAGE->requires->js_call_amd('mod_contester/problem_reorder', 'init', [
        $tbodyid,
        $statusid,
        $liveid,
        (int)$cm->id,
        [
            'saving' => get_string('reorder_saving', 'mod_contester'),
            'saved' => get_string('reorder_saved', 'mod_contester'),
            'failed' => get_string('reorder_failed', 'mod_contester'),
            'moved' => get_string('reorder_moved_status', 'mod_contester'),
            'grabbed' => get_string('reorder_grabbed_status', 'mod_contester'),
            'dropped' => get_string('reorder_dropped_status', 'mod_contester'),
            'cancelled' => get_string('reorder_cancelled_status', 'mod_contester'),
        ],
    ]);
}

echo $OUTPUT->heading(get_string('availableproblems', 'mod_contester'), 4);
if (!$available) {
    echo html_writer::tag('p', s(get_string('noproblems', 'mod_contester')), ['class' => 'text-muted']);
} else {
    echo html_writer::start_div('contester-checklist border rounded p-2 mb-4');
    foreach ($available as $p) {
        $badge = !empty($p->backend_ref)
            ? ' ' . html_writer::span(s((string)$p->backend_ref), 'badge bg-info text-dark')
            : '';
        echo html_writer::div(
            html_writer::empty_tag('input', [
                'type' => 'checkbox',
                'name' => 'probsadd[]',
                'id' => 'probadd-' . (int)$p->id,
                'value' => (string)(int)$p->id,
                'class' => 'form-check-input',
            ]) . ' ' .
            html_writer::tag('label', s('[' . (int)$p->dbid . '] ' . $p->name), ['for' => 'probadd-' . (int)$p->id, 'class' => 'form-check-label']) .
            $badge,
            'form-check'
        );
    }
    echo html_writer::end_div();
}

echo $OUTPUT->heading(get_string('contestsettings', 'mod_contester'), 4);
echo html_writer::start_div('card card-body mb-4');

$checks = [
    'freeview' => ['label' => get_string('viewable', 'mod_contester'), 'val' => !empty($contester->freeview)],
    'viewown' => ['label' => get_string('viewown', 'mod_contester'), 'val' => !empty($contester->viewown)],
    'show_checker_msg' => ['label' => get_string('show_checker_msg', 'mod_contester'), 'val' => !empty($contester->show_checker_msg)],
];
foreach ($checks as $name => $cfg) {
    $attrs = ['type' => 'checkbox', 'class' => 'form-check-input', 'id' => 'setting-' . $name, 'name' => $name, 'value' => '1'];
    if ($cfg['val']) {
        $attrs['checked'] = 'checked';
    }
    echo html_writer::div(
        html_writer::empty_tag('input', $attrs) . ' ' .
        html_writer::tag('label', s($cfg['label']), ['class' => 'form-check-label', 'for' => 'setting-' . $name]),
        'form-check mb-2'
    );
}

echo html_writer::start_div('row g-3 mt-1');
echo html_writer::start_div('col-md-6');
echo html_writer::tag('label', s(get_string('iomethod', 'mod_contester')), ['class' => 'form-label', 'for' => 'iomodeselect']);
echo html_writer::start_tag('select', ['name' => 'iomethodmode', 'id' => 'iomodeselect', 'class' => 'form-select']);
foreach ([0 => 'mode_file', 1 => 'mode_console', 2 => 'mode_both'] as $val => $key) {
    $attrs = ['value' => (string)$val];
    if ((int)$contester->iomethodmode === $val) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s(get_string($key, 'mod_contester')), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-md-6');
echo html_writer::tag('label', s(get_string('grademode', 'mod_contester')), ['class' => 'form-label', 'for' => 'grademodeselect']);
echo html_writer::start_tag('select', ['name' => 'grademode', 'id' => 'grademodeselect', 'class' => 'form-select']);
$grademodes = [
    \mod_contester\local\scoring::GRADEMODE_ATTEMPT_DECAY => get_string('grademode_attempt_decay', 'mod_contester'),
    \mod_contester\local\scoring::GRADEMODE_SOLVED_COUNT => get_string('grademode_solved_count', 'mod_contester'),
    \mod_contester\local\scoring::GRADEMODE_BEST_RATIO => get_string('grademode_best_ratio', 'mod_contester'),
];
$currentgrademode = isset($contester->grademode) ? (int)$contester->grademode : \mod_contester\local\scoring::GRADEMODE_ATTEMPT_DECAY;
foreach ($grademodes as $val => $label) {
    $attrs = ['value' => (string)$val];
    if ($currentgrademode === $val) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($label), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::end_div();

echo html_writer::tag('button', s(get_string('save', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
