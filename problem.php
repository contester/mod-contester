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
 * Displays a problem statement within a contester activity.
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

$url = new moodle_url('/mod/contester/problem.php', ['a' => $contester->id, 'pid' => $pid]);
contester_page_header($cm, $course, $contester, $context, $url, $problem->name, 'view');

$contestproblems = array_values($DB->get_records_sql(
    'SELECT pm.id AS pm_id, p.id AS problemid, p.dbid, p.name
       FROM {contester_problemmap} pm
       JOIN {contester_problems} p ON p.id = pm.problemid
      WHERE pm.contesterid = ?
      ORDER BY pm.sortorder ASC, pm.id ASC',
    [(int)$contester->id]
));
$problemnav = \mod_contester\local\problem_order::compute_navigation($contestproblems, (int)$problem->mapid);
$navdbids = array_values(array_map(static fn(array $item): int => (int)$item['dbid'], $problemnav['items']));
$problemstatuses = \mod_contester\local\scoring::get_user_problem_statuses((int)$contester->id, (int)$USER->id, $navdbids);

if ($problemnav['total'] > 1) {
    $switcherparts = [];
    if ($problemnav['prev'] !== null) {
        $prevlabel = get_string('prevproblem', 'mod_contester') . ': ' . $problemnav['prev']['name'];
        $switcherparts[] = html_writer::link(
            new moodle_url('/mod/contester/problem.php', ['a' => (int)$contester->id, 'pid' => (int)$problemnav['prev']['pm_id']]),
            '←',
            [
                'class' => 'btn btn-sm btn-outline-secondary contester-problem-pill',
                'title' => $prevlabel,
                'aria-label' => $prevlabel,
            ]
        );
    } else {
        $switcherparts[] = html_writer::span(
            '←',
            'btn btn-sm btn-outline-secondary contester-problem-pill disabled',
            ['aria-disabled' => 'true']
        );
    }

    foreach ($problemnav['items'] as $navitem) {
        $iscurrent = ((int)$navitem['pm_id'] === (int)$problem->mapid);
        $st = $problemstatuses[(int)$navitem['dbid']] ?? null;
        if (is_array($st) && !empty($st['correct'])) {
            $btnclass = $iscurrent ? 'btn-success' : 'btn-outline-success';
            $statuslabel = (string)($st['text'] ?? \mod_contester\local\verdict::label(\mod_contester\local\verdict::ACCEPTED));
        } else if (is_array($st) && !empty($st['pending'])) {
            $btnclass = $iscurrent ? 'btn-info' : 'btn-outline-info';
            $statuslabel = \mod_contester\local\verdict::label(\mod_contester\local\verdict::QUEUED);
        } else if (is_array($st) && (!empty($st['attempted']) || !empty($st['has_attempts']))) {
            $btnclass = $iscurrent ? 'btn-danger' : 'btn-outline-danger';
            $statuslabel = !empty($st['attempted'])
                ? (string)($st['text'] ?? \mod_contester\local\verdict::label(\mod_contester\local\verdict::WRONG_ANSWER))
                : \mod_contester\local\verdict::label(\mod_contester\local\verdict::COMPILE_ERROR);
        } else {
            $btnclass = $iscurrent ? 'btn-primary' : 'btn-outline-secondary';
            $statuslabel = get_string('notsubmitted', 'mod_contester');
        }

        $pilltitle = $navitem['number'] . '. ' . $navitem['name'] . ' — ' . $statuslabel;
        $pillattrs = [
            'class' => 'btn btn-sm contester-problem-pill ' . $btnclass . ($iscurrent ? ' contester-problem-pill-current' : ''),
            'title' => $pilltitle,
            'aria-label' => $pilltitle,
        ];
        if ($iscurrent) {
            $pillattrs['aria-current'] = 'page';
        }
        $switcherparts[] = html_writer::link(
            new moodle_url('/mod/contester/problem.php', ['a' => (int)$contester->id, 'pid' => (int)$navitem['pm_id']]),
            (string)(int)$navitem['number'],
            $pillattrs
        );
    }

    if ($problemnav['next'] !== null) {
        $nextlabel = get_string('nextproblem', 'mod_contester') . ': ' . $problemnav['next']['name'];
        $switcherparts[] = html_writer::link(
            new moodle_url('/mod/contester/problem.php', ['a' => (int)$contester->id, 'pid' => (int)$problemnav['next']['pm_id']]),
            '→',
            [
                'class' => 'btn btn-sm btn-outline-secondary contester-problem-pill',
                'title' => $nextlabel,
                'aria-label' => $nextlabel,
            ]
        );
    } else {
        $switcherparts[] = html_writer::span(
            '→',
            'btn btn-sm btn-outline-secondary contester-problem-pill disabled',
            ['aria-disabled' => 'true']
        );
    }

    echo html_writer::tag(
        'nav',
        implode(' ', $switcherparts),
        [
            'class' => 'contester-problem-switcher d-flex flex-wrap align-items-center gap-1 mb-3',
            'aria-label' => get_string('problemnavigation', 'mod_contester'),
        ]
    );
}

