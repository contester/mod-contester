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
 * Renders full statements for all (or tag-filtered) problems for teachers.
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

$url = new moodle_url('/mod/contester/problems_preview_all.php', ['a' => $contester->id, 'sort' => $sort, 'tag' => $tag]);
contester_page_header($cm, $course, $contester, $context, $url, get_string('problemspreviewall', 'mod_contester'), 'problems');

$tags = $DB->get_records('contester_tags', null, 'tag ASC');
$taglinks = [
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview_all.php', ['a' => $contester->id, 'sort' => $sort, 'tag' => 0]),
        s(get_string('alltags', 'mod_contester')),
        ['class' => $tag === 0 ? 'badge bg-primary text-white text-decoration-none me-1' : 'badge bg-light text-dark border text-decoration-none me-1']
    ),
];
foreach ($tags as $t) {
    $taglinks[] = html_writer::link(
        new moodle_url('/mod/contester/problems_preview_all.php', ['a' => $contester->id, 'sort' => $sort, 'tag' => (int)$t->id]),
        s($t->tag),
        ['class' => $tag === (int)$t->id ? 'badge bg-primary text-white text-decoration-none me-1' : 'badge bg-light text-dark border text-decoration-none me-1']
    );
}
echo html_writer::div(html_writer::tag('strong', s(get_string('tags', 'mod_contester')) . ': ') . implode(' ', $taglinks), 'mb-3');

$sortlinks = [
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview_all.php', ['a' => $contester->id, 'sort' => 0, 'tag' => $tag]),
        s(get_string('id', 'mod_contester')),
        ['class' => $sort === 0 ? 'fw-bold text-decoration-none' : '']
    ),
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview_all.php', ['a' => $contester->id, 'sort' => 1, 'tag' => $tag]),
        s(get_string('problemname', 'mod_contester')),
        ['class' => $sort === 1 ? 'fw-bold text-decoration-none' : '']
    ),
];
echo html_writer::div(
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview.php', ['a' => $contester->id, 'sort' => $sort, 'tag' => $tag]),
        get_string('problemlist', 'mod_contester'),
        ['class' => 'btn btn-outline-secondary btn-sm me-3']
    ) .
    html_writer::span(s(get_string('sortby', 'mod_contester')) . ': ' . implode(' | ', $sortlinks), 'small'),
    'mb-3'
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
    $problemids = array_map('intval', array_keys($problems));
    [$insql, $inparams] = $DB->get_in_or_equal($problemids, SQL_PARAMS_QM);

    $samplesbyprob = [];
    $allsamples = $DB->get_records_select('contester_samples', "problem_id {$insql}", $inparams, 'problem_id ASC, orderno ASC, id ASC');
    foreach ($allsamples as $sample) {
        $samplesbyprob[(int)$sample->problem_id][] = $sample;
    }

    $tagsbyprob = [];
    $alltags = $DB->get_records_sql(
        "SELECT tm.id, tm.problemid, t.tag
           FROM {contester_tagmap} tm
           JOIN {contester_tags} t ON t.id = tm.tagid
          WHERE tm.problemid {$insql}
          ORDER BY t.tag ASC",
        $inparams
    );
    foreach ($alltags as $trow) {
        $tagsbyprob[(int)$trow->problemid][] = (string)$trow->tag;
    }

    $canedit = \mod_contester\local\access::can_edit_problems();
    foreach ($problems as $problem) {
        $pid = (int)$problem->id;
        echo html_writer::start_div('card mb-4 contester-preview-card');
        echo html_writer::start_div('card-header d-flex flex-wrap justify-content-between align-items-center gap-2');
        $title = s($problem->name) . ' [' . (int)$problem->dbid . ']';
        if (!empty($problem->backend_ref)) {
            $title .= ' ' . html_writer::span(
                s((string)$problem->backend_ref . (!empty($problem->backend_revision) ? '@' . (int)$problem->backend_revision : '')),
                'badge bg-info text-dark'
            );
        }
        echo html_writer::tag('strong', $title);
        if ($canedit) {
            echo html_writer::span(
                html_writer::link(
                    new moodle_url('/mod/contester/problem_details.php', ['a' => $contester->id, 'pid' => $pid]),
                    get_string('problemdetails', 'mod_contester'),
                    ['class' => 'btn btn-outline-primary btn-sm me-1']
                ) .
                html_writer::link(
                    new moodle_url('/mod/contester/problem_tags_details.php', ['a' => $contester->id, 'pid' => $pid]),
                    get_string('tagsdetails', 'mod_contester'),
                    ['class' => 'btn btn-outline-secondary btn-sm']
                )
            );
        }
        echo html_writer::end_div();

        echo html_writer::start_div('card-body contester-statement');
        echo \mod_contester\local\statement_assets::render_problem_html($problem, $samplesbyprob[$pid] ?? [], $context);
        if (!empty($tagsbyprob[$pid])) {
            $tagbadges = array_map(
                static fn(string $t): string => html_writer::span(s($t), 'badge bg-light text-dark border me-1'),
                $tagsbyprob[$pid]
            );
            echo html_writer::div(
                html_writer::tag('strong', s(get_string('tags', 'mod_contester')) . ': ') . implode(' ', $tagbadges),
                'mt-3'
            );
        }
        echo html_writer::end_div();
        echo html_writer::end_div();
    }
}

echo $OUTPUT->footer();
