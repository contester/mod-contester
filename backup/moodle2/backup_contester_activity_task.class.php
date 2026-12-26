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
 * Defines backup_contester_activity_task class.
 *
 * @package   mod_contester
 * @category  backup
 * @copyright 2026 SGU Contester
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/contester/backup/moodle2/backup_contester_stepslib.php');
require_once($CFG->dirroot . '/mod/contester/backup/moodle2/backup_contester_settingslib.php');

/**
 * Provides the steps to perform one complete backup of the contester instance.
 */
class backup_contester_activity_task extends backup_activity_task {
    /**
     * No specific settings for this activity.
     *
     * @return void
     */
    protected function define_my_settings(): void {
    }

    /**
     * Defines the backup step to store instance data in contester.xml.
     *
     * @return void
     */
    protected function define_my_steps(): void {
        $this->add_step(new backup_contester_activity_structure_step('contester_structure', 'contester.xml'));
    }

    /**
     * Encodes URLs to index.php and view.php scripts.
     *
     * @param string $content HTML text containing activity links.
     * @return string Content with encoded links.
     */
    public static function encode_content_links($content) {
        global $CFG;

        $base = preg_quote($CFG->wwwroot, '/');

        $search = '/(' . $base . '\/mod\/contester\/index\.php\?id=)([0-9]+)/';
        $content = preg_replace($search, '$@CONTESTERINDEX*$2@$', $content);

        $search = '/(' . $base . '\/mod\/contester\/view\.php\?id=)([0-9]+)/';
        $content = preg_replace($search, '$@CONTESTERVIEWBYID*$2@$', $content);

        $search = '/(' . $base . '\/mod\/contester\/view\.php\?a=)([0-9]+)/';
        $content = preg_replace($search, '$@CONTESTERVIEWBYA*$2@$', $content);

        return $content;
    }
}
