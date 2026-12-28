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
 * Saves mapped problems, ordering, and contest settings for a contester instance.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = optional_param('id', 0, PARAM_INT);
$a = optional_param('a', 0, PARAM_INT);

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);
unset($cm, $course);

if (!\mod_contester\local\access::can_manage_problems($context)) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

require_sesskey();

$moveup = optional_param('move_up', 0, PARAM_INT);
$movedown = optional_param('move_down', 0, PARAM_INT);
if ($moveup > 0 || $movedown > 0) {
    $targetmapid = $moveup > 0 ? $moveup : $movedown;
    $direction = $moveup > 0 ? 'up' : 'down';
    \mod_contester\local\problem_order::move((int)$contester->id, $targetmapid, $direction);
    redirect(
        new moodle_url('/mod/contester/problems_details.php', ['a' => (int)$contester->id]),
        get_string('orderupdated', 'mod_contester'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$order = optional_param_array('probsorder', [], PARAM_INT);
if (!empty($order)) {
    \mod_contester\local\problem_order::save_order((int)$contester->id, $order);
}

$dels = optional_param_array('probsdel', [], PARAM_INT);
foreach ($dels as $problemid) {
    if ($problemid > 0) {
        $DB->delete_records('contester_problemmap', [
            'problemid' => $problemid,
            'contesterid' => (int)$contester->id,
        ]);
    }
}

$adds = optional_param_array('probsadd', [], PARAM_INT);
foreach ($adds as $problemid) {
    if ($problemid <= 0) {
        continue;
    }
    if (!$DB->record_exists('contester_problems', ['id' => $problemid])) {
        continue;
    }
    \mod_contester\local\problem_order::add_problem((int)$contester->id, $problemid);
}

\mod_contester\local\problem_order::normalize((int)$contester->id);

$freeview = optional_param('freeview', 0, PARAM_INT) ? 1 : 0;
$viewown = optional_param('viewown', 0, PARAM_INT) ? 1 : 0;
$showchecker = optional_param('show_checker_msg', 0, PARAM_INT) ? 1 : 0;
$iomethodmode = optional_param('iomethodmode', (int)$contester->iomethodmode, PARAM_INT);
if ($iomethodmode < 0 || $iomethodmode > 2) {
    $iomethodmode = 0;
}

$allowedgrademodes = [
    \mod_contester\local\scoring::GRADEMODE_ATTEMPT_DECAY,
    \mod_contester\local\scoring::GRADEMODE_SOLVED_COUNT,
    \mod_contester\local\scoring::GRADEMODE_BEST_RATIO,
];
$grademode = optional_param('grademode', (int)($contester->grademode ?? \mod_contester\local\scoring::GRADEMODE_ATTEMPT_DECAY), PARAM_INT);
if (!in_array($grademode, $allowedgrademodes, true)) {
    $grademode = \mod_contester\local\scoring::GRADEMODE_ATTEMPT_DECAY;
}

$update = new stdClass();
$update->id = (int)$contester->id;
$update->freeview = $freeview;
$update->viewown = $viewown;
$update->iomethodmode = $iomethodmode;
$update->timemodified = time();

$columns = $DB->get_columns('contester');
if (isset($columns['show_checker_msg'])) {
    $update->show_checker_msg = $showchecker;
}
if (isset($columns['grademode'])) {
    $update->grademode = $grademode;
}

$DB->update_record('contester', $update);

redirect(
    new moodle_url('/mod/contester/problems_details.php', ['a' => (int)$contester->id]),
    get_string('updatesuccess', 'mod_contester'),
    null,
    \core\output\notification::NOTIFY_SUCCESS
);
