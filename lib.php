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
 * Core Moodle callback interface for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Returns whether mod_contester supports a given Moodle feature.
 *
 * @param string $feature FEATURE_xx constant.
 * @return string|bool|int|null
 */
function contester_supports(string $feature): string|bool|int|null {
    return match ($feature) {
        FEATURE_MOD_INTRO => true,
        FEATURE_SHOW_DESCRIPTION => true,
        FEATURE_GROUPS => true,
        FEATURE_GROUPINGS => true,
        FEATURE_GRADE_HAS_GRADE => true,
        FEATURE_BACKUP_MOODLE2 => true,
        FEATURE_MOD_PURPOSE => defined('MOD_PURPOSE_ASSESSMENT') ? MOD_PURPOSE_ASSESSMENT : null,
        default => null,
    };
}

/**
 * Creates a new contester activity instance.
 *
 * @param stdClass $contester Submitted form data.
 * @param mod_contester_mod_form|null $mform Form instance.
 * @return int New instance ID.
 */
function contester_add_instance(stdClass $contester, ?mod_contester_mod_form $mform = null): int {
    global $DB;

    $now = time();
    $contester->timecreated = $now;
    $contester->timemodified = $now;
    if (!isset($contester->intro)) {
        $contester->intro = '';
    }
    if (!isset($contester->introformat)) {
        $contester->introformat = FORMAT_HTML;
    }
    $contester->freeview = !empty($contester->freeview) ? 1 : 0;
    $contester->viewown = !empty($contester->viewown) ? 1 : 0;
    $contester->iomethodmode = isset($contester->iomethodmode) ? (int)$contester->iomethodmode : 0;
    $contester->show_checker_msg = !empty($contester->show_checker_msg) ? 1 : 0;
    $contester->grademode = isset($contester->grademode) ? (int)$contester->grademode : 0;
    $contester->grade = isset($contester->grade) ? (int)$contester->grade : 100;

    $contester->id = (int)$DB->insert_record('contester', $contester);
    contester_grade_item_update($contester);
    return $contester->id;
}

/**
 * Updates an existing contester activity instance.
 *
 * @param stdClass $contester Submitted form data.
 * @param mod_contester_mod_form|null $mform Form instance.
 * @return bool
 */
function contester_update_instance(stdClass $contester, ?mod_contester_mod_form $mform = null): bool {
    global $DB;

    $contester->timemodified = time();
    $contester->id = (int)$contester->instance;
    if (!isset($contester->intro)) {
        $contester->intro = '';
    }
    if (!isset($contester->introformat)) {
        $contester->introformat = FORMAT_HTML;
    }
    $contester->freeview = !empty($contester->freeview) ? 1 : 0;
    $contester->viewown = !empty($contester->viewown) ? 1 : 0;
    $contester->iomethodmode = isset($contester->iomethodmode) ? (int)$contester->iomethodmode : 0;
    $contester->show_checker_msg = !empty($contester->show_checker_msg) ? 1 : 0;
    $contester->grademode = isset($contester->grademode) ? (int)$contester->grademode : 0;
    $contester->grade = isset($contester->grade) ? (int)$contester->grade : 100;

    $updated = $DB->update_record('contester', $contester);
    contester_grade_item_update($contester);
    return $updated;
}

/**
 * Deletes a contester activity instance while preserving contester_submits history.
 *
 * @param int $id Contester instance ID.
 * @return bool
 */
function contester_delete_instance(int $id): bool {
    global $DB;

    $contester = $DB->get_record('contester', ['id' => $id]);
    if (!$contester) {
        return false;
    }

    contester_grade_item_delete($contester);

    $DB->delete_records('contester_problemmap', ['contesterid' => $contester->id]);
    // Deliberately preserve contester_submits, contester_testings, and contester_results history.
    return $DB->delete_records('contester', ['id' => $contester->id]);
}

/**
 * Creates or updates the gradebook item for a contester instance.
 *
 * @param stdClass $contester Instance record.
 * @param mixed $grades Optional grades array or 'reset'.
 * @return int Grade update status constant.
 */
