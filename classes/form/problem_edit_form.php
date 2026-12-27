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

namespace mod_contester\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Problem statement and backend metadata editor form.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class problem_edit_form extends \moodleform {
    /**
     * Defines form elements.
     *
     * @return void
     */
    public function definition(): void {
        $mform = $this->_form;
        $data = is_array($this->_customdata) ? $this->_customdata : [];

        $mform->addElement('hidden', 'a', (int)($data['a'] ?? 0));
        $mform->setType('a', PARAM_INT);

        $mform->addElement('hidden', 'pid', (int)($data['pid'] ?? 0));
        $mform->setType('pid', PARAM_INT);

        $mform->addElement('text', 'dbid', get_string('dbid', 'mod_contester'), ['size' => 12]);
        $mform->setType('dbid', PARAM_INT);

        $mform->addElement('text', 'name', get_string('problemname', 'mod_contester'), ['size' => 64]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $mform->addElement('text', 'backend_ref', get_string('backend_ref', 'mod_contester'), ['size' => 64]);
        $mform->setType('backend_ref', PARAM_RAW_TRIMMED);
        $mform->addRule('backend_ref', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('backend_ref', 'backend_ref', 'mod_contester');

        $mform->addElement('text', 'backend_revision', get_string('backend_revision', 'mod_contester'), ['size' => 10]);
        $mform->setType('backend_revision', PARAM_INT);
        $mform->addHelpButton('backend_revision', 'backend_revision', 'mod_contester');

        $mform->addElement('text', 'timelimit_ms', get_string('timelimit_ms', 'mod_contester'), ['size' => 12]);
        $mform->setType('timelimit_ms', PARAM_INT);

        $mform->addElement('text', 'memorylimit_bytes', get_string('memorylimit_bytes', 'mod_contester'), ['size' => 16]);
        $mform->setType('memorylimit_bytes', PARAM_INT);

        $editoroptions = [
            'maxfiles' => 0,
            'trusttext' => false,
            'subdirs' => false,
            'context' => \context_system::instance(),
        ];

        $mform->addElement('editor', 'description_editor', get_string('description', 'mod_contester'), null, $editoroptions);
        $mform->setType('description_editor', PARAM_RAW);

        $mform->addElement('editor', 'input_format_editor', get_string('inputformat', 'mod_contester'), null, $editoroptions);
        $mform->setType('input_format_editor', PARAM_RAW);

        $mform->addElement('editor', 'output_format_editor', get_string('outputformat', 'mod_contester'), null, $editoroptions);
        $mform->setType('output_format_editor', PARAM_RAW);

        $this->add_action_buttons(true, get_string('save', 'mod_contester'));
    }

    /**
     * Validates dbid uniqueness, non-negative limits/revision, and backend_ref URL syntax.
     *
     * @param array $data Submitted values.
     * @param array $files Uploaded files.
     * @return array<string, string>
     */
    public function validation($data, $files): array {
        global $DB;

        $errors = parent::validation($data, $files);
        $pid = (int)($data['pid'] ?? 0);

        $dbid = (int)($data['dbid'] ?? 0);
        if ($dbid <= 0) {
            $errors['dbid'] = get_string('err_dbid_positive', 'mod_contester');
        } else {
            $existing = $DB->get_record('contester_problems', ['dbid' => $dbid], 'id', IGNORE_MULTIPLE);
            if ($existing && (int)$existing->id !== $pid) {
                $errors['dbid'] = get_string('err_dbid_duplicate', 'mod_contester', $dbid);
            }
        }

        if ((int)($data['backend_revision'] ?? 0) < 0) {
            $errors['backend_revision'] = get_string('err_non_negative', 'mod_contester');
        }
        if ((int)($data['timelimit_ms'] ?? 0) < 0) {
            $errors['timelimit_ms'] = get_string('err_non_negative', 'mod_contester');
        }
        if ((int)($data['memorylimit_bytes'] ?? 0) < 0) {
            $errors['memorylimit_bytes'] = get_string('err_non_negative', 'mod_contester');
        }

        $backendref = trim((string)($data['backend_ref'] ?? ''));
        if ($backendref !== '') {
            $check = \mod_contester\local\problem_ref::validate_url($backendref);
            if (!$check['ok']) {
                $errors['backend_ref'] = \mod_contester\local\problem_ref::format_validation_error_text($check);
            }
        }

        return $errors;
    }
}
