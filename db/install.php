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
 * Post-install hook for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Seeds default programming languages only when the table is empty.
 *
 * @return void
 */
function xmldb_contester_install(): void {
    global $DB;

    if ($DB->count_records('contester_languages') > 0) {
        return;
    }

    $defaults = [
        ['name' => 'C++ (g++)', 'ext' => 'g++', 'display' => 10],
        ['name' => 'Python 3', 'ext' => 'py3', 'display' => 20],
        ['name' => 'Java', 'ext' => 'java', 'display' => 30],
        ['name' => 'Free Pascal', 'ext' => 'pp', 'display' => 40],
        ['name' => 'PascalABC.NET', 'ext' => 'pascalabc', 'display' => 50],
        ['name' => 'C#', 'ext' => 'cs', 'display' => 60],
        ['name' => 'Visual C++', 'ext' => 'cxx', 'display' => 70],
    ];
    foreach ($defaults as $row) {
        $DB->insert_record('contester_languages', (object)$row);
    }
}
