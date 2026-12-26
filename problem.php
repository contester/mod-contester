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

echo $OUTPUT->footer();
