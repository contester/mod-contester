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
 * Displays a particular instance of mod_contester and its mapped problems.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/locallib.php');

$id = optional_param('id', 0, PARAM_INT); // Course module ID, or...
$a = optional_param('a', 0, PARAM_INT);   // ...contester instance ID.

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);

$event = \mod_contester\event\course_module_viewed::create([
    'objectid' => (int)$contester->id,
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('contester', $contester);
$event->trigger();

$url = new moodle_url('/mod/contester/view.php', ['id' => (int)$cm->id]);
contester_page_header($cm, $course, $contester, $context, $url, $contester->name, 'view');

if (!empty($contester->intro)) {
    echo $OUTPUT->box(
        format_module_intro('contester', $contester, $cm->id),
        'generalbox mod_introbox mb-3',
        'contesterintro'
    );
}

$problems = $DB->get_records_sql(
    'SELECT pm.id AS pm_id, p.id AS problemid, p.dbid, p.name, p.timelimit_ms, p.memorylimit_bytes
       FROM {contester_problemmap} pm
       JOIN {contester_problems} p ON p.id = pm.problemid
      WHERE pm.contesterid = ?
      ORDER BY pm.sortorder ASC, pm.id ASC',
    [(int)$contester->id]
);

if (!$problems) {
    echo $OUTPUT->notification(get_string('noproblems', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
} else {
    $dbids = array_values(array_map(static fn(stdClass $p): int => (int)$p->dbid, $problems));
    $statuses = \mod_contester\local\scoring::get_user_problem_statuses((int)$contester->id, (int)$USER->id, $dbids);
    $cansubmit = has_capability('mod/contester:submit', $context);

    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-hover generaltable';
    $table->head = [
        get_string('number', 'mod_contester'),
        get_string('name', 'mod_contester'),
        get_string('status', 'mod_contester'),
        get_string('action', 'mod_contester'),
    ];
    $table->align = ['center', 'left', 'center', 'center'];

    $i = 1;
    foreach ($problems as $problem) {
        $dbid = (int)$problem->dbid;
        $st = $statuses[$dbid] ?? null;

        if (is_array($st)) {
            $sid = (int)($st['sid'] ?? 0);
            if (!empty($st['pending'])) {
                $statuscell = html_writer::span(
                    s(\mod_contester\local\verdict::label(\mod_contester\local\verdict::QUEUED)),
                    \mod_contester\local\verdict::badge_class(\mod_contester\local\verdict::QUEUED)
                );
            } else if (!empty($st['correct'])) {
                $statuscell = html_writer::span(
                    s((string)($st['text'] ?? '+')),
                    \mod_contester\local\verdict::badge_class(\mod_contester\local\verdict::ACCEPTED)
                );
            } else if (!empty($st['attempted'])) {
                $statuscell = html_writer::span(
                    s((string)($st['text'] ?? '-')),
                    \mod_contester\local\verdict::badge_class(\mod_contester\local\verdict::WRONG_ANSWER)
                );
            } else if (!empty($st['has_attempts'])) {
                $statuscell = html_writer::span(
                    s(\mod_contester\local\verdict::label(\mod_contester\local\verdict::COMPILE_ERROR)),
                    \mod_contester\local\verdict::badge_class(\mod_contester\local\verdict::COMPILE_ERROR)
                );
            } else {
                $statuscell = html_writer::span(s(get_string('notsubmitted', 'mod_contester')), 'badge bg-light text-muted border');
            }
            if ($sid > 0) {
                $statuscell = html_writer::link(
                    new moodle_url('/mod/contester/details.php', ['a' => (int)$contester->id, 'sid' => $sid]),
                    $statuscell
                );
            }
        } else {
            $statuscell = html_writer::span(s(get_string('notsubmitted', 'mod_contester')), 'badge bg-light text-muted border');
        }

        $links = [
            html_writer::link(
                new moodle_url('/mod/contester/problem.php', ['a' => (int)$contester->id, 'pid' => (int)$problem->pm_id]),
                get_string('problemstatement', 'mod_contester'),
                ['class' => 'btn btn-outline-secondary btn-sm']
            ),
        ];
        if ($cansubmit) {
            $links[] = html_writer::link(
                new moodle_url('/mod/contester/submit_form.php', ['a' => (int)$contester->id, 'pid' => (int)$problem->pm_id]),
                get_string('submit', 'mod_contester'),
                ['class' => 'btn btn-primary btn-sm']
            );
        }

        $table->data[] = [
            (string)($i++),
            html_writer::link(
                new moodle_url('/mod/contester/problem.php', ['a' => (int)$contester->id, 'pid' => (int)$problem->pm_id]),
                s($problem->name)
            ),
            $statuscell,
            implode(' ', $links),
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
