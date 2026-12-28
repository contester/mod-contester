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
 * Defines backup structure step for mod_contester.
 *
 * @package   mod_contester
 * @category  backup
 * @copyright 2026 SGU Contester
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Defines the complete contester structure for Moodle 2 backup.
 */
class backup_contester_activity_structure_step extends backup_activity_structure_step {
    /**
     * Defines the backup structure of the activity.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $contester = new backup_nested_element('contester', ['id'], [
            'name',
            'intro',
            'introformat',
            'timecreated',
            'timemodified',
            'description',
            'freeview',
            'viewown',
            'iomethodmode',
            'grade',
            'grademode',
            'show_checker_msg',
        ]);

        $problemmaps = new backup_nested_element('problemmaps');
        $problemmap = new backup_nested_element('problemmap', ['id'], [
            'problemid',
            'problem_dbid',
            'sortorder',
        ]);

        $submits = new backup_nested_element('submits');
        $submit = new backup_nested_element('submit', ['id'], [
            'student',
            'problem',
            'lang',
            'lang_ext',
            'iomethod',
            'submitted_uts',
            'processed',
            'testing_id',
            'source_size',
            'source_digest',
        ]);

        $testings = new backup_nested_element('testings');
        $testing = new backup_nested_element('testing', ['id'], [
            'start_uts',
            'finish_uts',
            'compiled',
            'taken',
            'passed',
        ]);

        $results = new backup_nested_element('results');
        $result = new backup_nested_element('result', ['id'], [
            'processed_uts',
            'result',
            'test',
            'timex',
            'memory',
            'info',
            'testerexitcode',
        ]);

        $contester->add_child($problemmaps);
        $problemmaps->add_child($problemmap);

        $contester->add_child($submits);
        $submits->add_child($submit);
        $submit->add_child($testings);
        $testings->add_child($testing);
        $testing->add_child($results);
        $results->add_child($result);

        $contester->set_source_table('contester', ['id' => backup::VAR_ACTIVITYID]);

        $problemmap->set_source_sql(
            'SELECT pm.id, pm.problemid, p.dbid AS problem_dbid, pm.sortorder
               FROM {contester_problemmap} pm
               JOIN {contester_problems} p ON p.id = pm.problemid
              WHERE pm.contesterid = ?
           ORDER BY pm.sortorder ASC, pm.id ASC',
            [backup::VAR_PARENTID]
        );

        if ($userinfo) {
            $submit->set_source_sql(
                'SELECT s.id,
                        s.student,
                        s.problem,
                        s.lang,
                        l.ext AS lang_ext,
                        s.iomethod,
                        s.submitted_uts,
                        s.processed,
                        s.testing_id,
                        s.source_size,
                        s.source_digest
                   FROM {contester_submits} s
              LEFT JOIN {contester_languages} l ON l.id = s.lang
                  WHERE s.contester = ?
               ORDER BY s.id ASC',
                [backup::VAR_PARENTID]
            );
            $testing->set_source_table('contester_testings', ['submitid' => backup::VAR_PARENTID]);
            $result->set_source_table('contester_results', ['testingid' => backup::VAR_PARENTID]);
        }

        $submit->annotate_ids('user', 'student');
        $contester->annotate_files('mod_contester', 'intro', null);

        return $this->prepare_activity_structure($contester);
    }
}
