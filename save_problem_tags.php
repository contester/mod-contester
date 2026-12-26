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
 * Saves tag assignments (and optionally creates new tags) for a problem.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = optional_param('id', 0, PARAM_INT);
$a = optional_param('a', 0, PARAM_INT);
$pid = required_param('pid', PARAM_INT); // contester_problems.id.

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);
unset($cm, $course, $context);

if (!\mod_contester\local\access::can_edit_problems()) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

require_sesskey();

if (!$DB->record_exists('contester_problems', ['id' => $pid])) {
    throw new \moodle_exception('noproblem', 'mod_contester');
}

$dels = optional_param_array('tagsdel', [], PARAM_INT);
foreach ($dels as $mapid) {
    if ($mapid > 0) {
        // Scope deletion to this problemid to prevent deleting other problems' tags.
        $DB->delete_records('contester_tagmap', ['id' => $mapid, 'problemid' => $pid]);
    }
}

$adds = optional_param_array('tagsadd', [], PARAM_INT);
foreach ($adds as $tagid) {
    if ($tagid <= 0) {
        continue;
    }
    if (!$DB->record_exists('contester_tags', ['id' => $tagid])) {
        continue;
    }
    if (!$DB->record_exists('contester_tagmap', ['problemid' => $pid, 'tagid' => $tagid])) {
        $mapping = new stdClass();
        $mapping->problemid = $pid;
        $mapping->tagid = $tagid;
        $DB->insert_record('contester_tagmap', $mapping);
    }
}

$newtagsraw = optional_param('newtags', '', PARAM_TEXT);
if (trim($newtagsraw) !== '') {
    $parts = preg_split('/[,;]+/', $newtagsraw) ?: [];
    foreach ($parts as $rawtag) {
        $name = trim($rawtag);
        if ($name === '') {
            continue;
        }
        $name = \core_text::substr($name, 0, 64);
        $existing = $DB->get_record('contester_tags', ['tag' => $name]);
        if ($existing) {
            $tagid = (int)$existing->id;
        } else {
            $tagrecord = new stdClass();
            $tagrecord->tag = $name;
            $tagid = (int)$DB->insert_record('contester_tags', $tagrecord);
        }
        if (!$DB->record_exists('contester_tagmap', ['problemid' => $pid, 'tagid' => $tagid])) {
            $mapping = new stdClass();
            $mapping->problemid = $pid;
            $mapping->tagid = $tagid;
            $DB->insert_record('contester_tagmap', $mapping);
        }
    }
}

redirect(
    new moodle_url('/mod/contester/problem_preview.php', ['a' => (int)$contester->id, 'pid' => $pid]),
    get_string('updatesuccess', 'mod_contester'),
    null,
    \core\output\notification::NOTIFY_SUCCESS
);
