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
 * Form for uploading a Polygon ZIP or direct bundle archive to bridge-moodle.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class upload_problem_form extends \moodleform {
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

        $mform->addElement('text', 'dbid', get_string('dbid', 'mod_contester'), ['size' => 12]);
        $mform->setType('dbid', PARAM_INT);
        $mform->setDefault('dbid', 0);
        $mform->addHelpButton('dbid', 'dbid', 'mod_contester');

        $mform->addElement('text', 'slug', get_string('problem_slug', 'mod_contester'), ['size' => 40]);
        $mform->setType('slug', PARAM_RAW_TRIMMED);
        $mform->addRule('slug', null, 'required', null, 'client');
        $mform->addHelpButton('slug', 'problem_slug', 'mod_contester');

        $formats = [
            'polygon_zip' => get_string('upload_format_polygon_zip', 'mod_contester'),
            'direct_bundle' => get_string('upload_format_direct_bundle', 'mod_contester'),
        ];
        $mform->addElement('select', 'format', get_string('upload_format', 'mod_contester'), $formats);
        $mform->setType('format', PARAM_ALPHANUMEXT);
        $mform->setDefault('format', 'polygon_zip');
        $mform->addHelpButton('format', 'upload_format', 'mod_contester');

        $languages = [
            'russian' => 'russian',
            'english' => 'english',
        ];
        $mform->addElement('select', 'language', get_string('lang', 'mod_contester'), $languages);
        $mform->setType('language', PARAM_ALPHA);
        $mform->setDefault('language', 'russian');

        $mform->addElement(
            'textarea',
            'spec',
            get_string('upload_spec_json', 'mod_contester'),
            ['rows' => 6, 'cols' => 70, 'class' => 'font-monospace']
        );
        $mform->setType('spec', PARAM_RAW);
        $mform->hideIf('spec', 'format', 'neq', 'direct_bundle');

        $mform->addElement(
            'filepicker',
            'package',
            get_string('defintoupload', 'mod_contester'),
            null,
            ['maxbytes' => 256 * 1024 * 1024, 'accepted_types' => ['.zip']]
        );
        $mform->addRule('package', null, 'required', null, 'client');
        $mform->addHelpButton('package', 'defintoupload', 'mod_contester');

        if (!empty($data['can_manage_problems'])) {
            $mform->addElement('advcheckbox', 'add_to_contest', get_string('addtocontest', 'mod_contester'));
            $mform->setDefault('add_to_contest', 1);
        }

        $this->add_action_buttons(true, get_string('uploadtask', 'mod_contester'));
    }

    /**
     * Validates slug syntax, non-negative dbid, and direct_bundle JSON spec when selected.
     *
     * @param array $data Submitted values.
     * @param array $files Uploaded files.
     * @return array<string, string>
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        $slugcheck = \mod_contester\local\problem_ref::validate_slug((string)($data['slug'] ?? ''));
        if (!$slugcheck['ok']) {
            $errors['slug'] = $slugcheck['code'] === 'empty'
                ? get_string('missingslug', 'mod_contester')
                : \mod_contester\local\problem_ref::format_validation_error_text($slugcheck);
        }

        if ((int)($data['dbid'] ?? 0) < 0) {
            $errors['dbid'] = get_string('err_dbid_non_negative', 'mod_contester');
        }

        if (($data['format'] ?? '') === 'direct_bundle') {
            $spec = trim((string)($data['spec'] ?? ''));
            if ($spec === '') {
                $errors['spec'] = get_string('upload_spec_required', 'mod_contester');
            } else {
                json_decode($spec, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $errors['spec'] = get_string('upload_spec_invalid_json', 'mod_contester');
                }
            }
        }

        return $errors;
    }
}
