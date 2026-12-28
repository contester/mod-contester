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
 * Previews a single problem by contester_problems.id for teachers.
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
$pid = required_param('pid', PARAM_INT); // contester_problems.id.

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);

if (!\mod_contester\local\access::can_manage_problems($context)) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$problem = $DB->get_record('contester_problems', ['id' => $pid], '*', MUST_EXIST);

$url = new moodle_url('/mod/contester/problem_preview.php', ['a' => $contester->id, 'pid' => (int)$problem->id]);
contester_page_header($cm, $course, $contester, $context, $url, $problem->name, 'problems');

$badges = [
    html_writer::span('dbid: ' . (int)$problem->dbid, 'badge bg-secondary text-white me-2'),
];
if (!empty($problem->backend_ref)) {
    $badges[] = html_writer::span(
        s((string)$problem->backend_ref . (!empty($problem->backend_revision) ? '@' . (int)$problem->backend_revision : '')),
        'badge bg-info text-dark me-2'
    );
}
if (!empty($problem->timelimit_ms)) {
    $badges[] = html_writer::span(
        s(get_string('timelimit', 'mod_contester') . ': ' . \mod_contester\local\verdict::format_time_ms((int)$problem->timelimit_ms)),
        'badge bg-light text-dark border me-2'
    );
}
if (!empty($problem->memorylimit_bytes)) {
    $badges[] = html_writer::span(
        s(get_string('memorylimit', 'mod_contester') . ': ' . \mod_contester\local\verdict::format_memory_bytes((int)$problem->memorylimit_bytes)),
        'badge bg-light text-dark border me-2'
    );
}
echo html_writer::div(implode(' ', $badges), 'mb-3');

$actions = [
    html_writer::link(
        new moodle_url('/mod/contester/problems_preview.php', ['a' => $contester->id]),
        get_string('problemlist', 'mod_contester'),
        ['class' => 'btn btn-outline-secondary btn-sm']
    ),
];
if (\mod_contester\local\access::can_edit_problems()) {
    $actions[] = html_writer::link(
        new moodle_url('/mod/contester/problem_details.php', ['a' => $contester->id, 'pid' => (int)$problem->id]),
        get_string('problemdetails', 'mod_contester'),
        ['class' => 'btn btn-primary btn-sm']
    );
    $actions[] = html_writer::link(
        new moodle_url('/mod/contester/problem_tags_details.php', ['a' => $contester->id, 'pid' => (int)$problem->id]),
        get_string('tagsdetails', 'mod_contester'),
        ['class' => 'btn btn-outline-primary btn-sm']
    );
    if (!empty($problem->backend_ref)) {
        $syncform = html_writer::start_tag('form', [
            'method' => 'post',
            'action' => (new moodle_url('/mod/contester/sync_problem.php'))->out(false),
            'class' => 'd-inline',
        ]);
        $syncform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        $syncform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);
        $syncform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'pid', 'value' => (string)(int)$problem->id]);
        $syncform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'problem_url', 'value' => (string)$problem->backend_ref]);
        $syncform .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'revision', 'value' => '0']);
        $syncform .= html_writer::tag('button', s(get_string('synclatest', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-outline-info btn-sm']);
        $syncform .= html_writer::end_tag('form');
        $actions[] = $syncform;
    }
}
echo html_writer::div(implode(' ', $actions), 'd-flex flex-wrap gap-2 mb-4');

$samples = $DB->get_records('contester_samples', ['problem_id' => (int)$problem->id], 'orderno ASC, id ASC');
echo html_writer::div(
    \mod_contester\local\statement_assets::render_problem_html($problem, array_values($samples), $context),
    'contester-statement mb-4'
);

$tags = $DB->get_records_sql(
    'SELECT t.id, t.tag
       FROM {contester_tagmap} tm
       JOIN {contester_tags} t ON t.id = tm.tagid
      WHERE tm.problemid = ?
      ORDER BY t.tag ASC',
    [(int)$problem->id]
);
if ($tags) {
    $tagbadges = array_map(
        static fn(stdClass $t): string => html_writer::span(s($t->tag), 'badge bg-light text-dark border me-1'),
        $tags
    );
    echo html_writer::div(html_writer::tag('strong', s(get_string('tags', 'mod_contester')) . ': ') . implode(' ', $tagbadges), 'mb-3');
}

$canedit = \mod_contester\local\access::can_edit_problems();
$usage = \mod_contester\local\problem_usage::get_contests_for_problem(
    (int)$problem->id,
    (int)$problem->dbid,
    $canedit,
    (int)$USER->id
);
$usagebadge = $usage['hidden_count'] > 0
    ? count($usage['visible']) . ' (+' . (int)$usage['hidden_count'] . ')'
    : (string)(int)$usage['total'];
echo html_writer::start_tag('section', ['id' => 'contester-used-in', 'class' => 'mt-4']);
echo $OUTPUT->heading(
    s(get_string('usedincontests', 'mod_contester')) . ' ' .
    html_writer::span(s($usagebadge), 'badge bg-secondary text-white fs-6'),
    4
);
echo contester_render_problem_contests_table($usage, (int)$contester->id);
echo html_writer::end_tag('section');

echo $OUTPUT->footer();