function contester_grade_item_update(stdClass $contester, mixed $grades = null): int {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $item = [
        'itemname' => clean_param($contester->name, PARAM_NOTAGS),
    ];
    $grade = (int)($contester->grade ?? 100);
    if ($grade > 0) {
        $item['gradetype'] = GRADE_TYPE_VALUE;
        $item['grademax'] = $grade;
        $item['grademin'] = 0;
    } else if ($grade < 0) {
        $item['gradetype'] = GRADE_TYPE_SCALE;
        $item['scaleid'] = -$grade;
    } else {
        $item['gradetype'] = GRADE_TYPE_NONE;
    }

    if ($grades === 'reset') {
        $item['reset'] = true;
        $grades = null;
    }

    return grade_update(
        'mod/contester',
        $contester->course,
        'mod',
        'contester',
        $contester->id,
        0,
        $grades,
        $item
    );
}

/**
 * Deletes the gradebook item for a contester instance.
 *
 * @param stdClass $contester Instance record.
 * @return int Grade update status constant.
 */
function contester_grade_item_delete(stdClass $contester): int {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    return grade_update(
        'mod/contester',
        $contester->course,
        'mod',
        'contester',
        $contester->id,
        0,
        null,
        ['deleted' => 1]
    );
}

/**
 * Recalculates and updates grades in the Moodle gradebook.
 *
 * @param stdClass $contester Instance record.
 * @param int $userid Specific user ID or 0 for all users with submissions.
 * @param bool $nullifnone Emit null grades when no graded attempts exist.
 * @return void
 */
function contester_update_grades(stdClass $contester, int $userid = 0, bool $nullifnone = true): void {
    \mod_contester\local\scoring::update_grades($contester, $userid, $nullifnone);
}

/**
 * Checks whether a scale is used by a specific contester instance.
 *
 * @param int $contesterid Instance ID.
 * @param int $scaleid Scale ID.
 * @return bool
 */
function contester_scale_used(int $contesterid, int $scaleid): bool {
    global $DB;

    if ($scaleid <= 0) {
        return false;
    }
    return $DB->record_exists('contester', ['id' => $contesterid, 'grade' => -$scaleid]);
}

/**
 * Checks whether a scale is used by any contester instance.
 *
 * @param int $scaleid Scale ID.
 * @return bool
 */
function contester_scale_used_anywhere(int $scaleid): bool {
    global $DB;

    if ($scaleid <= 0) {
        return false;
    }
    return $DB->record_exists('contester', ['grade' => -$scaleid]);
}

/**
 * Resets all grades in the gradebook for contester activities in a course.
 *
 * @param int $courseid Course ID.
 * @param string $type Unused reset type.
 * @return void
 */
function contester_reset_gradebook(int $courseid, string $type = ''): void {
    global $DB;

    $contesters = $DB->get_records('contester', ['course' => $courseid]);
    foreach ($contesters as $contester) {
        contester_grade_item_update($contester, 'reset');
    }
}

/**
 * Serves stored files belonging to mod_contester (problem statement assets).
 *
 * @param stdClass|null $course Course object (null for system context).
 * @param stdClass|null $cm Course module object (null for system context).
 * @param context $context File context.
 * @param string $filearea File area name.
 * @param array $args Remaining path segments.
 * @param bool $forcedownload Whether to force download.
 * @param array $options Additional serving options.
 * @return bool
 */
function contester_pluginfile(
    ?stdClass $course,
    ?stdClass $cm,
    context $context,
    string $filearea,
    array $args,
    bool $forcedownload,
    array $options = []
): bool {
    if ($context->contextlevel !== CONTEXT_SYSTEM || $filearea !== 'problem') {
        send_file_not_found();
    }

    require_login();

    if (count($args) < 2) {
        send_file_not_found();
    }

    $itemid = (int)array_shift($args);
    $filename = array_pop($args);
    if ($itemid <= 0 || $filename === null || $filename === '') {
        send_file_not_found();
    }

    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'mod_contester', 'problem', $itemid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        send_file_not_found();
    }

    send_stored_file($file, 86400, 0, $forcedownload, $options);
    return true;
}

/**
 * Extends the activity settings navigation with management and bridge links.
 *
 * @param settings_navigation $settingsnav Settings navigation tree.
 * @param navigation_node|null $contesternode Contester node.
 * @return void
 */
