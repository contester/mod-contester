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
 * Form for adding, removing, and creating tags for a problem.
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

if (!\mod_contester\local\access::can_edit_problems()) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$problem = $DB->get_record('contester_problems', ['id' => $pid], '*', MUST_EXIST);

$url = new moodle_url('/mod/contester/problem_tags_details.php', ['a' => $contester->id, 'pid' => (int)$problem->id]);
contester_page_header(
    $cm,
    $course,
    $contester,
    $context,
    $url,
    get_string('tagsdetails', 'mod_contester') . ' — ' . $problem->name,
    'problems'
);

$currenttags = $DB->get_records_sql(
    'SELECT tm.id AS mapid, t.id AS tagid, t.tag
       FROM {contester_tagmap} tm
       JOIN {contester_tags} t ON t.id = tm.tagid
      WHERE tm.problemid = ?
      ORDER BY t.tag ASC',
    [(int)$problem->id]
);

$availabletags = $DB->get_records_sql(
    'SELECT t.id, t.tag
       FROM {contester_tags} t
      WHERE t.id NOT IN (
          SELECT tm.tagid FROM {contester_tagmap} tm WHERE tm.problemid = ?
      )
      ORDER BY t.tag ASC',
    [(int)$problem->id]
);

echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => (new moodle_url('/mod/contester/save_problem_tags.php'))->out(false),
    'class' => 'card card-body',
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'pid', 'value' => (string)(int)$problem->id]);

echo html_writer::tag('h4', s(get_string('deltags', 'mod_contester')), ['class' => 'h5']);
if (!$currenttags) {
    echo html_writer::tag('p', s(get_string('notags', 'mod_contester')), ['class' => 'text-muted']);
} else {
    echo html_writer::start_div('mb-3');
    foreach ($currenttags as $tag) {
        echo html_writer::div(
            html_writer::empty_tag('input', [
                'type' => 'checkbox',
                'name' => 'tagsdel[]',
                'id' => 'tagdel-' . (int)$tag->mapid,
                'value' => (string)(int)$tag->mapid,
                'class' => 'form-check-input',
            ]) . ' ' .
            html_writer::tag('label', s($tag->tag), ['for' => 'tagdel-' . (int)$tag->mapid, 'class' => 'form-check-label']),
            'form-check'
        );
    }
    echo html_writer::end_div();
}

echo html_writer::tag('h4', s(get_string('addtags', 'mod_contester')), ['class' => 'h5 mt-2']);
if (!$availabletags) {
    echo html_writer::tag('p', s(get_string('notags', 'mod_contester')), ['class' => 'text-muted']);
} else {
    echo html_writer::start_div('mb-3');
    foreach ($availabletags as $tag) {
        echo html_writer::div(
            html_writer::empty_tag('input', [
                'type' => 'checkbox',
                'name' => 'tagsadd[]',
                'id' => 'tagadd-' . (int)$tag->id,
                'value' => (string)(int)$tag->id,
                'class' => 'form-check-input',
            ]) . ' ' .
            html_writer::tag('label', s($tag->tag), ['for' => 'tagadd-' . (int)$tag->id, 'class' => 'form-check-label']),
            'form-check'
        );
    }
    echo html_writer::end_div();
}

echo html_writer::start_div('mb-3');
echo html_writer::tag('label', s(get_string('createnewtag', 'mod_contester')), ['for' => 'newtags', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'class' => 'form-control',
    'id' => 'newtags',
    'name' => 'newtags',
    'maxlength' => 255,
    'placeholder' => get_string('createnewtag_help', 'mod_contester'),
]);
echo html_writer::end_div();

echo html_writer::div(
    html_writer::tag('button', s(get_string('save', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-primary']) . ' ' .
    html_writer::link(
        new moodle_url('/mod/contester/problem_preview.php', ['a' => $contester->id, 'pid' => (int)$problem->id]),
        get_string('cancel'),
        ['class' => 'btn btn-secondary']
    )
);

echo html_writer::end_tag('form');

echo $OUTPUT->footer();
