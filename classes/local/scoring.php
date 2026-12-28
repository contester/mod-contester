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
 * Pure scoring calculations, journal queries, and Moodle gradebook updates.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scoring {
    public const GRADEMODE_ATTEMPT_DECAY = 0;
    public const GRADEMODE_SOLVED_COUNT = 1;
    public const GRADEMODE_BEST_RATIO = 2;

    /**
     * Computes legacy attempt-decay points for one submission.
     *
     * @param int $attempts Zero-based count of prior submissions for the same problem.
     * @param int $passed Number of passed tests.
     * @param int $taken Number of executed tests.
     * @return float
     */
    public static function calculate_points(int $attempts, int $passed, int $taken): float {
        if ($taken <= 0) {
            return 0.0;
        }
        $base = max(30 - $attempts, 15);
        if ($taken > $passed) {
            return round($base * $passed / $taken / 1.5, 2);
        }
        return (float)round($base, 0);
    }

    /**
     * Aggregates all attempts by one student on one problem.
     *
     * Preserves legacy points semantics: "+ $points" when full pass,
     * "- ($passed/$taken)" otherwise; chooses highest points among full passes
     * (tie-breaking on earliest attempt) and highest points among non-full passes.
     *
     * @param array<int, array|object> $attempts Attempts with id, submitted_uts, compiled, passed, taken, processed.
     * @return array{
     *   attempted: bool,
     *   has_attempts: bool,
     *   correct: bool,
     *   points: float,
     *   passed: int,
     *   taken: int,
     *   ratio: float,
     *   sid: int,
     *   text: string,
     *   attempts: int,
     *   pending: bool
     * }
     */
    public static function aggregate_problem_attempts(array $attempts): array {
        $normalized = [];
        foreach ($attempts as $row) {
            $arr = is_object($row) ? get_object_vars($row) : $row;
            $normalized[] = [
                'id' => (int)($arr['id'] ?? 0),
                'submitted_uts' => (int)($arr['submitted_uts'] ?? 0),
                'compiled' => !empty($arr['compiled']),
                'passed' => (int)($arr['passed'] ?? 0),
                'taken' => (int)($arr['taken'] ?? 0),
                'processed' => array_key_exists('processed', $arr) && $arr['processed'] !== null
                    ? (int)$arr['processed']
                    : verdict::PROCESSED_DONE,
                'explicit_attempts' => array_key_exists('attempts', $arr) ? (int)$arr['attempts'] : null,
            ];
        }

        usort($normalized, static function (array $a, array $b): int {
            if ($a['submitted_uts'] !== $b['submitted_uts']) {
                return $a['submitted_uts'] <=> $b['submitted_uts'];
            }
            return $a['id'] <=> $b['id'];
        });

        $totalattempts = count($normalized);
        $hasgraded = false;
        $correct = false;
        $pending = false;

        $bestpts = 0.0;
        $bestpassed = 0;
        $besttaken = 0;
        $bestsid = 0;
        $bestratio = 0.0;
        $bestfullpts = -1.0;
        $bestfullsid = 0;
        $bestfulltaken = 0;
        $bestfullpassed = 0;

        foreach ($normalized as $idx => $att) {
            if ($att['processed'] === verdict::QUEUED || $att['processed'] === verdict::PROCESSED_TESTING) {
                $pending = true;
                continue;
            }
            if ($att['processed'] !== verdict::PROCESSED_DONE) {
                continue;
            }
            if (!$att['compiled'] || $att['taken'] <= 0) {
                continue;
            }

            $prior = $att['explicit_attempts'] !== null ? max(0, $att['explicit_attempts']) : $idx;
            $pts = self::calculate_points($prior, $att['passed'], $att['taken']);
            $ratio = max(0.0, min(1.0, $att['passed'] / $att['taken']));
            $hasgraded = true;

            if ($att['passed'] >= $att['taken']) {
                $correct = true;
                if ($pts > $bestfullpts) {
                    $bestfullpts = $pts;
                    $bestfullsid = $att['id'];
                    $bestfulltaken = $att['taken'];
                    $bestfullpassed = $att['passed'];
                }
                $bestratio = 1.0;
            } else {
                if ($ratio > $bestratio) {
                    $bestratio = $ratio;
                }
                if (!$correct) {
                    $isbetter = ($bestsid === 0)
                        || ($pts > $bestpts)
                        || ($pts === $bestpts && $ratio > ($besttaken > 0 ? $bestpassed / $besttaken : 0.0));
                    if ($isbetter) {
                        $bestpts = $pts;
                        $bestpassed = $att['passed'];
                        $besttaken = $att['taken'];
                        $bestsid = $att['id'];
                    }
                }
            }
        }

        if ($correct) {
            $ptstext = (floor($bestfullpts) == $bestfullpts)
                ? (string)(int)$bestfullpts
                : (string)$bestfullpts;
            return [
                'attempted' => true,
                'has_attempts' => true,
                'correct' => true,
                'points' => $bestfullpts,
                'passed' => $bestfullpassed,
                'taken' => $bestfulltaken,
                'ratio' => 1.0,
                'sid' => $bestfullsid,
                'text' => '+ ' . $ptstext,
                'attempts' => $totalattempts,
                'pending' => $pending,
            ];
        }

        if ($hasgraded) {
            return [
                'attempted' => true,
                'has_attempts' => true,
                'correct' => false,
                'points' => $bestpts,
                'passed' => $bestpassed,
                'taken' => $besttaken,
                'ratio' => $bestratio,
                'sid' => $bestsid,
                'text' => '- (' . $bestpassed . '/' . $besttaken . ')',
                'attempts' => $totalattempts,
                'pending' => $pending,
            ];
        }

        return [
            'attempted' => false,
            'has_attempts' => $totalattempts > 0,
            'correct' => false,
            'points' => 0.0,
            'passed' => 0,
            'taken' => 0,
            'ratio' => 0.0,
            'sid' => 0,
            'text' => '',
            'attempts' => $totalattempts,
            'pending' => $pending,
        ];
    }

    /**
     * Computes a contest grade scaled to $maxgrade from per-problem aggregates.
     *
     * @param array<int|string, array> $perproblem Output entries of aggregate_problem_attempts().
     * @param int $totalproblems Total number of problems in the contest.
     * @param int $grademode One of GRADEMODE_* constants.
     * @param float $maxgrade Gradebook maximum value.
     * @return float|null Null when no graded attempts exist or contest has no problems/grade.
     */
    public static function compute_contest_grade(
        array $perproblem,
        int $totalproblems,
        int $grademode,
        float $maxgrade
    ): ?float {
        if ($totalproblems <= 0 || $maxgrade <= 0.0 || empty($perproblem)) {
            return null;
        }

        $anyattempted = false;
        foreach ($perproblem as $entry) {
            if (!empty($entry['attempted'])) {
                $anyattempted = true;
                break;
            }
        }
        if (!$anyattempted) {
            return null;
        }

        $raw = match ($grademode) {
            self::GRADEMODE_SOLVED_COUNT => (static function (array $items, int $total, float $max): float {
                $solved = 0;
                foreach ($items as $item) {
                    if (!empty($item['correct'])) {
                        $solved++;
                    }
                }
                return ($solved / $total) * $max;
            })($perproblem, $totalproblems, $maxgrade),

            self::GRADEMODE_BEST_RATIO => (static function (array $items, int $total, float $max): float {
                $sum = 0.0;
                foreach ($items as $item) {
                    $ratio = (float)($item['ratio'] ?? 0.0);
                    $sum += max(0.0, min(1.0, $ratio));
                }
                return ($sum / $total) * $max;
            })($perproblem, $totalproblems, $maxgrade),

            default => (static function (array $items, int $total, float $max): float {
                $sum = 0.0;
                foreach ($items as $item) {
                    $sum += max(0.0, (float)($item['points'] ?? 0.0));
                }
                $maxraw = $total * 30.0;
                return ($sum / $maxraw) * $max;
            })($perproblem, $totalproblems, $maxgrade),
        };

        return round(max(0.0, min($maxgrade, $raw)), 2);
    }

    /**
     * Compares two Moodle user objects alphabetically by lastname, firstname, then id.
     *
     * Uses PHP intl Collator (ru_RU, case-insensitive) when available so Cyrillic
     * ordering matches natural Russian alphabetical order.
     *
     * @param \stdClass $a First user record.
     * @param \stdClass $b Second user record.
     * @return int
     */
    private static function compare_user_names(\stdClass $a, \stdClass $b): int {
        static $collator = null;
        static $collatorchecked = false;
        if (!$collatorchecked) {
            $collatorchecked = true;
            if (class_exists(\Collator::class)) {
                $col = \Collator::create('ru_RU');
                if ($col !== null) {
                    $col->setStrength(\Collator::SECONDARY);
                    $collator = $col;
                }
            }
        }

        $cmpstr = static function (string $left, string $right) use ($collator): int {
            if ($collator !== null) {
                $res = $collator->compare($left, $right);
                if ($res !== false) {
                    return $res;
                }
            }
            $l = function_exists('mb_strtolower') ? mb_strtolower($left, 'UTF-8') : strtolower($left);
            $r = function_exists('mb_strtolower') ? mb_strtolower($right, 'UTF-8') : strtolower($right);
            return strcmp($l, $r);
        };

        $cmp = $cmpstr((string)($a->lastname ?? ''), (string)($b->lastname ?? ''));
        if ($cmp !== 0) {
            return $cmp;
        }
        $cmp = $cmpstr((string)($a->firstname ?? ''), (string)($b->firstname ?? ''));
        if ($cmp !== 0) {
            return $cmp;
        }
        return ((int)($a->id ?? 0)) <=> ((int)($b->id ?? 0));
    }

    /**
     * Sorts journal rows returned by get_contest_journal() while preserving user ID keys.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param array<int, array{user: \stdClass, problems: array<int, array>, solved: int, total_points: float}> $journal Journal rows.
     * @param string $sort One of 'name' (default), 'solved', or 'points'.
     * @param string $dir Optional direction: 'asc' or 'desc'. Defaults to 'asc' for 'name' and 'desc' for numeric columns.
     * @return array<int, array{user: \stdClass, problems: array<int, array>, solved: int, total_points: float}>
     */
    public static function sort_journal_entries(array $journal, string $sort = 'name', string $dir = ''): array {
        if ($sort !== 'solved' && $sort !== 'points') {
            $sort = 'name';
        }
        if ($dir !== 'asc' && $dir !== 'desc') {
            $dir = ($sort === 'name') ? 'asc' : 'desc';
        }
        $factor = ($dir === 'desc') ? -1 : 1;

        uasort($journal, static function (array $a, array $b) use ($sort, $factor): int {
            if ($sort === 'solved') {
                $cmp = ((int)($a['solved'] ?? 0)) <=> ((int)($b['solved'] ?? 0));
                if ($cmp !== 0) {
                    return $factor * $cmp;
                }
                $cmp = ((float)($a['total_points'] ?? 0.0)) <=> ((float)($b['total_points'] ?? 0.0));
                if ($cmp !== 0) {
                    return $factor * $cmp;
                }
                return self::compare_user_names($a['user'], $b['user']);
            }
            if ($sort === 'points') {
                $cmp = ((float)($a['total_points'] ?? 0.0)) <=> ((float)($b['total_points'] ?? 0.0));
                if ($cmp !== 0) {
                    return $factor * $cmp;
                }
                $cmp = ((int)($a['solved'] ?? 0)) <=> ((int)($b['solved'] ?? 0));
                if ($cmp !== 0) {
                    return $factor * $cmp;
                }
                return self::compare_user_names($a['user'], $b['user']);
            }
            return $factor * self::compare_user_names($a['user'], $b['user']);
        });

        return $journal;
    }

    /**
     * Fetches journal rows for all students matching the filter in one batch query.
     *
     * @param \stdClass $contester Contester record.
     * @param array<int, \stdClass> $problems Problem records (each containing ->dbid).
     * @param int $groupid Moodle group ID (0 for all).
     * @param int $fromuts Optional start unix timestamp (0 for none).
     * @param int $touts Optional end unix timestamp (0 for none).
     * @return array<int, array{user: \stdClass, problems: array<int, array>, solved: int, total_points: float}>
     */
    public static function get_contest_journal(
        \stdClass $contester,
        array $problems,
        int $groupid,
        int $fromuts,
        int $touts
    ): array {
        global $DB;

        if (empty($problems)) {
            return [];
        }

        $dbids = [];
        foreach ($problems as $problem) {
            $dbids[] = (int)$problem->dbid;
        }
        [$pinsql, $pinparams] = $DB->get_in_or_equal($dbids, SQL_PARAMS_NAMED, 'pdb');

        $params = array_merge(['contesterid' => (int)$contester->id], $pinparams);
        $wheres = [
            's.contester = :contesterid',
            "s.problem {$pinsql}",
        ];
        $groupjoin = '';
        if ($groupid > 0) {
            $groupjoin = 'JOIN {groups_members} gm ON gm.userid = s.student AND gm.groupid = :groupid';
            $params['groupid'] = $groupid;
        }
        if ($fromuts > 0) {
            $wheres[] = 's.submitted_uts >= :fromuts';
            $params['fromuts'] = $fromuts;
        }
        if ($touts > 0) {
            $wheres[] = 's.submitted_uts <= :touts';
            $params['touts'] = $touts;
        }

        $whereclause = implode(' AND ', $wheres);
        $sql = "SELECT s.id,
                       s.student,
                       s.problem,
                       s.submitted_uts,
                       s.processed,
                       t.compiled,
                       t.passed,
                       t.taken,
                       u.firstname,
                       u.lastname,
                       u.firstnamephonetic,
                       u.lastnamephonetic,
                       u.middlename,
                       u.alternatename,
                       u.email
                  FROM {contester_submits} s
                  {$groupjoin}
             LEFT JOIN {contester_testings} t ON t.id = COALESCE(
                       s.testing_id,
                       (SELECT MAX(t2.id) FROM {contester_testings} t2 WHERE t2.submitid = s.id)
                   )
                  JOIN {user} u ON u.id = s.student
                 WHERE {$whereclause}
              ORDER BY u.lastname ASC, u.firstname ASC, s.submitted_uts ASC, s.id ASC";

        $byuser = [];
        $users = [];
        $rs = $DB->get_recordset_sql($sql, $params);
        foreach ($rs as $row) {
            $uid = (int)$row->student;
            $dbid = (int)$row->problem;
            if (!isset($users[$uid])) {
                $user = new \stdClass();
                $user->id = $uid;
                $user->firstname = $row->firstname;
                $user->lastname = $row->lastname;
                $user->firstnamephonetic = $row->firstnamephonetic;
                $user->lastnamephonetic = $row->lastnamephonetic;
                $user->middlename = $row->middlename;
                $user->alternatename = $row->alternatename;
                $user->email = $row->email;
                $users[$uid] = $user;
            }
            $byuser[$uid][$dbid][] = [
                'id' => (int)$row->id,
                'submitted_uts' => (int)$row->submitted_uts,
                'processed' => $row->processed !== null ? (int)$row->processed : null,
                'compiled' => !empty($row->compiled),
                'passed' => (int)($row->passed ?? 0),
                'taken' => (int)($row->taken ?? 0),
            ];
        }
        $rs->close();

        $journal = [];
        foreach ($users as $uid => $user) {
            $perproblem = [];
            $solved = 0;
            $totalpoints = 0.0;
            foreach ($dbids as $dbid) {
                $agg = self::aggregate_problem_attempts($byuser[$uid][$dbid] ?? []);
                $perproblem[$dbid] = $agg;
                if ($agg['correct']) {
                    $solved++;
                }
                $totalpoints += $agg['points'];
            }
            $journal[$uid] = [
                'user' => $user,
                'problems' => $perproblem,
                'solved' => $solved,
                'total_points' => round($totalpoints, 2),
            ];
        }
        return $journal;
    }

    /**
     * Fetches aggregated status per problem dbid for a single user in one query.
     *
     * @param int $contesterid Contester instance ID.
     * @param int $userid User ID.
     * @param array<int, int> $problemdbids Problem dbids.
     * @return array<int, array>
     */
    public static function get_user_problem_statuses(int $contesterid, int $userid, array $problemdbids): array {
        global $DB;

        if (empty($problemdbids) || $userid <= 0) {
            return [];
        }

        $dbids = array_values(array_unique(array_map('intval', $problemdbids)));
        [$pinsql, $pinparams] = $DB->get_in_or_equal($dbids, SQL_PARAMS_NAMED, 'pdb');
        $params = array_merge([
            'contesterid' => $contesterid,
            'userid' => $userid,
        ], $pinparams);

        $sql = "SELECT s.id,
                       s.problem,
                       s.submitted_uts,
                       s.processed,
                       t.compiled,
                       t.passed,
                       t.taken
                  FROM {contester_submits} s
             LEFT JOIN {contester_testings} t ON t.id = COALESCE(
                       s.testing_id,
                       (SELECT MAX(t2.id) FROM {contester_testings} t2 WHERE t2.submitid = s.id)
                   )
                 WHERE s.contester = :contesterid
                   AND s.student = :userid
                   AND s.problem {$pinsql}
              ORDER BY s.submitted_uts ASC, s.id ASC";

        $grouped = [];
        $rs = $DB->get_recordset_sql($sql, $params);
        foreach ($rs as $row) {
            $grouped[(int)$row->problem][] = [
                'id' => (int)$row->id,
                'submitted_uts' => (int)$row->submitted_uts,
                'processed' => $row->processed !== null ? (int)$row->processed : null,
                'compiled' => !empty($row->compiled),
                'passed' => (int)($row->passed ?? 0),
                'taken' => (int)($row->taken ?? 0),
            ];
        }
        $rs->close();

        $out = [];
        foreach ($dbids as $dbid) {
            $out[$dbid] = self::aggregate_problem_attempts($grouped[$dbid] ?? []);
        }
        return $out;
    }

    /**
     * Updates native Moodle gradebook records for one user or all participants.
     *
     * @param \stdClass $contester Contester record.
     * @param int $userid Specific user ID or 0 for all users with submissions.
     * @param bool $nullifnone Pass null grade if no graded attempts exist.
     * @return void
     */
    public static function update_grades(\stdClass $contester, int $userid = 0, bool $nullifnone = true): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/gradelib.php');

        $maxgrade = (int)($contester->grade ?? 100);
        if ($maxgrade <= 0) {
            return;
        }

        $problems = $DB->get_records_sql(
            'SELECT p.id, p.dbid
               FROM {contester_problemmap} pm
               JOIN {contester_problems} p ON p.id = pm.problemid
              WHERE pm.contesterid = :cid',
            ['cid' => (int)$contester->id]
        );
        $totalproblems = count($problems);
        if ($totalproblems === 0) {
            return;
        }
        $dbids = [];
        foreach ($problems as $problem) {
            $dbids[] = (int)$problem->dbid;
        }

        $grademode = (int)($contester->grademode ?? self::GRADEMODE_ATTEMPT_DECAY);
        $grades = [];

        if ($userid > 0) {
            $statuses = self::get_user_problem_statuses((int)$contester->id, $userid, $dbids);
            $raw = self::compute_contest_grade($statuses, $totalproblems, $grademode, (float)$maxgrade);
            if ($raw !== null || $nullifnone) {
                $grades[$userid] = (object)[
                    'userid' => $userid,
                    'rawgrade' => $raw,
                ];
            }
        } else {
            $journal = self::get_contest_journal($contester, $problems, 0, 0, 0);
            foreach ($journal as $uid => $entry) {
                $raw = self::compute_contest_grade($entry['problems'], $totalproblems, $grademode, (float)$maxgrade);
                if ($raw !== null || $nullifnone) {
                    $grades[$uid] = (object)[
                        'userid' => $uid,
                        'rawgrade' => $raw,
                    ];
                }
            }
        }

        grade_update(
            'mod/contester',
            $contester->course,
            'mod',
            'contester',
            $contester->id,
            0,
            $grades
        );
    }
}
