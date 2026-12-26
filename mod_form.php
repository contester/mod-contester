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
 * Module instance settings form for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Activity configuration form for mod_contester.
 */
class mod_contester_mod_form extends moodleform_mod {

    /**
     * Defines form elements.
     *
     * @return void
     */
    public function definition(): void {
        global $CFG;

        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('contestername', 'mod_contester'), ['size' => '64']);
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEANHTML);
        }
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'contestername', 'mod_contester');

        $this->standard_intro_elements();

        $mform->addElement('header', 'contesterfieldset', get_string('contesterfieldset', 'mod_contester'));

        $mform->addElement('advcheckbox', 'freeview', get_string('viewable', 'mod_contester'));
        $mform->setType('freeview', PARAM_INT);
        $mform->setDefault('freeview', 0);

        $mform->addElement('advcheckbox', 'viewown', get_string('viewown', 'mod_contester'));
        $mform->setType('viewown', PARAM_INT);
        $mform->setDefault('viewown', 1);

        $iooptions = [
            0 => get_string('mode_file', 'mod_contester'),
            1 => get_string('mode_console', 'mod_contester'),
            2 => get_string('mode_both', 'mod_contester'),
        ];
        $mform->addElement('select', 'iomethodmode', get_string('iomethod', 'mod_contester'), $iooptions);
        $mform->setType('iomethodmode', PARAM_INT);
        $mform->setDefault('iomethodmode', 0);

        $mform->addElement('advcheckbox', 'show_checker_msg', get_string('show_checker_msg', 'mod_contester'));
        $mform->setType('show_checker_msg', PARAM_INT);
        $mform->setDefault('show_checker_msg', 0);

        $grademodes = [
            \mod_contester\local\scoring::GRADEMODE_ATTEMPT_DECAY => get_string('grademode_attempt_decay', 'mod_contester'),
            \mod_contester\local\scoring::GRADEMODE_SOLVED_COUNT => get_string('grademode_solved_count', 'mod_contester'),
            \mod_contester\local\scoring::GRADEMODE_BEST_RATIO => get_string('grademode_best_ratio', 'mod_contester'),
        ];
        $mform->addElement('select', 'grademode', get_string('grademode', 'mod_contester'), $grademodes);
        $mform->setType('grademode', PARAM_INT);
        $mform->setDefault('grademode', \mod_contester\local\scoring::GRADEMODE_ATTEMPT_DECAY);

        $this->standard_grading_coursemodule_elements();
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }
}
