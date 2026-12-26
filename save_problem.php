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
 * Legacy-compatible POST handler for saving edited problem metadata and statement fields.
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

$descriptionraw = optional_param_array('description', [], PARAM_RAW);
$inputraw = optional_param_array('inputformat', [], PARAM_RAW);
$outputraw = optional_param_array('outputformat', [], PARAM_RAW);

$problem = new stdClass();
$problem->id = $pid;
$problem->name = required_param('name', PARAM_TEXT);
$problem->description = isset($descriptionraw['text'])
    ? (string)$descriptionraw['text']
    : optional_param('description', '', PARAM_RAW);
$problem->input_format = isset($inputraw['text'])
    ? (string)$inputraw['text']
    : optional_param('inputformat', '', PARAM_RAW);
$problem->output_format = isset($outputraw['text'])
    ? (string)$outputraw['text']
    : optional_param('outputformat', '', PARAM_RAW);

$columns = $DB->get_columns('contester_problems');
if (isset($columns['backend_ref'])) {
    $backendref = optional_param('backend_ref', null, PARAM_RAW_TRIMMED);
    if ($backendref !== null) {
        $problem->backend_ref = $backendref !== '' ? $backendref : null;
    }
}
if (isset($columns['backend_revision'])) {
    $backendrev = optional_param('backend_revision', null, PARAM_INT);
    if ($backendrev !== null) {
        $problem->backend_revision = $backendrev > 0 ? $backendrev : null;
    }
}
if (isset($columns['statement_format'])) {
    $fmtraw = optional_param('statement_format', '', PARAM_ALPHANUMEXT);
    if ($fmtraw === '0' || $fmtraw === 'moodle') {
        $problem->statement_format = FORMAT_MOODLE;
    } else if ($fmtraw === '1' || $fmtraw === 'html') {
        $problem->statement_format = FORMAT_HTML;
    } else if ($fmtraw === '2' || $fmtraw === 'latex' || $fmtraw === 'tex' || $fmtraw === 'plain') {
        $problem->statement_format = FORMAT_PLAIN;
    } else if ($fmtraw === '4' || $fmtraw === 'markdown' || $fmtraw === 'md') {
        $problem->statement_format = FORMAT_MARKDOWN;
    }
}
if (isset($columns['timelimit_ms'])) {
    $tl = optional_param('timelimit_ms', null, PARAM_INT);
    if ($tl !== null) {
        $problem->timelimit_ms = $tl > 0 ? $tl : null;
    }
}
if (isset($columns['memorylimit_bytes'])) {
    $ml = optional_param('memorylimit_bytes', null, PARAM_INT);
    if ($ml !== null) {
        $problem->memorylimit_bytes = $ml > 0 ? $ml : null;
    }
}

$DB->update_record('contester_problems', $problem);

redirect(
    new moodle_url('/mod/contester/problem_preview.php', ['a' => (int)$contester->id, 'pid' => $pid]),
    get_string('updatesuccess', 'mod_contester'),
    null,
    \core\output\notification::NOTIFY_SUCCESS
);