$meta = [];
$iomethodmode = (int)$contester->iomethodmode;
$iolabels = [];
if ($iomethodmode === 0 || $iomethodmode === 2) {
    $iolabels[] = get_string('mode_file', 'mod_contester');
}
if ($iomethodmode === 1 || $iomethodmode === 2) {
    $iolabels[] = get_string('mode_console', 'mod_contester');
}
$meta[] = html_writer::span(
    s(get_string('iomethod', 'mod_contester') . ' ' . implode('; ', $iolabels)),
    'badge bg-light text-dark border me-2 mb-1'
);

if (!empty($problem->timelimit_ms)) {
    $meta[] = html_writer::span(
        s(get_string('timelimit', 'mod_contester') . ': ' . \mod_contester\local\verdict::format_time_ms((int)$problem->timelimit_ms)),
        'badge bg-secondary text-white me-2 mb-1'
    );
}
if (!empty($problem->memorylimit_bytes)) {
    $meta[] = html_writer::span(
        s(get_string('memorylimit', 'mod_contester') . ': ' . \mod_contester\local\verdict::format_memory_bytes((int)$problem->memorylimit_bytes)),
        'badge bg-secondary text-white me-2 mb-1'
    );
}

echo html_writer::div(implode(' ', $meta), 'contester-problem-meta mb-3');

$samples = $DB->get_records('contester_samples', ['problem_id' => (int)$problem->id], 'orderno ASC, id ASC');
echo html_writer::div(
    \mod_contester\local\statement_assets::render_problem_html($problem, array_values($samples), $context),
    'contester-statement mb-4'
);

$actions = [];
if (has_capability('mod/contester:submit', $context)) {
    $actions[] = html_writer::link(
        new moodle_url('/mod/contester/submit_form.php', ['a' => $contester->id, 'pid' => (int)$problem->mapid]),
        get_string('submit', 'mod_contester'),
        ['class' => 'btn btn-primary']
    );
}
$actions[] = html_writer::link(
    new moodle_url('/mod/contester/problem_solutions.php', ['a' => $contester->id, 'pid' => (int)$problem->mapid]),
    get_string('solutionlist', 'mod_contester'),
    ['class' => 'btn btn-outline-secondary']
);
if (\mod_contester\local\access::can_edit_problems()) {
    $actions[] = html_writer::link(
        new moodle_url('/mod/contester/problem_details.php', ['a' => $contester->id, 'pid' => (int)$problem->id]),
        get_string('problemdetails', 'mod_contester'),
        ['class' => 'btn btn-outline-info']
    );
    $actions[] = html_writer::link(
        new moodle_url('/mod/contester/problem_tags_details.php', ['a' => $contester->id, 'pid' => (int)$problem->id]),
        get_string('tagsdetails', 'mod_contester'),
        ['class' => 'btn btn-outline-info']
    );
}
echo html_writer::div(implode(' ', $actions), 'd-flex flex-wrap gap-2 mb-4');

