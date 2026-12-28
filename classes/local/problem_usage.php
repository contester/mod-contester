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
 * Pure and database helpers for finding contests that use a problem.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class problem_usage {
    /**
     * Aggregates visible/hidden/total contest counts per problem ID from (problemid, contesterid) pairs.
     *
     * Deduplicates repeated (problemid, contesterid) pairs. Pure helper safe without Moodle bootstrap.
     *
     * @param array<int, array|object> $pairs Rows containing problemid and contesterid.
     * @param array<int, bool> $accessiblemap Map of contesterid => whether viewer can see contest details.
     * @return array<int, array{visible: int, hidden: int, total: int}>
     */
    public static function aggregate_counts(array $pairs, array $accessiblemap): array {
        $seen = [];
        $out = [];

        foreach ($pairs as $row) {
            $arr = is_object($row) ? get_object_vars($row) : $row;
            $pid = (int)($arr['problemid'] ?? 0);
            $cid = (int)($arr['contesterid'] ?? 0);
            if ($pid <= 0 || $cid <= 0) {
                continue;
            }
            if (isset($seen[$pid][$cid])) {
                continue;
            }
            $seen[$pid][$cid] = true;
            if (!isset($out[$pid])) {
                $out[$pid] = ['visible' => 0, 'hidden' => 0, 'total' => 0];
            }
            if (!empty($accessiblemap[$cid])) {
                $out[$pid]['visible']++;
            } else {
                $out[$pid]['hidden']++;
            }
            $out[$pid]['total']++;
        }

        return $out;
    }

    /**
     * Checks whether a non-editor teacher can view contest usage details for a row.
     *
     * @param \stdClass $row Row with cmid, courseid, and coursevisible (module context already preloaded).
     * @param bool $canedit Whether viewer holds mod/contester:editproblems.
     * @param int $userid Viewer user ID.
     * @return bool
     */
    private static function can_view_contest_row(\stdClass $row, bool $canedit, int $userid): bool {
        if ($canedit) {
            return true;
        }
        $cmctx = \context_module::instance((int)$row->cmid);
        if (!has_capability('mod/contester:manageproblems', $cmctx, $userid)) {
            return false;
        }
        if (empty($row->coursevisible)) {
            $coursectx = \context_course::instance((int)$row->courseid);
            if (!has_capability('moodle/course:viewhiddencourses', $coursectx, $userid)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Returns contests actively mapping a problem, filtered by viewer visibility, with submission counts.
     *
     * @param int $problemid contester_problems.id.
     * @param int $problemdbid contester_problems.dbid.
     * @param bool $canedit Whether viewer holds mod/contester:editproblems (sees all courses/hidden items).
     * @param int $userid Viewer user ID.
     * @return array{visible: array<int, \stdClass>, hidden_count: int, total: int}
     */
    public static function get_contests_for_problem(int $problemid, int $problemdbid, bool $canedit, int $userid): array {
        global $DB;

        if ($problemid <= 0) {
            return ['visible' => [], 'hidden_count' => 0, 'total' => 0];
        }

        $ctxfields = \context_helper::get_preload_record_columns_sql('ctx');
        $sql = "SELECT pm.id AS pm_id,
                       c.id AS contesterid,
                       c.name AS contestername,
                       c.course AS courseid,
                       crs.fullname AS coursefullname,
                       crs.shortname AS courseshortname,
                       crs.visible AS coursevisible,
                       cm.id AS cmid,
                       cm.visible AS cmvisible,
                       {$ctxfields}
                  FROM {contester_problemmap} pm
                  JOIN {contester} c ON c.id = pm.contesterid
                  JOIN {course} crs ON crs.id = c.course
                  JOIN {modules} m ON m.name = 'contester'
                  JOIN {course_modules} cm ON cm.module = m.id AND cm.instance = c.id AND cm.deletioninprogress = 0
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :ctxmodule
                 WHERE pm.problemid = :problemid";

        $rows = $DB->get_records_sql($sql, [
            'ctxmodule' => CONTEXT_MODULE,
            'problemid' => $problemid,
        ]);

        $visible = [];
        $hiddencount = 0;
        $visiblecids = [];

        foreach ($rows as $row) {
            \context_helper::preload_from_record($row);
            if (!self::can_view_contest_row($row, $canedit, $userid)) {
                $hiddencount++;
                continue;
            }
            $row->submit_count = 0;
            $visible[] = $row;
            $visiblecids[] = (int)$row->contesterid;
        }

        if (!empty($visiblecids) && $problemdbid > 0) {
            [$insql, $inparams] = $DB->get_in_or_equal($visiblecids, SQL_PARAMS_NAMED, 'cid');
            $counts = $DB->get_records_sql_menu(
                "SELECT s.contester, COUNT(s.id) AS cnt
                   FROM {contester_submits} s
                  WHERE s.problem = :dbid AND s.contester {$insql}
               GROUP BY s.contester",
                array_merge(['dbid' => $problemdbid], $inparams)
            );
            foreach ($visible as $row) {
                $row->submit_count = (int)($counts[(int)$row->contesterid] ?? 0);
            }
        }

        usort($visible, static function (\stdClass $a, \stdClass $b): int {
            $af = function_exists('mb_strtolower') ? mb_strtolower((string)$a->coursefullname, 'UTF-8') : strtolower((string)$a->coursefullname);
            $bf = function_exists('mb_strtolower') ? mb_strtolower((string)$b->coursefullname, 'UTF-8') : strtolower((string)$b->coursefullname);
            $cmp = strcmp($af, $bf);
            if ($cmp !== 0) {
                return $cmp;
            }
            $an = function_exists('mb_strtolower') ? mb_strtolower((string)$a->contestername, 'UTF-8') : strtolower((string)$a->contestername);
            $bn = function_exists('mb_strtolower') ? mb_strtolower((string)$b->contestername, 'UTF-8') : strtolower((string)$b->contestername);
            $cmp = strcmp($an, $bn);
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int)$a->contesterid <=> (int)$b->contesterid;
        });

        return [
            'visible' => $visible,
            'hidden_count' => $hiddencount,
            'total' => count($visible) + $hiddencount,
        ];
    }

    /**
     * Returns visible/hidden/total active contest counts for many problems in batched queries.
     *
     * @param array<int, int> $problemids List of contester_problems.id values.
     * @param bool $canedit Whether viewer holds mod/contester:editproblems.
     * @param int $userid Viewer user ID.
     * @return array<int, array{visible: int, hidden: int, total: int}>
     */
    public static function get_contest_counts_for_problems(array $problemids, bool $canedit, int $userid): array {
        global $DB;

        $ids = array_values(array_unique(array_filter(array_map('intval', $problemids), static fn(int $v): bool => $v > 0)));
        if (empty($ids)) {
            return [];
        }

        $ctxfields = \context_helper::get_preload_record_columns_sql('ctx');
        $contesters = $DB->get_records_sql(
            "SELECT c.id AS contesterid,
                    c.course AS courseid,
                    crs.visible AS coursevisible,
                    cm.id AS cmid,
                    {$ctxfields}
               FROM {contester} c
               JOIN {course} crs ON crs.id = c.course
               JOIN {modules} m ON m.name = 'contester'
               JOIN {course_modules} cm ON cm.module = m.id AND cm.instance = c.id AND cm.deletioninprogress = 0
               JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :ctxmodule",
            ['ctxmodule' => CONTEXT_MODULE]
        );

        $accessiblemap = [];
        foreach ($contesters as $row) {
            \context_helper::preload_from_record($row);
            $accessiblemap[(int)$row->contesterid] = self::can_view_contest_row($row, $canedit, $userid);
        }

        [$pinsql, $pinparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'pid');
        $pairs = $DB->get_records_sql(
            "SELECT pm.id, pm.problemid, pm.contesterid
               FROM {contester_problemmap} pm
               JOIN {contester} c ON c.id = pm.contesterid
               JOIN {modules} m ON m.name = 'contester'
               JOIN {course_modules} cm ON cm.module = m.id AND cm.instance = c.id AND cm.deletioninprogress = 0
              WHERE pm.problemid {$pinsql}",
            $pinparams
        );

        return self::aggregate_counts(array_values($pairs), $accessiblemap);
    }
}
