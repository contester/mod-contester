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
 * Restore structure step for mod_contester.
 *
 * @package   mod_contester
 * @category  backup
 * @copyright 2026 SGU Contester
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restores a contester activity, its problem mappings, and optional submission history.
 */
class restore_contester_activity_structure_step extends restore_activity_structure_step {
    /** @var array<int, int> Maps new submit ID => old testing_id from backup XML. */
    private array $oldtestingids = [];

    /**
     * Defines XML element paths to restore.
     *
     * @return array<int, restore_path_element>
     */
    protected function define_structure() {
        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('contester', '/activity/contester');
        $paths[] = new restore_path_element('contester_problemmap', '/activity/contester/problemmaps/problemmap');

        if ($userinfo) {
            $paths[] = new restore_path_element('contester_submit', '/activity/contester/submits/submit');
            $paths[] = new restore_path_element('contester_testing', '/activity/contester/submits/submit/testings/testing');
            $paths[] = new restore_path_element('contester_result', '/activity/contester/submits/submit/testings/testing/results/result');
        }

        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restores the main contester activity record.
     *
     * @param array $data Parsed XML attributes/elements.
     * @return void
     */
    protected function process_contester($data): void {
        global $DB;

        $data = (object)$data;
        $data->course = $this->get_courseid();
        $data->timecreated = !empty($data->timecreated) ? $this->apply_date_offset((int)$data->timecreated) : time();
        $data->timemodified = !empty($data->timemodified) ? $this->apply_date_offset((int)$data->timemodified) : time();
        $data->intro = $data->intro ?? '';
        $data->introformat = isset($data->introformat) ? (int)$data->introformat : FORMAT_HTML;
        $data->freeview = !empty($data->freeview) ? 1 : 0;
        $data->viewown = isset($data->viewown) ? (int)$data->viewown : 1;
        $data->iomethodmode = isset($data->iomethodmode) ? (int)$data->iomethodmode : 0;
        $data->grade = isset($data->grade) ? (int)$data->grade : 100;
        $data->grademode = isset($data->grademode) ? (int)$data->grademode : 0;
        $data->show_checker_msg = !empty($data->show_checker_msg) ? 1 : 0;

        $newitemid = (int)$DB->insert_record('contester', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Restores a problem mapping resolved by external problem dbid.
     *
     * @param array $data Parsed XML element.
     * @return void
     */
    protected function process_contester_problemmap($data): void {
        global $DB;

        $data = (object)$data;
        $contesterid = (int)$this->get_new_parentid('contester');
        $dbid = isset($data->problem_dbid) ? (int)$data->problem_dbid : 0;
        $problem = null;

        if ($dbid > 0) {
            $problem = $DB->get_record('contester_problems', ['dbid' => $dbid], 'id');
        }
        if (!$problem && !empty($data->problemid)) {
            $problem = $DB->get_record('contester_problems', ['id' => (int)$data->problemid], 'id');
        }
        if (!$problem) {
            return;
        }

        if ($DB->record_exists('contester_problemmap', ['contesterid' => $contesterid, 'problemid' => (int)$problem->id])) {
            return;
        }

        $sortorder = isset($data->sortorder) ? (int)$data->sortorder : 0;
        if ($sortorder <= 0) {
            $maxsort = (int)$DB->get_field_sql(
                'SELECT COALESCE(MAX(sortorder), 0) FROM {contester_problemmap} WHERE contesterid = ?',
                [$contesterid]
            );
            $sortorder = $maxsort + 1;
        }

        $record = (object)[
            'contesterid' => $contesterid,
            'problemid' => (int)$problem->id,
            'sortorder' => $sortorder,
        ];
        $DB->insert_record('contester_problemmap', $record);
    }

    /**
     * Restores a submission record (without legacy binary solution blob).
     *
     * @param array $data Parsed XML element.
     * @return void
     */
    protected function process_contester_submit($data): void {
        global $DB;

        $data = (object)$data;
        $oldid = (int)$data->id;
        $oldtestingid = !empty($data->testing_id) ? (int)$data->testing_id : 0;

        $langid = isset($data->lang) ? (int)$data->lang : 0;
        if (!empty($data->lang_ext)) {
            $mappedlang = $DB->get_field('contester_languages', 'id', ['ext' => (string)$data->lang_ext]);
            if ($mappedlang !== false) {
                $langid = (int)$mappedlang;
            }
        }

        $record = (object)[
            'contester' => (int)$this->get_new_parentid('contester'),
            'student' => (int)$this->get_mappingid('user', (int)$data->student),
            'problem' => (int)$data->problem,
            'lang' => $langid,
            'iomethod' => isset($data->iomethod) ? (int)$data->iomethod : 0,
            'solution' => null,
            'submitted_uts' => $this->apply_date_offset((int)$data->submitted_uts),
            'processed' => $data->processed !== null ? (int)$data->processed : null,
            'testing_id' => null,
            'source_size' => isset($data->source_size) ? (int)$data->source_size : null,
            'source_digest' => $data->source_digest ?? null,
        ];

        $newid = (int)$DB->insert_record('contester_submits', $record);
        $this->set_mapping('contester_submit', $oldid, $newid);
        if ($oldtestingid > 0) {
            $this->oldtestingids[$newid] = $oldtestingid;
        }
    }

    /**
     * Restores a testing record and updates contester_submits.testing_id when matched.
     *
     * @param array $data Parsed XML element.
     * @return void
     */
    protected function process_contester_testing($data): void {
        global $DB;

        $data = (object)$data;
        $oldid = (int)$data->id;
        $submitid = (int)$this->get_new_parentid('contester_submit');

        $record = (object)[
            'submitid' => $submitid,
            'start_uts' => $this->apply_date_offset((int)$data->start_uts),
            'finish_uts' => isset($data->finish_uts) && $data->finish_uts !== null
                ? $this->apply_date_offset((int)$data->finish_uts)
                : null,
            'compiled' => isset($data->compiled) && $data->compiled !== null ? (int)$data->compiled : null,
            'taken' => isset($data->taken) && $data->taken !== null ? (int)$data->taken : null,
            'passed' => isset($data->passed) && $data->passed !== null ? (int)$data->passed : null,
        ];

        $newid = (int)$DB->insert_record('contester_testings', $record);
        $this->set_mapping('contester_testing', $oldid, $newid);

        if (isset($this->oldtestingids[$submitid]) && $this->oldtestingids[$submitid] === $oldid) {
            $DB->set_field('contester_submits', 'testing_id', $newid, ['id' => $submitid]);
            unset($this->oldtestingids[$submitid]);
        }
    }

    /**
     * Restores a single test result row.
     *
     * @param array $data Parsed XML element.
     * @return void
     */
    protected function process_contester_result($data): void {
        global $DB;

        $data = (object)$data;
        $record = (object)[
            'testingid' => (int)$this->get_new_parentid('contester_testing'),
            'processed_uts' => $this->apply_date_offset((int)$data->processed_uts),
            'result' => (int)$data->result,
            'test' => (int)$data->test,
            'timex' => isset($data->timex) && $data->timex !== null ? (int)$data->timex : null,
            'memory' => isset($data->memory) && $data->memory !== null ? (int)$data->memory : null,
            'info' => isset($data->info) && $data->info !== null ? (int)$data->info : null,
            'testeroutput' => null,
            'testererror' => null,
            'testerexitcode' => isset($data->testerexitcode) && $data->testerexitcode !== null
                ? (int)$data->testerexitcode
                : null,
        ];
        $DB->insert_record('contester_results', $record);
    }

    /**
     * Post-execution actions to restore intro files.
     *
     * @return void
     */
    protected function after_execute(): void {
        $this->add_related_files('mod_contester', 'intro', null);
    }
}
