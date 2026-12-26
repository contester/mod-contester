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

namespace mod_contester\task;

use core\task\scheduled_task;

/**
 * Safety-net scheduled task that syncs newly finished testings into the Moodle gradebook.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_grades_task extends scheduled_task {
    /**
     * Returns the task name shown in scheduled tasks admin UI.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_sync_grades', 'mod_contester');
    }

    /**
     * Polls newly finished testings since the stored watermark and calls contester_update_grades().
     *
     * @return void
     */
    public function execute(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/contester/lib.php');

        $now = time();
        $watermark = (int)get_config('mod_contester', 'last_grade_sync_uts');
        if ($watermark <= 0) {
            // Default to the recent hour on first run so legacy grade_grades rows remain untouched.
            $watermark = $now - 3600;
        }

        $sql = 'SELECT DISTINCT s.contester, s.student
                  FROM {contester_testings} t
                  JOIN {contester_submits} s ON s.id = t.submitid
                 WHERE t.finish_uts IS NOT NULL
                   AND t.finish_uts >= :watermark
                   AND t.finish_uts <= :now';
        $pairs = $DB->get_records_sql($sql, [
            'watermark' => $watermark,
            'now' => $now,
        ]);

        if (!empty($pairs)) {
            $contesterids = [];
            foreach ($pairs as $pair) {
                $cid = (int)$pair->contester;
                $contesterids[$cid] = $cid;
            }
            $contesters = $DB->get_records_list('contester', 'id', array_values($contesterids));
            foreach ($pairs as $pair) {
                $cid = (int)$pair->contester;
                if (!isset($contesters[$cid])) {
                    continue;
                }
                contester_update_grades($contesters[$cid], (int)$pair->student);
            }
        }

        set_config('last_grade_sync_uts', $now, 'mod_contester');
    }
}
