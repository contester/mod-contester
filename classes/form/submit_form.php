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
 * Solution submission form for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit_form extends \moodleform {
    /**
     * Defines form elements.
     *
     * @return void
     */
    public function definition(): void {
        $mform = $this->_form;
        $data = is_array($this->_customdata) ? $this->_customdata : [];

        $a = (int)($data['a'] ?? 0);
        $problems = is_array($data['problems'] ?? null) ? $data['problems'] : [];
        $languages = is_array($data['languages'] ?? null) ? $data['languages'] : [];
        $iomethodmode = (int)($data['iomethodmode'] ?? 0);
        $selecteddbid = (int)($data['selected_dbid'] ?? 0);

        $mform->addElement('hidden', 'a', $a);
        $mform->setType('a', PARAM_INT);

        $problemoptions = [0 => get_string('chooseproblem', 'mod_contester')] + $problems;
        $mform->addElement('select', 'problem', get_string('problem', 'mod_contester'), $problemoptions);
        $mform->setType('problem', PARAM_INT);
        $mform->addRule('problem', get_string('shudchuzprob', 'mod_contester'), 'nonzero', null, 'client');
        if ($selecteddbid > 0 && isset($problems[$selecteddbid])) {
            $mform->setDefault('problem', $selecteddbid);
        }

        $langoptions = [0 => get_string('chooselanguage', 'mod_contester')] + $languages;
        $mform->addElement('select', 'lang', get_string('prlanguage', 'mod_contester'), $langoptions);
        $mform->setType('lang', PARAM_INT);
        $mform->addRule('lang', get_string('shudchuzlang', 'mod_contester'), 'nonzero', null, 'client');

        if ($iomethodmode === 2) {
            $radios = [
                $mform->createElement('radio', 'iomethod', '', get_string('consoleio', 'mod_contester'), 1),
                $mform->createElement('radio', 'iomethod', '', get_string('fileio', 'mod_contester'), 0),
            ];
            $mform->addGroup($radios, 'iomethodgroup', get_string('iomethodshort', 'mod_contester'), '<br>', false);
            $mform->setType('iomethod', PARAM_INT);
            $mform->setDefault('iomethod', 1);
        } else {
            $mform->addElement('hidden', 'iomethod', $iomethodmode === 1 ? 1 : 0);
            $mform->setType('iomethod', PARAM_INT);
        }

        $mform->addElement(
            'textarea',
            'code',
            get_string('solution', 'mod_contester'),
            ['rows' => 18, 'cols' => 85, 'class' => 'font-monospace contester-code-input']
        );
        $mform->setType('code', PARAM_RAW);

        $mform->addElement(
            'filepicker',
            'solutionfile',
            get_string('solutionfile', 'mod_contester'),
            null,
            ['maxbytes' => 2 * 1024 * 1024, 'accepted_types' => '*']
        );

        $this->add_action_buttons(false, get_string('submit', 'mod_contester'));
    }

    /**
     * Validates that problem, language, and either pasted code or uploaded file are supplied.
     *
     * @param array $data Submitted form values.
     * @param array $files Uploaded files.
     * @return array<string, string>
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        if (empty($data['problem']) || (int)$data['problem'] <= 0) {
            $errors['problem'] = get_string('shudchuzprob', 'mod_contester');
        }
        if (empty($data['lang']) || (int)$data['lang'] <= 0) {
            $errors['lang'] = get_string('shudchuzlang', 'mod_contester');
        }

        $code = isset($data['code']) ? (string)$data['code'] : '';
        $hasfile = $this->get_file_content('solutionfile') !== false;
        if (trim($code) === '' && !$hasfile) {
            $errors['code'] = get_string('shudchuzcode', 'mod_contester');
        }

        return $errors;
    }
}
