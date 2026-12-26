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
 * Lists all contester activity instances in a course.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT); // Course ID.

$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);

require_course_login($course);

$context = context_course::instance($course->id);
$event = \mod_contester\event\course_module_instance_list_viewed::create([
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->trigger();

$strname = get_string('modulenameplural', 'mod_contester');
$PAGE->set_url('/mod/contester/index.php', ['id' => $course->id]);
$PAGE->navbar->add($strname);
$PAGE->set_title($course->shortname . ': ' . $strname);
$PAGE->set_heading($course->fullname);
$PAGE->set_pagelayout('incourse');

echo $OUTPUT->header();
echo $OUTPUT->heading($strname);

$contesters = get_all_instances_in_course('contester', $course);
if (!$contesters) {
    notice(get_string('nocontesters', 'mod_contester'), new moodle_url('/course/view.php', ['id' => $course->id]));
}

$usesections = course_format_uses_sections($course->format);

$table = new html_table();
$table->attributes['class'] = 'generaltable mod_index table table-striped table-hover';

if ($usesections) {
    $strsectionname = get_string('sectionname', 'format_' . $course->format);
    $table->head = [$strsectionname, $strname, get_string('problems', 'mod_contester')];
    $table->align = ['center', 'left', 'center'];
} else {
    $table->head = [$strname, get_string('problems', 'mod_contester')];
    $table->align = ['left', 'center'];
}

$problemcounts = $DB->get_records_sql_menu(
    'SELECT pm.contesterid, COUNT(pm.id) AS cnt
       FROM {contester_problemmap} pm
       JOIN {contester} c ON c.id = pm.contesterid
      WHERE c.course = ?
      GROUP BY pm.contesterid',
    [$course->id]
);

$modinfo = get_fast_modinfo($course);
$instances = $modinfo->instances['contester'] ?? [];
$currentsection = null;

foreach ($instances as $cm) {
    if (!$cm->uservisible) {
        continue;
    }
    $row = [];
    if ($usesections) {
        $sectionlabel = '';
        if ($cm->sectionnum !== $currentsection) {
            $sectionlabel = get_section_name($course, $cm->sectionnum);
            $currentsection = $cm->sectionnum;
        }
        $row[] = s($sectionlabel);
    }

    $attrs = $cm->visible ? [] : ['class' => 'dimmed'];
    $row[] = html_writer::link(new moodle_url('/mod/contester/view.php', ['id' => $cm->id]), $cm->get_formatted_name(), $attrs);
    $row[] = (string)(int)($problemcounts[$cm->instance] ?? 0);
    $table->data[] = $row;
}

echo html_writer::table($table);

echo $OUTPUT->footer();
