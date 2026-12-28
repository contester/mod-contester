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
 * Admin settings for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $statusurl = new moodle_url('/mod/contester/bridge_status.php');
    $statuslink = html_writer::link($statusurl, get_string('bridge_status', 'mod_contester'));
    $statsurl = new moodle_url('/mod/contester/stats.php');
    $statslink = html_writer::link($statsurl, get_string('langstats', 'mod_contester'));
    $settings->add(new admin_setting_heading(
        'mod_contester/bridge_heading',
        get_string('settings_bridge_heading', 'mod_contester'),
        $statuslink . ' · ' . $statslink
    ));

    $settings->add(new admin_setting_configtext(
        'mod_contester/bridge_url',
        get_string('settings_bridge_url', 'mod_contester'),
        get_string('settings_bridge_url_desc', 'mod_contester'),
        'unix:///run/bridge-moodle/school.sock',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'mod_contester/bridge_token',
        get_string('settings_bridge_token', 'mod_contester'),
        get_string('settings_bridge_token_desc', 'mod_contester'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'mod_contester/bridge_timeout',
        get_string('settings_bridge_timeout', 'mod_contester'),
        get_string('settings_bridge_timeout_desc', 'mod_contester'),
        '15',
        PARAM_INT
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'mod_contester/grade_ping_token',
        get_string('settings_grade_ping_token', 'mod_contester'),
        get_string('settings_grade_ping_token_desc', 'mod_contester'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'mod_contester/frontend_id',
        get_string('settings_frontend_id', 'mod_contester'),
        get_string('settings_frontend_id_desc', 'mod_contester'),
        'school',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'mod_contester/legacy_sanitize_code',
        get_string('settings_legacy_sanitize_code', 'mod_contester'),
        get_string('settings_legacy_sanitize_code_desc', 'mod_contester'),
        0
    ));
}

if ($ADMIN->locate('reports')) {
    $ADMIN->add('reports', new admin_externalpage(
        'mod_contester_stats',
        get_string('langstats', 'mod_contester'),
        new moodle_url('/mod/contester/stats.php'),
        'mod/contester:editproblems'
    ));
}
