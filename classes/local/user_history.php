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
 * Pure and database helpers for cross-contest user submission history and per-problem solutions.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class user_history {
    /**
     * Returns whether a submission+testing row counts as Accepted.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param object|array $row Row with processed, compiled, taken, passed.
     * @return bool
     */
    public static function is_accepted_row(object|array $row): bool {
        $arr = is_object($row) ? get_object_vars($row) : $row;
        $processed = array_key_exists('processed', $arr) && $arr['processed'] !== null ? (int)$arr['processed'] : 0;
        $compiled = !empty($arr['compiled']);
        $taken = (int)($arr['taken'] ?? 0);
        $passed = (int)($arr['passed'] ?? 0);
        return $processed === verdict::PROCESSED_DONE && $compiled && $taken > 0 && $passed >= $taken;
    }

    /**
     * Filters a list of submission rows to accepted-only or all, returning exact counts.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param array<int, object|array> $rows Rows containing processed, compiled, taken, passed.
     * @param string $mode Either 'ac' (default) or 'all'.
     * @return array{mode: string, accepted_count: int, total_count: int, rows: array<int, object|array>}
     */
    public static function filter_problem_submissions(array $rows, string $mode = 'ac'): array {
        $normalizedmode = ($mode === 'all') ? 'all' : 'ac';
        $accepted = 0;
        $filtered = [];

        foreach ($rows as $row) {
            $isac = self::is_accepted_row($row);
            if ($isac) {
                $accepted++;
            }
            if ($normalizedmode === 'all' || $isac) {
                $filtered[] = $row;
            }
        }

        return [
            'mode' => $normalizedmode,
            'accepted_count' => $accepted,
            'total_count' => count($rows),
            'rows' => $filtered,
        ];
    }

    /**
     * Parses YYYY-MM-DD date filter inputs into inclusive Unix timestamp bounds.
     *
     * Swaps bounds if from > to. Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param string $fromraw Raw start date string (YYYY-MM-DD).
     * @param string $toraw Raw end date string (YYYY-MM-DD).
     * @param \DateTimeZone|null $tz Timezone (defaults to UTC).
     * @return array{from_uts: ?int, to_uts: ?int, from_value: string, to_value: string, invalid: bool}
     */
    public static function parse_date_range(string $fromraw, string $toraw, ?\DateTimeZone $tz = null): array {
        $tz = $tz ?? new \DateTimeZone('UTC');
        $fromval = trim($fromraw);
        $toval = trim($toraw);
        $fromuts = null;
        $touts = null;
        $invalid = false;

        if ($fromval !== '') {
            $dt = self::parse_iso_date($fromval, $tz);
            if ($dt === null) {
                $invalid = true;
                $fromval = '';
            } else {
                $fromuts = $dt->setTime(0, 0, 0)->getTimestamp();
            }
        }

        if ($toval !== '') {
            $dt = self::parse_iso_date($toval, $tz);
            if ($dt === null) {
                $invalid = true;
                $toval = '';
            } else {
                $touts = $dt->setTime(23, 59, 59)->getTimestamp();
            }
        }

        if ($fromuts !== null && $touts !== null && $fromuts > $touts) {
            $tmpdt = self::parse_iso_date($toval, $tz);
            $tmpdt2 = self::parse_iso_date($fromval, $tz);
            if ($tmpdt !== null && $tmpdt2 !== null) {
                $fromuts = $tmpdt->setTime(0, 0, 0)->getTimestamp();
                $touts = $tmpdt2->setTime(23, 59, 59)->getTimestamp();
                $oldfrom = $fromval;
                $fromval = $toval;
                $toval = $oldfrom;
            }
        }

        return [
            'from_uts' => $fromuts,
            'to_uts' => $touts,
            'from_value' => $fromval,
            'to_value' => $toval,
            'invalid' => $invalid,
        ];
    }

    /**
     * Strictly parses a YYYY-MM-DD calendar date.
     *
     * @param string $value Candidate date string.
     * @param \DateTimeZone $tz Timezone.
     * @return \DateTimeImmutable|null
     */
    private static function parse_iso_date(string $value, \DateTimeZone $tz): ?\DateTimeImmutable {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $tz);
        if ($dt === false || $dt->format('Y-m-d') !== $value) {
            return null;
        }
        return $dt;
    }

    /**
     * Computes summary statistics over a user's filtered submission rows.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param array<int, object|array> $rows Rows containing problem, lang, langname, processed, compiled, taken, passed.
     * @param int $topn Maximum number of top languages to include.
     * @return array{
     *   total: int,
     *   accepted: int,
     *   ac_pct: float,
     *   unique_solved: int,
     *   top_languages: array<int, array{langid: int, name: string, count: int}>
     * }
     */
    public static function build_summary(array $rows, int $topn = 5): array {
        $total = 0;
        $accepted = 0;
        $solvedproblems = [];
        $langs = [];

        foreach ($rows as $row) {
            $arr = is_object($row) ? get_object_vars($row) : $row;
            $total++;

            if (self::is_accepted_row($arr)) {
                $accepted++;
                $pdbid = (int)($arr['problem'] ?? 0);
                if ($pdbid > 0) {
                    $solvedproblems[$pdbid] = true;
                }
            }

            $langid = (int)($arr['lang'] ?? 0);
            $rawname = trim((string)($arr['langname'] ?? ''));
            $langname = $rawname !== '' ? $rawname : ('#' . $langid);
            if (!isset($langs[$langid])) {
                $langs[$langid] = [
                    'langid' => $langid,
                    'name' => $langname,
                    'count' => 0,
                ];
            }
            $langs[$langid]['count']++;
        }

        $langlist = array_values($langs);
        usort($langlist, static function (array $a, array $b): int {
            if ($a['count'] !== $b['count']) {
                return $b['count'] <=> $a['count'];
            }
            $cmp = strcmp($a['name'], $b['name']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return $a['langid'] <=> $b['langid'];
        });

        if ($topn > 0 && count($langlist) > $topn) {
            $langlist = array_slice($langlist, 0, $topn);
        }

        return [
            'total' => $total,
            'accepted' => $accepted,
            'ac_pct' => $total > 0 ? round(($accepted / $total) * 100.0, 1) : 0.0,
            'unique_solved' => count($solvedproblems),
            'top_languages' => $langlist,
        ];
    }

    /**
     * Returns the SQL expression for joining each submit's latest testing row.
     *
     * @return string
     */
    public static function latest_testing_join_sql(): string {
        global $DB;
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $subcolumns = $DB->get_columns('contester_submits');
        $cached = isset($subcolumns['testing_id'])
            ? 'COALESCE(s.testing_id, (SELECT MAX(t2.id) FROM {contester_testings} t2 WHERE t2.submitid = s.id))'
            : '(SELECT MAX(t2.id) FROM {contester_testings} t2 WHERE t2.submitid = s.id)';
        return $cached;
    }

    /**
     * Returns the SQL predicate matching accepted submissions (requires join alias s and t).
     *
     * @return string
     */
    public static function accepted_sql(): string {
        return '(s.processed = ' . verdict::PROCESSED_DONE . ' AND t.compiled = 1 AND t.taken > 0 AND t.passed >= t.taken)';
    }

    /**
     * Returns active contester activities where $viewerid holds mod/contester:viewallsolutions.
     *
     * @param int $viewerid Viewer user ID.
     * @return array<int, \stdClass> Map keyed by contesterid.
     */
    public static function get_teacher_contester_ids(int $viewerid): array {
        global $DB;

        if ($viewerid <= 0) {
            return [];
        }

        $ctxfields = \context_helper::get_preload_record_columns_sql('ctx');
        $sql = "SELECT c.id AS contesterid,
                       c.course AS courseid,
                       c.name AS contestername,
                       cm.id AS cmid,
                       crs.fullname AS coursefullname,
                       crs.shortname AS courseshortname,
                       crs.visible AS coursevisible,
                       {$ctxfields}
                  FROM {contester} c
                  JOIN {course} crs ON crs.id = c.course
                  JOIN {modules} m ON m.name = 'contester'
                  JOIN {course_modules} cm ON cm.module = m.id AND cm.instance = c.id AND cm.deletioninprogress = 0
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :ctxmodule
              ORDER BY crs.fullname ASC, c.name ASC, c.id ASC";

        $rows = $DB->get_records_sql($sql, ['ctxmodule' => CONTEXT_MODULE]);
        $out = [];
        foreach ($rows as $row) {
            \context_helper::preload_from_record($row);
            $cmctx = \context_module::instance((int)$row->cmid);
            if (!has_capability('mod/contester:viewallsolutions', $cmctx, $viewerid)) {
                continue;
            }
            $out[(int)$row->contesterid] = $row;
        }
        return $out;
    }

    /**
     * Fast check whether $viewerid has mod/contester:viewallsolutions in any active contester in $courseid.
     *
     * @param int $viewerid Viewer user ID.
     * @param int $courseid Course ID.
     * @return bool
     */
    public static function teacher_can_view_course_contesters(int $viewerid, int $courseid): bool {
        global $DB;

        if ($viewerid <= 0 || $courseid <= 0) {
            return false;
        }

        $ctxfields = \context_helper::get_preload_record_columns_sql('ctx');
        $sql = "SELECT c.id AS contesterid,
                       cm.id AS cmid,
                       {$ctxfields}
                  FROM {contester} c
                  JOIN {modules} m ON m.name = 'contester'
                  JOIN {course_modules} cm ON cm.module = m.id AND cm.instance = c.id AND cm.deletioninprogress = 0
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :ctxmodule
                 WHERE c.course = :courseid";

        $rows = $DB->get_records_sql($sql, [
            'ctxmodule' => CONTEXT_MODULE,
            'courseid' => $courseid,
        ]);
        foreach ($rows as $row) {
            \context_helper::preload_from_record($row);
            if (has_capability('mod/contester:viewallsolutions', \context_module::instance((int)$row->cmid), $viewerid)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Checks whether a student may view their own submissions and code links for an active contest row.
     *
     * @param object $contestrow Row with cmid, courseid, coursevisible, viewown (module context preloaded if available).
     * @param int $userid Student user ID.
     * @param array<int, \course_modinfo> $modinfocache Request-local modinfo cache keyed by courseid.
     * @return bool
     */
    public static function can_student_access_contest_row(object $contestrow, int $userid, array &$modinfocache): bool {
        $cmid = (int)($contestrow->cmid ?? 0);
        $courseid = (int)($contestrow->courseid ?? 0);
        if ($cmid <= 0 || $courseid <= 0 || $userid <= 0) {
            return false;
        }

        $cmctx = \context_module::instance($cmid);
        if (has_capability('mod/contester:viewallsolutions', $cmctx, $userid)) {
            return true;
        }

        if (empty($contestrow->viewown)) {
            return false;
        }

        $coursectx = \context_course::instance($courseid);
        if (empty($contestrow->coursevisible) && !has_capability('moodle/course:viewhiddencourses', $coursectx, $userid)) {
            return false;
        }

        if (!is_enrolled($coursectx, $userid, '', true) && !has_capability('moodle/course:view', $coursectx, $userid)) {
            return false;
        }

        if (!array_key_exists($courseid, $modinfocache)) {
            $modinfocache[$courseid] = get_fast_modinfo($courseid, $userid);
        }
        $modinfo = $modinfocache[$courseid];
        if (!isset($modinfo->cms[$cmid])) {
            return false;
        }
        return (bool)$modinfo->get_cm($cmid)->uservisible;
    }

    /**
     * Classifies contests containing $userid's submissions into clickable vs deleted vs excluded.
     *
     * @param int $userid User whose submissions are being queried.
     * @param int|null $problemdbid Optional contester_problems.dbid filter.
     * @param bool $isadmin Whether viewer holds mod/contester:editproblems.
     * @return array{
     *   clickable: array<int, \stdClass>,
     *   clickable_ids: array<int, int>,
     *   deleted_ids: array<int, int>
     * }
     */
    public static function get_self_accessible_scope(int $userid, ?int $problemdbid = null, bool $isadmin = false): array {
        global $DB;

        if ($userid <= 0) {
            return ['clickable' => [], 'clickable_ids' => [], 'deleted_ids' => []];
        }

        $params = [
            'ctxmodule' => CONTEXT_MODULE,
            'userid' => $userid,
        ];
        $problemwhere = '';
        if ($problemdbid !== null && $problemdbid > 0) {
            $problemwhere = ' AND s.problem = :dbid';
            $params['dbid'] = $problemdbid;
        }

        $ctxfields = \context_helper::get_preload_record_columns_sql('ctx');
        $sql = "SELECT DISTINCT s.contester AS contesterid,
                       c.id AS existingid,
                       c.name AS contestername,
                       c.course AS courseid,
                       c.viewown,
                       crs.fullname AS coursefullname,
                       crs.shortname AS courseshortname,
                       crs.visible AS coursevisible,
                       cm.id AS cmid,
                       cm.visible AS cmvisible,
                       {$ctxfields}
                  FROM {contester_submits} s
             LEFT JOIN {contester} c ON c.id = s.contester
             LEFT JOIN {course} crs ON crs.id = c.course
             LEFT JOIN {modules} m ON m.name = 'contester'
             LEFT JOIN {course_modules} cm ON cm.module = m.id AND cm.instance = c.id AND cm.deletioninprogress = 0
             LEFT JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :ctxmodule
                 WHERE s.student = :userid{$problemwhere}";

        $rows = $DB->get_records_sql($sql, $params);
        $clickable = [];
        $clickableids = [];
        $deletedids = [];
        $modinfocache = [];

        foreach ($rows as $row) {
            $cid = (int)$row->contesterid;
            $isdeleted = empty($row->existingid) || empty($row->cmid);
            if ($isdeleted) {
                $deletedids[] = $cid;
                continue;
            }
            if (!empty($row->ctxid)) {
                \context_helper::preload_from_record($row);
            }
            if ($isadmin || self::can_student_access_contest_row($row, $userid, $modinfocache)) {
                $clickable[$cid] = $row;
                $clickableids[] = $cid;
            }
            // Existing contests with viewown = 0 or inaccessible course/activity are silently excluded.
        }

        return [
            'clickable' => $clickable,
            'clickable_ids' => $clickableids,
            'deleted_ids' => $deletedids,
        ];
    }

    /**
     * Fetches a user's submissions to one problem across accessible contests for the problem.php panel.
     *
     * @param int $userid User ID.
     * @param int $problemdbid contester_problems.dbid.
     * @param int $currentcontesterid Active contester.id on problem.php.
     * @param bool $canedit Whether viewer holds mod/contester:editproblems.
     * @param string $mode Either 'ac' (accepted only) or 'all'.
     * @param int $limit Maximum rows returned.
     * @return array{
     *   mode: string,
     *   rows: array<int, \stdClass>,
     *   accepted_count: int,
     *   total_count: int,
     *   truncated: bool
     * }
     */
    public static function get_problem_submissions_for_user(
        int $userid,
        int $problemdbid,
        int $currentcontesterid,
        bool $canedit,
        string $mode = 'ac',
        int $limit = 50
    ): array {
        global $DB;

        $normalizedmode = ($mode === 'all') ? 'all' : 'ac';
        if ($userid <= 0 || $problemdbid <= 0) {
            return [
                'mode' => $normalizedmode,
                'rows' => [],
                'accepted_count' => 0,
                'total_count' => 0,
                'truncated' => false,
            ];
        }

        $scope = self::get_self_accessible_scope($userid, $problemdbid, $canedit);
        $allowedids = array_values(array_unique(array_merge($scope['clickable_ids'], $scope['deleted_ids'])));
        if (empty($allowedids)) {
            return [
                'mode' => $normalizedmode,
                'rows' => [],
                'accepted_count' => 0,
                'total_count' => 0,
                'truncated' => false,
            ];
        }

        $testingjoin = self::latest_testing_join_sql();
        $acceptedexpr = self::accepted_sql();
        [$cinsql, $cinparams] = $DB->get_in_or_equal($allowedids, SQL_PARAMS_NAMED, 'cid');
        $params = array_merge([
            'userid' => $userid,
            'dbid' => $problemdbid,
        ], $cinparams);

        $counts = $DB->get_record_sql(
            "SELECT COUNT(s.id) AS total_cnt,
                    SUM(CASE WHEN {$acceptedexpr} THEN 1 ELSE 0 END) AS ac_cnt
               FROM {contester_submits} s
          LEFT JOIN {contester_testings} t ON t.id = {$testingjoin}
              WHERE s.student = :userid
                AND s.problem = :dbid
                AND s.contester {$cinsql}",
            $params
        );
        $totalcount = (int)($counts->total_cnt ?? 0);
        $acceptedcount = (int)($counts->ac_cnt ?? 0);

        $modewhere = ($normalizedmode === 'ac') ? " AND {$acceptedexpr}" : '';
        $sql = "SELECT s.id,
                       s.contester,
                       s.student,
                       s.problem,
                       s.lang,
                       s.submitted_uts,
                       s.processed,
                       c.name AS contestername,
                       l.name AS langname,
                       t.id AS testing_id,
                       t.start_uts,
                       t.finish_uts,
                       t.compiled,
                       t.taken,
                       t.passed
                  FROM {contester_submits} s
             LEFT JOIN {contester} c ON c.id = s.contester
             LEFT JOIN {contester_languages} l ON l.id = s.lang
             LEFT JOIN {contester_testings} t ON t.id = {$testingjoin}
                 WHERE s.student = :userid
                   AND s.problem = :dbid
                   AND s.contester {$cinsql}{$modewhere}
              ORDER BY s.submitted_uts DESC, s.id DESC";

        $records = array_values($DB->get_records_sql($sql, $params, 0, $limit + 1));
        $truncated = count($records) > $limit;
        if ($truncated) {
            $records = array_slice($records, 0, $limit);
        }

        $clickablemap = $scope['clickable'];
        foreach ($records as $row) {
            $cid = (int)$row->contester;
            $row->is_deleted = !isset($clickablemap[$cid]);
            $row->is_current = ($currentcontesterid > 0 && $cid === $currentcontesterid);
            $row->can_view_links = isset($clickablemap[$cid]);
            $row->courseshortname = isset($clickablemap[$cid]) ? (string)$clickablemap[$cid]->courseshortname : '';
            $testing = $row->testing_id !== null ? (object)[
                'id' => (int)$row->testing_id,
                'submitid' => (int)$row->id,
                'start_uts' => (int)$row->start_uts,
                'finish_uts' => $row->finish_uts !== null ? (int)$row->finish_uts : null,
                'compiled' => $row->compiled !== null ? (int)$row->compiled : null,
                'taken' => $row->taken !== null ? (int)$row->taken : null,
                'passed' => $row->passed !== null ? (int)$row->passed : null,
            ] : null;
            $row->summary = verdict::submit_summary($row, $testing);
        }

        return [
            'mode' => $normalizedmode,
            'rows' => $records,
            'accepted_count' => $acceptedcount,
            'total_count' => $totalcount,
            'truncated' => $truncated,
        ];
    }

    /**
     * Checks whether a teacher may view the history of $targetuserid (enrolled in or submitted to teacher's contests).
     *
     * @param int $targetuserid Target student user ID.
     * @param array<int, \stdClass> $teachercontesters Result of get_teacher_contester_ids().
     * @return bool
     */
    public static function teacher_can_view_target_user(int $targetuserid, array $teachercontesters): bool {
        global $DB;

        if ($targetuserid <= 0 || empty($teachercontesters)) {
            return false;
        }

        $cids = array_keys($teachercontesters);
        [$cinsql, $cinparams] = $DB->get_in_or_equal($cids, SQL_PARAMS_NAMED, 'tcid');
        if ($DB->record_exists_select(
            'contester_submits',
            "student = :uid AND contester {$cinsql}",
            array_merge(['uid' => $targetuserid], $cinparams)
        )) {
            return true;
        }

        $courseids = [];
        foreach ($teachercontesters as $tc) {
            $courseids[(int)$tc->courseid] = (int)$tc->courseid;
        }
        foreach ($courseids as $courseid) {
            if (is_enrolled(\context_course::instance($courseid), $targetuserid)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Searches users permitted for the viewer's scope (site-wide for admin, teacher's courses/contests otherwise).
     *
     * @param string $query Search text.
     * @param bool $isadmin Whether viewer holds mod/contester:editproblems.
     * @param array<int, \stdClass> $teachercontesters Result of get_teacher_contester_ids().
     * @param int $limit Max results.
     * @return array<int, \stdClass>
     */
    public static function search_users(string $query, bool $isadmin, array $teachercontesters, int $limit = 25): array {
        global $CFG, $DB;

        $q = trim($query);
        if ($q === '') {
            return [];
        }
        if (!$isadmin && empty($teachercontesters)) {
            return [];
        }

        $pattern = '%' . $DB->sql_like_escape($q) . '%';
        $fullname1 = $DB->sql_concat('u.firstname', "' '", 'u.lastname');
        $fullname2 = $DB->sql_concat('u.lastname', "' '", 'u.firstname');

        $params = [
            'siteguest' => (int)($CFG->siteguest ?? 1),
            'q1' => $pattern,
            'q2' => $pattern,
            'q3' => $pattern,
            'q4' => $pattern,
            'q5' => $pattern,
            'q6' => $pattern,
        ];
        $wheres = [
            'u.deleted = 0',
            'u.id <> :siteguest',
            '(' .
                $DB->sql_like('u.firstname', ':q1', false, false) . ' OR ' .
                $DB->sql_like('u.lastname', ':q2', false, false) . ' OR ' .
                $DB->sql_like('u.username', ':q3', false, false) . ' OR ' .
                $DB->sql_like('u.email', ':q4', false, false) . ' OR ' .
                $DB->sql_like($fullname1, ':q5', false, false) . ' OR ' .
                $DB->sql_like($fullname2, ':q6', false, false) .
            ')',
        ];

        if (!$isadmin) {
            $cids = array_keys($teachercontesters);
            $courseids = [];
            foreach ($teachercontesters as $tc) {
                $courseids[(int)$tc->courseid] = (int)$tc->courseid;
            }
            [$cinsql, $cinparams] = $DB->get_in_or_equal($cids, SQL_PARAMS_NAMED, 'scid');
            [$crsinsql, $crsinparams] = $DB->get_in_or_equal(array_values($courseids), SQL_PARAMS_NAMED, 'scrs');
            $params = array_merge($params, $cinparams, $crsinparams);
            $wheres[] = "(EXISTS (
                              SELECT 1 FROM {contester_submits} s
                               WHERE s.student = u.id AND s.contester {$cinsql}
                          ) OR EXISTS (
                              SELECT 1 FROM {user_enrolments} ue
                                JOIN {enrol} e ON e.id = ue.enrolid
                               WHERE ue.userid = u.id AND e.courseid {$crsinsql}
                          ))";
        }

        $whereclause = implode(' AND ', $wheres);
        $sql = "SELECT u.id, u.username, u.email,
                       u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
                  FROM {user} u
                 WHERE {$whereclause}
              ORDER BY u.lastname ASC, u.firstname ASC, u.id ASC";

        return array_values($DB->get_records_sql($sql, $params, 0, $limit));
    }
}
