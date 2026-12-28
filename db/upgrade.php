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
 * Database upgrade steps for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Execute contester upgrade from the given old version.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_contester_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026122600) {
        // Add Phase 3 grading and checker message fields to contester.
        $contestertable = new xmldb_table('contester');
        $contesterfields = [
            new xmldb_field('grade', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '100', 'iomethodmode'),
            new xmldb_field('grademode', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'grade'),
            new xmldb_field('show_checker_msg', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'grademode'),
        ];
        foreach ($contesterfields as $field) {
            if (!$dbman->field_exists($contestertable, $field)) {
                $dbman->add_field($contestertable, $field);
            }
        }

        // Add backend reference and statement metadata fields to contester_problems.
        $problemstable = new xmldb_table('contester_problems');
        $problemsfields = [
            new xmldb_field('backend_ref', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'output_format'),
            new xmldb_field('backend_revision', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'backend_ref'),
            new xmldb_field('timelimit_ms', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'backend_revision'),
            new xmldb_field('memorylimit_bytes', XMLDB_TYPE_INTEGER, '15', null, XMLDB_NOTNULL, null, '0', 'timelimit_ms'),
            new xmldb_field('statement_format', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'memorylimit_bytes'),
        ];
        foreach ($problemsfields as $field) {
            if (!$dbman->field_exists($problemstable, $field)) {
                $dbman->add_field($problemstable, $field);
            }
        }

        $dbidindex = new xmldb_index('dbid_uix', XMLDB_INDEX_UNIQUE, ['dbid']);
        if (!$dbman->index_exists($problemstable, $dbidindex)) {
            $dbman->add_index($problemstable, $dbidindex);
        }

        // Add testing_id and artifact metadata fields to contester_submits.
        $submitstable = new xmldb_table('contester_submits');
        $submitsfields = [
            new xmldb_field('testing_id', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'processed'),
            new xmldb_field('source_size', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'testing_id'),
            new xmldb_field('source_digest', XMLDB_TYPE_CHAR, '128', null, null, null, null, 'source_size'),
        ];
        foreach ($submitsfields as $field) {
            if (!$dbman->field_exists($submitstable, $field)) {
                $dbman->add_field($submitstable, $field);
            }
        }

        $submitsindexes = [
            new xmldb_index('con_stu_pro_sub_ix', XMLDB_INDEX_NOTUNIQUE, ['contester', 'student', 'problem', 'submitted_uts']),
            new xmldb_index('con_pro_proc_ix', XMLDB_INDEX_NOTUNIQUE, ['contester', 'problem', 'processed']),
            new xmldb_index('testing_id_ix', XMLDB_INDEX_NOTUNIQUE, ['testing_id']),
        ];
        foreach ($submitsindexes as $index) {
            if (!$dbman->index_exists($submitstable, $index)) {
                $dbman->add_index($submitstable, $index);
            }
        }

        // Backfill backend_ref for existing problems without overwriting custom refs.
        $concat = $DB->sql_concat("'direct://school/'", $DB->sql_cast_to_char('dbid'));
        $DB->execute(
            "UPDATE {contester_problems} SET backend_ref = {$concat} WHERE backend_ref = '' OR backend_ref IS NULL"
        );

        // Migrate legacy img_task URLs into Moodle File API without touching grade_grades.
        \mod_contester\local\statement_assets::migrate_legacy_img_task();

        upgrade_mod_savepoint(true, 2026122600, 'contester');
    }

    if ($oldversion < 2026122800) {
        $table = new xmldb_table('contester_problemmap');
        $sortorderfield = new xmldb_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'problemid');
        if (!$dbman->field_exists($table, $sortorderfield)) {
            $dbman->add_field($table, $sortorderfield);
        }

        $sortorderindex = new xmldb_index('contester_sortorder_ix', XMLDB_INDEX_NOTUNIQUE, ['contesterid', 'sortorder', 'id']);
        if (!$dbman->index_exists($table, $sortorderindex)) {
            $dbman->add_index($table, $sortorderindex);
        }

        // Backfill existing problem mappings per contest in original pm.id ASC order with contiguous 1..N.
        $tx = $DB->start_delegated_transaction();
        $rs = $DB->get_recordset('contester_problemmap', null, 'contesterid ASC, id ASC', 'id, contesterid');
        $lastcid = null;
        $pos = 0;
        foreach ($rs as $row) {
            $cid = (int)$row->contesterid;
            if ($cid !== $lastcid) {
                $lastcid = $cid;
                $pos = 1;
            } else {
                $pos++;
            }
            $DB->set_field('contester_problemmap', 'sortorder', $pos, ['id' => (int)$row->id]);
        }
        $rs->close();
        $tx->allow_commit();

        upgrade_mod_savepoint(true, 2026122800, 'contester');
    }

    if ($oldversion < 2026122801) {
        $maptable = new xmldb_table('contester_problemmap');
        $mapindex = new xmldb_index('problem_contester_ix', XMLDB_INDEX_NOTUNIQUE, ['problemid', 'contesterid']);
        if (!$dbman->index_exists($maptable, $mapindex)) {
            $dbman->add_index($maptable, $mapindex);
        }

        $submitstable = new xmldb_table('contester_submits');
        $submitsindexes = [
            new xmldb_index('stu_pro_sub_ix', XMLDB_INDEX_NOTUNIQUE, ['student', 'problem', 'submitted_uts']),
            new xmldb_index('stu_sub_id_ix', XMLDB_INDEX_NOTUNIQUE, ['student', 'submitted_uts', 'id']),
            new xmldb_index('sub_lang_ix', XMLDB_INDEX_NOTUNIQUE, ['submitted_uts', 'lang']),
        ];
        foreach ($submitsindexes as $index) {
            if (!$dbman->index_exists($submitstable, $index)) {
                $dbman->add_index($submitstable, $index);
            }
        }

        upgrade_mod_savepoint(true, 2026122801, 'contester');
    }

    return true;
}
