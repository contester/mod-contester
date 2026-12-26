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
 * Provides the restore activity task class for mod_contester.
 *
 * @package   mod_contester
 * @category  backup
 * @copyright 2026 SGU Contester
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/contester/backup/moodle2/restore_contester_stepslib.php');

/**
 * Restore task for the contester activity module.
 */
class restore_contester_activity_task extends restore_activity_task {
    /**
     * Define particular settings this activity can have.
     *
     * @return void
     */
    protected function define_my_settings(): void {
    }

    /**
     * Define particular steps this activity can have.
     *
     * @return void
     */
    protected function define_my_steps(): void {
        $this->add_step(new restore_contester_activity_structure_step('contester_structure', 'contester.xml'));
    }

    /**
     * Define contents processed by the link decoder.
     *
     * @return array<int, restore_decode_content>
     */
    public static function define_decode_contents() {
        return [
            new restore_decode_content('contester', ['intro'], 'contester'),
        ];
    }

    /**
     * Define decoding rules for activity links.
     *
     * @return array<int, restore_decode_rule>
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('CONTESTERVIEWBYID', '/mod/contester/view.php?id=$1', 'course_module'),
            new restore_decode_rule('CONTESTERVIEWBYA', '/mod/contester/view.php?a=$1', 'contester'),
            new restore_decode_rule('CONTESTERINDEX', '/mod/contester/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Define restore log rules for activity logs.
     *
     * @return array<int, restore_log_rule>
     */
    public static function define_restore_log_rules() {
        return [
            new restore_log_rule('contester', 'add', 'view.php?id={course_module}', '{contester}'),
            new restore_log_rule('contester', 'update', 'view.php?id={course_module}', '{contester}'),
            new restore_log_rule('contester', 'view', 'view.php?id={course_module}', '{contester}'),
        ];
    }

    /**
     * Define restore log rules for course-level logs.
     *
     * @return array<int, restore_log_rule>
     */
    public static function define_restore_log_rules_for_course() {
        return [
            new restore_log_rule('contester', 'view all', 'index.php?id={course}', null),
        ];
    }
}
