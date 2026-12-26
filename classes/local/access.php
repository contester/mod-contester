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

namespace mod_contester\local;

/**
 * Authorization and context resolution helpers for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access {
    /**
     * Resolves ($cm, $course, $contester, $context) from either cmid or contester instance ID.
     *
     * @param int $cmid Course module ID (0 if resolving by instance ID).
     * @param int $contesterid Contester instance ID.
     * @return array{0: \stdClass, 1: \stdClass, 2: \stdClass, 3: \context_module}
     */
    public static function resolve_context(int $cmid, int $contesterid): array {
        global $DB;

        if ($cmid > 0) {
            $cm = get_coursemodule_from_id('contester', $cmid, 0, false, MUST_EXIST);
            $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
            $contester = $DB->get_record('contester', ['id' => $cm->instance], '*', MUST_EXIST);
        } else if ($contesterid > 0) {
            $contester = $DB->get_record('contester', ['id' => $contesterid], '*', MUST_EXIST);
            $course = $DB->get_record('course', ['id' => $contester->course], '*', MUST_EXIST);
            $cm = get_coursemodule_from_instance('contester', $contester->id, $course->id, false, MUST_EXIST);
        } else {
            throw new \moodle_exception('incorrect_contester_id', 'mod_contester');
        }

        $context = \context_module::instance($cm->id);
        return [$cm, $course, $contester, $context];
    }

    /**
     * Verifies a problemmap record belongs to the given contest and returns it with problem fields.
     *
     * @param int $contesterid Contester instance ID.
     * @param int $problemmapid contester_problemmap.id.
     * @return \stdClass Combined problemmap + problem record (problemmap.id as mapid, problem.id as id).
     */
    public static function verify_problem_map(int $contesterid, int $problemmapid): \stdClass {
        global $DB;

        $sql = 'SELECT p.*, pm.id AS mapid, pm.contesterid, pm.problemid
                  FROM {contester_problemmap} pm
                  JOIN {contester_problems} p ON p.id = pm.problemid
                 WHERE pm.id = :pmid AND pm.contesterid = :cid';
        $record = $DB->get_record_sql($sql, ['pmid' => $problemmapid, 'cid' => $contesterid]);
        if (!$record) {
            throw new \moodle_exception('noproblem', 'mod_contester');
        }
        return $record;
    }

    /**
     * Checks whether $userid can view details/source of $submit within $contester.
     *
     * @param \stdClass $contester Contester record.
     * @param \stdClass $submit Submit record.
     * @param \context_module $context Module context.
     * @param int $userid Viewer user ID.
     * @return bool
     */
    public static function can_view_submit(
        \stdClass $contester,
        \stdClass $submit,
        \context_module $context,
        int $userid
    ): bool {
        if ((int)$submit->contester !== (int)$contester->id) {
            return false;
        }
        if (has_capability('mod/contester:viewallsolutions', $context, $userid)) {
            return true;
        }
        if (!empty($contester->freeview)) {
            return true;
        }
        if ((int)$submit->student === $userid && !empty($contester->viewown)) {
            return true;
        }
        return false;
    }

    /**
     * Checks whether the current user can open the "My solutions" page.
     *
     * @param \stdClass $contester Contester record.
     * @param \context_module $context Module context.
     * @return bool
     */
    public static function can_view_own_solutions(\stdClass $contester, \context_module $context): bool {
        if (has_capability('mod/contester:viewallsolutions', $context)) {
            return true;
        }
        return !empty($contester->viewown) && has_capability('mod/contester:view', $context);
    }

    /**
     * Checks whether the current user can inspect teacher-only judging artifacts.
     *
     * @param \context_module $context Module context.
     * @return bool
     */
    public static function can_view_teacher_artifacts(\context_module $context): bool {
        return has_capability('mod/contester:viewallsolutions', $context);
    }

    /**
     * Checks whether the current user can trigger rejudges in the activity.
     *
     * @param \context_module $context Module context.
     * @return bool
     */
    public static function can_rejudge(\context_module $context): bool {
        return has_capability('mod/contester:rejudge', $context);
    }

    /**
     * Checks whether the current user can add/remove problems in the activity.
     *
     * @param \context_module $context Module context.
     * @return bool
     */
    public static function can_manage_problems(\context_module $context): bool {
        return has_capability('mod/contester:manageproblems', $context);
    }

    /**
     * Checks whether the current user can edit global problem bank records and bridge status.
     *
     * @return bool
     */
    public static function can_edit_problems(): bool {
        return has_capability('mod/contester:editproblems', \context_system::instance());
    }
}
