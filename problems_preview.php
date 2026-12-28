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
 * Lists all problems with tag filters and sort toggles for teachers.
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
$sort = optional_param('sort', 0, PARAM_INT) === 1 ? 1 : 0;
$tag = optional_param('tag', 0, PARAM_INT);

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);

if (!\mod_contester\local\access::can_manage_problems($context)) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$url = new moodle_url('/mod/contester/problems_preview.php', ['a' => $contester->id, 'sort' => $sort, 'tag' => $tag]);
contester_page_header($cm, $course, $contester, $context, $url, get_string('problemspreview', 'mod_contester'), 'problems');

$tags = $DB->get_records('contester_tags', null, 'tag ASC');
$taglinks = [
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview.php', ['a' => $contester->id, 'sort' => $sort, 'tag' => 0]),
        s(get_string('alltags', 'mod_contester')),
        ['class' => $tag === 0 ? 'badge bg-primary text-white text-decoration-none me-1' : 'badge bg-light text-dark border text-decoration-none me-1']
    ),
];
foreach ($tags as $t) {
    $taglinks[] = html_writer::link(
        new moodle_url('/mod/contester/problems_preview.php', ['a' => $contester->id, 'sort' => $sort, 'tag' => (int)$t->id]),
        s($t->tag),
        ['class' => $tag === (int)$t->id ? 'badge bg-primary text-white text-decoration-none me-1' : 'badge bg-light text-dark border text-decoration-none me-1']
    );
}
echo html_writer::div(html_writer::tag('strong', s(get_string('tags', 'mod_contester')) . ': ') . implode(' ', $taglinks), 'mb-3');

$sortlinks = [
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview.php', ['a' => $contester->id, 'sort' => 0, 'tag' => $tag]),
        s(get_string('id', 'mod_contester')),
        ['class' => $sort === 0 ? 'fw-bold text-decoration-none' : '']
    ),
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview.php', ['a' => $contester->id, 'sort' => 1, 'tag' => $tag]),
        s(get_string('problemname', 'mod_contester')),
        ['class' => $sort === 1 ? 'fw-bold text-decoration-none' : '']
    ),
];
$toolbar = [
    html_writer::link(
        new moodle_url('/mod/contester/problems_details.php', ['a' => $contester->id]),
        get_string('manageproblems', 'mod_contester'),
        ['class' => 'btn btn-outline-secondary btn-sm']
    ),
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview_all.php', ['a' => $contester->id, 'sort' => $sort, 'tag' => $tag]),
        get_string('problemspreviewall', 'mod_contester'),
        ['class' => 'btn btn-outline-secondary btn-sm']
    ),
];
if (\mod_contester\local\access::can_edit_problems()) {
    $toolbar[] = html_writer::link(
        new moodle_url('/mod/contester/upload_problem_form.php', ['a' => $contester->id]),
        get_string('addoruploadtask', 'mod_contester'),
        ['class' => 'btn btn-outline-primary btn-sm']
    );
}
echo html_writer::div(
    html_writer::div(implode(' ', $toolbar), 'd-flex flex-wrap gap-2') .
    html_writer::span(s(get_string('sortby', 'mod_contester')) . ': ' . implode(' | ', $sortlinks), 'small'),
    'd-flex flex-wrap align-items-center justify-content-between gap-2 mb-3'
);

$orderby = $sort === 1 ? 'p.name ASC, p.dbid ASC' : 'p.dbid ASC, p.id ASC';
if ($tag > 0) {
    $problems = $DB->get_records_sql(
        "SELECT p.*
           FROM {contester_problems} p
           JOIN {contester_tagmap} tm ON tm.problemid = p.id
          WHERE tm.tagid = ?
          ORDER BY {$orderby}",
        [$tag]
    );
} else {
    $problems = $DB->get_records_sql("SELECT p.* FROM {contester_problems} p ORDER BY {$orderby}");
}

if (!$problems) {
    echo $OUTPUT->notification(get_string('noproblems', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
} else {
    $canedit = \mod_contester\local\access::can_edit_problems();
    $contestcounts = \mod_contester\local\problem_usage::get_contest_counts_for_problems(
        array_keys($problems),
        $canedit,
        (int)$USER->id
    );
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-hover table-sm generaltable';
    $table->head = [
        'dbid',
        get_string('problemname', 'mod_contester'),
        get_string('backend_ref', 'mod_contester'),
        get_string('contests', 'mod_contester'),
        get_string('action', 'mod_contester'),
    ];
    foreach ($problems as $p) {
        $backendcell = !empty($p->backend_ref)
            ? html_writer::span(
                s((string)$p->backend_ref . (!empty($p->backend_revision) ? '@' . (int)$p->backend_revision : '')),
                'badge bg-info text-dark'
            )
            : html_writer::span(s(get_string('legacyproblem', 'mod_contester')), 'badge bg-secondary text-white');

        $actions = [
            html_writer::link(
                new moodle_url('/mod/contester/problem_preview.php', ['a' => $contester->id, 'pid' => (int)$p->id]),
                get_string('preview')
            ),
        ];
        if ($canedit) {
            $actions[] = html_writer::link(
                new moodle_url('/mod/contester/problem_details.php', ['a' => $contester->id, 'pid' => (int)$p->id]),
                get_string('problemdetails', 'mod_contester')
            );
            $actions[] = html_writer::link(
                new moodle_url('/mod/contester/problem_tags_details.php', ['a' => $contester->id, 'pid' => (int)$p->id]),
                get_string('tagsdetails', 'mod_contester')
            );
        }

        $cnt = $contestcounts[(int)$p->id] ?? ['visible' => 0, 'hidden' => 0, 'total' => 0];
        $usageurl = new moodle_url('/mod/contester/problem_preview.php', ['a' => $contester->id, 'pid' => (int)$p->id]);
        $usageurl->set_anchor('contester-used-in');
        if ($canedit) {
            $contestscell = html_writer::link($usageurl, (string)(int)$cnt['total']);
        } else {
            $contestscell = html_writer::link($usageurl, (string)(int)$cnt['visible']);
            if ($cnt['hidden'] > 0) {
                $contestscell .= ' ' . html_writer::span('(+' . (int)$cnt['hidden'] . ')', 'text-muted small');
            }
        }

        $table->data[] = [
            (string)(int)$p->dbid,
            html_writer::link(
                new moodle_url('/mod/contester/problem_preview.php', ['a' => $contester->id, 'pid' => (int)$p->id]),
                s($p->name)
            ),
            $backendcell,
            $contestscell,
            implode(' · ', $actions),
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