$tags = $DB->get_records_sql(
    'SELECT t.id, t.tag
       FROM {contester_tagmap} tm
       JOIN {contester_tags} t ON t.id = tm.tagid
      WHERE tm.problemid = ?
      ORDER BY t.tag ASC',
    [(int)$problem->id]
);
if ($tags) {
    $tagbadges = [];
    $canmanage = \mod_contester\local\access::can_manage_problems($context);
    foreach ($tags as $tag) {
        if ($canmanage) {
            $tagbadges[] = html_writer::link(
                new moodle_url('/mod/contester/problems_preview.php', ['a' => $contester->id, 'tag' => (int)$tag->id]),
                s($tag->tag),
                ['class' => 'badge bg-light text-dark border text-decoration-none me-1']
            );
        } else {
            $tagbadges[] = html_writer::span(s($tag->tag), 'badge bg-light text-dark border me-1');
        }
    }
    echo html_writer::div(
        html_writer::tag('strong', s(get_string('tags', 'mod_contester')) . ': ') . implode(' ', $tagbadges),
        'contester-tags mb-3'
    );
}

if (\mod_contester\local\access::can_manage_problems($context) || \mod_contester\local\access::can_edit_problems()) {
    $canedit = \mod_contester\local\access::can_edit_problems();
    $usage = \mod_contester\local\problem_usage::get_contests_for_problem(
        (int)$problem->id,
        (int)$problem->dbid,
        $canedit,
        (int)$USER->id
    );
    $usagesummary = $usage['hidden_count'] > 0
        ? get_string('usedincontests_summary_hidden', 'mod_contester', (object)[
            'visible' => count($usage['visible']),
            'hidden' => (int)$usage['hidden_count'],
        ])
        : get_string('usedincontests_summary', 'mod_contester', (int)$usage['total']);
    echo html_writer::tag(
        'details',
        html_writer::tag('summary', s($usagesummary)) .
        contester_render_problem_contests_table($usage, (int)$contester->id),
        ['id' => 'contester-used-in', 'class' => 'contester-disclosure border rounded p-2 mb-3']
    );
}

if ($problemnav['total'] > 1) {
    $prevblock = $problemnav['prev'] !== null
        ? html_writer::link(
            new moodle_url('/mod/contester/problem.php', ['a' => (int)$contester->id, 'pid' => (int)$problemnav['prev']['pm_id']]),
            '← ' . s(get_string('prevproblem', 'mod_contester') . ': ' . $problemnav['prev']['name']),
            ['class' => 'btn btn-outline-secondary btn-sm contester-pager-link']
        )
        : html_writer::div('', 'contester-pager-spacer');

    $listblock = html_writer::link(
        new moodle_url('/mod/contester/view.php', ['a' => (int)$contester->id]),
        s(get_string('problemlist', 'mod_contester')),
        ['class' => 'btn btn-outline-secondary btn-sm']
    );

    $nextblock = $problemnav['next'] !== null
        ? html_writer::link(
            new moodle_url('/mod/contester/problem.php', ['a' => (int)$contester->id, 'pid' => (int)$problemnav['next']['pm_id']]),
            s(get_string('nextproblem', 'mod_contester') . ': ' . $problemnav['next']['name']) . ' →',
            ['class' => 'btn btn-outline-secondary btn-sm contester-pager-link']
        )
        : html_writer::div('', 'contester-pager-spacer');

    echo html_writer::tag(
        'nav',
        $prevblock . $listblock . $nextblock,
        [
            'class' => 'contester-problem-pager d-flex flex-wrap justify-content-between align-items-center gap-2 border-top pt-3 mt-4 mb-2',
            'aria-label' => get_string('problemnavigation', 'mod_contester'),
        ]
    );
}

echo $OUTPUT->footer();
