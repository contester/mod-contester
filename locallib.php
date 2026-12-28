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
 * Shared UI helpers for mod_contester entry-point pages.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Renders Bootstrap 5 navigation tabs for a contester activity.
 *
 * @param stdClass $contester Contester record.
 * @param context_module $context Module context.
 * @param string $active Active tab key.
 * @return string HTML markup for nav-tabs.
 */
function contester_render_nav(stdClass $contester, context_module $context, string $active): string {
    $a = (int)$contester->id;
    $items = [
        [
            'key' => 'view',
            'label' => get_string('problemlist', 'mod_contester'),
            'url' => new moodle_url('/mod/contester/view.php', ['a' => $a]),
            'visible' => has_capability('mod/contester:view', $context),
        ],
        [
            'key' => 'submit',
            'label' => get_string('submit', 'mod_contester'),
            'url' => new moodle_url('/mod/contester/submit_form.php', ['a' => $a]),
            'visible' => has_capability('mod/contester:submit', $context),
        ],
        [
            'key' => 'mysolutions',
            'label' => get_string('mysolutions', 'mod_contester'),
            'url' => new moodle_url('/mod/contester/my_solutions.php', ['a' => $a]),
            'visible' => \mod_contester\local\access::can_view_own_solutions($contester, $context),
        ],
        [
            'key' => 'journal',
            'label' => get_string('journal', 'mod_contester'),
            'url' => new moodle_url('/mod/contester/journal.php', ['a' => $a]),
            'visible' => has_capability('mod/contester:view', $context),
        ],
        [
            'key' => 'problems',
            'label' => get_string('nav_problems', 'mod_contester'),
            'url' => new moodle_url('/mod/contester/problems_details.php', ['a' => $a]),
            'visible' => \mod_contester\local\access::can_manage_problems($context),
        ],
        [
            'key' => 'rejudge',
            'label' => get_string('nav_rejudge', 'mod_contester'),
            'url' => new moodle_url('/mod/contester/rejudge.php', ['a' => $a]),
            'visible' => \mod_contester\local\access::can_rejudge($context),
        ],
        [
            'key' => 'bridge',
            'label' => get_string('bridge_status', 'mod_contester'),
            'url' => new moodle_url('/mod/contester/bridge_status.php', ['a' => $a]),
            'visible' => \mod_contester\local\access::can_edit_problems(),
        ],
    ];

    $lis = '';
    foreach ($items as $item) {
        if (!$item['visible']) {
            continue;
        }
        $isactive = ($item['key'] === $active);
        $attrs = [
            'class' => 'nav-link' . ($isactive ? ' active' : ''),
            'href' => $item['url']->out(false),
        ];
        if ($isactive) {
            $attrs['aria-current'] = 'page';
        }
        $link = html_writer::tag('a', s($item['label']), $attrs);
        $lis .= html_writer::tag('li', $link, ['class' => 'nav-item']);
    }

    return html_writer::tag('ul', $lis, ['class' => 'nav nav-tabs mb-3 contester-nav']);
}

/**
 * Sets up $PAGE and prints the Moodle header plus activity navigation tabs.
 *
 * @param stdClass $cm Course module record.
 * @param stdClass $course Course record.
 * @param stdClass $contester Contester record.
 * @param context_module $context Module context.
 * @param moodle_url $url Canonical page URL.
 * @param string $title Page title.
 * @param string $active Active tab key.
 * @return void
 */
function contester_page_header(
    stdClass $cm,
    stdClass $course,
    stdClass $contester,
    context_module $context,
    moodle_url $url,
    string $title,
    string $active
): void {
    global $OUTPUT, $PAGE;

    $PAGE->set_url($url);
    $PAGE->set_context($context);
    $PAGE->set_cm($cm, $course, $contester);
    $PAGE->set_title($course->shortname . ': ' . $title);
    $PAGE->set_heading($course->fullname);

    echo $OUTPUT->header();
    echo contester_render_nav($contester, $context, $active);
}

/**
 * Renders the table of contests using a problem, respecting hidden-contest counts.
 *
 * @param array{visible: array<int, stdClass>, hidden_count: int, total: int} $usage Result of problem_usage::get_contests_for_problem().
 * @param int $currentcontesterid Optional active contester.id to highlight.
 * @return string HTML markup.
 */
function contester_render_problem_contests_table(array $usage, int $currentcontesterid = 0): string {
    $visible = is_array($usage['visible'] ?? null) ? $usage['visible'] : [];
    $hiddencount = (int)($usage['hidden_count'] ?? 0);

    if (empty($visible) && $hiddencount === 0) {
        return html_writer::tag('p', s(get_string('usedin_none', 'mod_contester')), ['class' => 'text-muted mb-0']);
    }

    $html = '';
    if (!empty($visible)) {
        $table = new html_table();
        $table->attributes['class'] = 'table table-striped table-hover table-sm generaltable mb-2';
        $table->head = [
            get_string('course'),
            get_string('modulename', 'mod_contester'),
            get_string('submissionscount', 'mod_contester'),
            get_string('action', 'mod_contester'),
        ];
        $table->align = ['left', 'left', 'center', 'left'];

        foreach ($visible as $row) {
            $cid = (int)$row->contesterid;
            $coursecell = html_writer::link(
                new moodle_url('/course/view.php', ['id' => (int)$row->courseid]),
                s((string)$row->coursefullname)
            );
            if (empty($row->coursevisible)) {
                $coursecell .= ' ' . html_writer::span(
                    s(get_string('hiddenlabel', 'mod_contester')),
                    'badge bg-secondary text-white'
                );
            }

            $contestcell = html_writer::link(
                new moodle_url('/mod/contester/view.php', ['a' => $cid]),
                s((string)$row->contestername)
            );
            if ($currentcontesterid > 0 && $cid === $currentcontesterid) {
                $contestcell .= ' ' . html_writer::span(
                    s(get_string('thiscontester', 'mod_contester')),
                    'badge bg-primary text-white'
                );
            }
            if (empty($row->cmvisible)) {
                $contestcell .= ' ' . html_writer::span(
                    s(get_string('hiddenlabel', 'mod_contester')),
                    'badge bg-secondary text-white'
                );
            }

            $actions = [
                html_writer::link(
                    new moodle_url('/mod/contester/problem.php', ['a' => $cid, 'pid' => (int)$row->pm_id]),
                    get_string('openproblem', 'mod_contester'),
                    ['class' => 'btn btn-outline-primary btn-sm']
                ),
                html_writer::link(
                    new moodle_url('/mod/contester/problems_details.php', ['a' => $cid]),
                    get_string('nav_problems', 'mod_contester'),
                    ['class' => 'btn btn-outline-secondary btn-sm']
                ),
            ];

            $table->data[] = [
                $coursecell,
                $contestcell,
                (string)(int)($row->submit_count ?? 0),
                implode(' ', $actions),
            ];
        }

        $html .= html_writer::div(html_writer::table($table), 'table-responsive');
    }

    if ($hiddencount > 0) {
        $html .= html_writer::tag(
            'p',
            s(get_string('usedin_more_hidden', 'mod_contester', $hiddencount)),
            ['class' => 'text-muted small mb-0']
        );
    }

    return $html;
}