function contester_extend_settings_navigation(settings_navigation $settingsnav, ?navigation_node $contesternode = null): void {
    global $PAGE;

    if ($contesternode === null || !$PAGE->cm) {
        return;
    }

    $context = $PAGE->cm->context;
    $cmid = (int)$PAGE->cm->id;

    if (has_capability('mod/contester:manageproblems', $context)) {
        $contesternode->add(
            get_string('nav_problems', 'mod_contester'),
            new moodle_url('/mod/contester/problems_details.php', ['id' => $cmid]),
            navigation_node::TYPE_SETTING,
            null,
            'contester_problems'
        );
    }

    if (has_capability('mod/contester:rejudge', $context)) {
        $contesternode->add(
            get_string('nav_rejudge', 'mod_contester'),
            new moodle_url('/mod/contester/rejudge.php', ['id' => $cmid]),
            navigation_node::TYPE_SETTING,
            null,
            'contester_rejudge'
        );
    }

    if (has_capability('mod/contester:editproblems', context_system::instance())) {
        $contesternode->add(
            get_string('bridge_status', 'mod_contester'),
            new moodle_url('/mod/contester/bridge_status.php', ['id' => $cmid]),
            navigation_node::TYPE_SETTING,
            null,
            'contester_bridge'
        );
        $contesternode->add(
            get_string('langstats', 'mod_contester'),
            new moodle_url('/mod/contester/stats.php', ['id' => $cmid]),
            navigation_node::TYPE_SETTING,
            null,
            'contester_stats'
        );
    }

    if (isloggedin() && !isguestuser() && has_capability('mod/contester:view', $context)) {
        $contesternode->add(
            get_string('myhistory', 'mod_contester'),
            new moodle_url('/mod/contester/user_solutions.php', ['id' => $cmid]),
            navigation_node::TYPE_SETTING,
            null,
            'contester_my_history'
        );
    }
}

/**
 * Adds a "My submission history" link to course navigation when a course contains contester activities.
 *
 * @param navigation_node $navigation Course navigation node.
 * @param stdClass $course Course record.
 * @param context_course $context Course context.
 * @return void
 */
function mod_contester_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context): void {
    global $DB;

    if (!isloggedin() || isguestuser()) {
        return;
    }
    if (!$DB->record_exists('contester', ['course' => (int)$course->id])) {
        return;
    }

    $navigation->add(
        get_string('myhistory', 'mod_contester'),
        new moodle_url('/mod/contester/user_solutions.php', ['courseid' => (int)$course->id]),
        navigation_node::TYPE_CUSTOM,
        null,
        'contester_course_history',
        new pix_icon('i/report', '')
    );
}

/**
 * Adds a submission history link to Moodle user profile pages.
 *
 * @param \core_user\output\myprofile\tree $tree Profile navigation tree.
 * @param stdClass $user Target user whose profile is being viewed.
 * @param bool $iscurrentuser Whether the viewer is looking at their own profile.
 * @param stdClass|null $course Course object if viewing course profile.
 * @return void
 */
function mod_contester_myprofile_navigation(
    \core_user\output\myprofile\tree $tree,
    stdClass $user,
    bool $iscurrentuser,
    ?stdClass $course
): void {
    global $USER;

    if (!isloggedin() || isguestuser() || isguestuser($user)) {
        return;
    }

    $canedit = \mod_contester\local\access::can_edit_problems();
    $allowed = $iscurrentuser || $canedit;
    if (!$allowed) {
        if ($course !== null && (int)$course->id !== SITEID) {
            if (!\mod_contester\local\user_history::teacher_can_view_course_contesters((int)$USER->id, (int)$course->id)) {
                return;
            }
        }
        $teachercontesters = \mod_contester\local\user_history::get_teacher_contester_ids((int)$USER->id);
        if (empty($teachercontesters)) {
            return;
        }
        if (!\mod_contester\local\user_history::teacher_can_view_target_user((int)$user->id, $teachercontesters)) {
            return;
        }
        $allowed = true;
    }

    if (!$allowed) {
        return;
    }

    $params = ['userid' => (int)$user->id];
    if ($course !== null && (int)$course->id !== SITEID) {
        $params['courseid'] = (int)$course->id;
    }
    $url = new moodle_url('/mod/contester/user_solutions.php', $params);
    $cats = $tree->categories;
    $category = isset($cats['reports']) ? 'reports' : (isset($cats['miscellaneous']) ? 'miscellaneous' : null);
    if ($category === null) {
        return;
    }

    $node = new \core_user\output\myprofile\node(
        $category,
        'contester_user_history',
        get_string('userhistory', 'mod_contester'),
        null,
        $url
    );
    $tree->add_node($node);
}
