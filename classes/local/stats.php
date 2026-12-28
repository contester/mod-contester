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
 * Pure and database helpers for programming language submission statistics.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class stats {
    /**
     * Normalizes grouped per-language SQL rows into sorted metrics with percentages and totals.
     *
     * Archived/disabled languages (langdisplay === null) are kept individually.
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param array<int, object|array> $rawrows Rows with langid, langname, langext, langdisplay, total_submits, accepted_submits, unique_users.
     * @param int $overalluniqueusers Distinct user count across the whole filtered scope.
     * @return array{
     *   rows: array<int, array{
     *     langid: int,
     *     name: string,
     *     ext: string,
     *     archived: bool,
     *     total_submits: int,
     *     share_pct: float,
     *     accepted_submits: int,
     *     ac_pct: float,
     *     unique_users: int
     *   }>,
     *   totals: array{total_submits: int, accepted_submits: int, ac_pct: float, unique_users: int}
     * }
     */
    public static function build_language_rows(array $rawrows, int $overalluniqueusers): array {
        $totalsubmits = 0;
        $totalaccepted = 0;
        $normalized = [];

        foreach ($rawrows as $row) {
            $arr = is_object($row) ? get_object_vars($row) : $row;
            $langid = (int)($arr['langid'] ?? 0);
            $rawname = trim((string)($arr['langname'] ?? ''));
            $name = $rawname !== '' ? $rawname : ('#' . $langid);
            $ext = (string)($arr['langext'] ?? '');
            $archived = !array_key_exists('langdisplay', $arr) || $arr['langdisplay'] === null;
            $total = max(0, (int)($arr['total_submits'] ?? 0));
            $accepted = max(0, (int)($arr['accepted_submits'] ?? 0));
            $unique = max(0, (int)($arr['unique_users'] ?? 0));

            $totalsubmits += $total;
            $totalaccepted += $accepted;
            $normalized[] = [
                'langid' => $langid,
                'name' => $name,
                'ext' => $ext,
                'archived' => $archived,
                'total_submits' => $total,
                'share_pct' => 0.0,
                'accepted_submits' => $accepted,
                'ac_pct' => $total > 0 ? round(($accepted / $total) * 100.0, 1) : 0.0,
                'unique_users' => $unique,
            ];
        }

        foreach ($normalized as &$item) {
            $item['share_pct'] = $totalsubmits > 0
                ? round(($item['total_submits'] / $totalsubmits) * 100.0, 1)
                : 0.0;
        }
        unset($item);

        usort($normalized, static function (array $a, array $b): int {
            if ($a['total_submits'] !== $b['total_submits']) {
                return $b['total_submits'] <=> $a['total_submits'];
            }
            $cmp = strcmp($a['name'], $b['name']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return $a['langid'] <=> $b['langid'];
        });

        return [
            'rows' => $normalized,
            'totals' => [
                'total_submits' => $totalsubmits,
                'accepted_submits' => $totalaccepted,
                'ac_pct' => $totalsubmits > 0 ? round(($totalaccepted / $totalsubmits) * 100.0, 1) : 0.0,
                'unique_users' => max(0, $overalluniqueusers),
            ],
        ];
    }

    /**
     * Builds a year x language breakdown matrix from grouped SQL rows.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param array<int, object|array> $rawrows Rows with year, langid, langname, langext, langdisplay, total_submits, accepted_submits, unique_users.
     * @param array<int, int> $yearuniqueusers Map of year => distinct user count in that year.
     * @return array{
     *   years_asc: array<int, int>,
     *   years_desc: array<int, int>,
     *   languages: array<int, array{langid: int, name: string, ext: string, archived: bool, total_submits: int}>,
     *   matrix: array<int, array<int, array{total_submits: int, share_pct: float, accepted_submits: int, ac_pct: float, unique_users: int}>>,
     *   year_totals: array<int, array{total_submits: int, accepted_submits: int, ac_pct: float, unique_users: int}>
     * }
     */
    public static function build_yearly_breakdown(array $rawrows, array $yearuniqueusers): array {
        $yearset = [];
        $languages = [];
        $rawmatrix = [];
        $yeartotals = [];

        foreach ($rawrows as $row) {
            $arr = is_object($row) ? get_object_vars($row) : $row;
            $year = (int)($arr['year'] ?? 0);
            if ($year <= 0) {
                continue;
            }
            $langid = (int)($arr['langid'] ?? 0);
            $rawname = trim((string)($arr['langname'] ?? ''));
            $name = $rawname !== '' ? $rawname : ('#' . $langid);
            $ext = (string)($arr['langext'] ?? '');
            $archived = !array_key_exists('langdisplay', $arr) || $arr['langdisplay'] === null;
            $total = max(0, (int)($arr['total_submits'] ?? 0));
            $accepted = max(0, (int)($arr['accepted_submits'] ?? 0));
            $unique = max(0, (int)($arr['unique_users'] ?? 0));

            $yearset[$year] = true;
            if (!isset($languages[$langid])) {
                $languages[$langid] = [
                    'langid' => $langid,
                    'name' => $name,
                    'ext' => $ext,
                    'archived' => $archived,
                    'total_submits' => 0,
                ];
            }
            $languages[$langid]['total_submits'] += $total;

            if (!isset($yeartotals[$year])) {
                $yeartotals[$year] = [
                    'total_submits' => 0,
                    'accepted_submits' => 0,
                    'ac_pct' => 0.0,
                    'unique_users' => max(0, (int)($yearuniqueusers[$year] ?? 0)),
                ];
            }
            $yeartotals[$year]['total_submits'] += $total;
            $yeartotals[$year]['accepted_submits'] += $accepted;

            $rawmatrix[$year][$langid] = [
                'total_submits' => $total,
                'share_pct' => 0.0,
                'accepted_submits' => $accepted,
                'ac_pct' => $total > 0 ? round(($accepted / $total) * 100.0, 1) : 0.0,
                'unique_users' => $unique,
            ];
        }

        $yearsasc = array_keys($yearset);
        sort($yearsasc, SORT_NUMERIC);
        $yearsdesc = array_reverse($yearsasc);

        $matrix = [];
        foreach ($yearsasc as $year) {
            $ytotal = $yeartotals[$year]['total_submits'];
            $yacc = $yeartotals[$year]['accepted_submits'];
            $yeartotals[$year]['ac_pct'] = $ytotal > 0 ? round(($yacc / $ytotal) * 100.0, 1) : 0.0;
            $matrix[$year] = [];
            foreach ($rawmatrix[$year] as $langid => $cell) {
                $cell['share_pct'] = $ytotal > 0 ? round(($cell['total_submits'] / $ytotal) * 100.0, 1) : 0.0;
                $matrix[$year][$langid] = $cell;
            }
        }

        $langlist = array_values($languages);
        usort($langlist, static function (array $a, array $b): int {
            if ($a['total_submits'] !== $b['total_submits']) {
                return $b['total_submits'] <=> $a['total_submits'];
            }
            $cmp = strcmp($a['name'], $b['name']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return $a['langid'] <=> $b['langid'];
        });

        return [
            'years_asc' => $yearsasc,
            'years_desc' => $yearsdesc,
            'languages' => $langlist,
            'matrix' => $matrix,
            'year_totals' => $yeartotals,
        ];
    }

    /**
     * Returns a DB-specific SQL expression extracting calendar year from s.submitted_uts, or null to use PHP bucketing.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param string $dbfamily Moodle $DB->get_dbfamily() value.
     * @return string|null
     */
    public static function year_sql_expr(string $dbfamily): ?string {
        return match ($dbfamily) {
            'postgres' => 'CAST(EXTRACT(YEAR FROM to_timestamp(s.submitted_uts)) AS INTEGER)',
            'mysql' => 'YEAR(FROM_UNIXTIME(s.submitted_uts))',
            default => null,
        };
    }

    /**
     * Builds JOIN/WHERE/params for optional time window, course, and contest filters.
     *
     * Avoids inner-joining {contester} when unfiltered so deleted-contest history stays counted.
     *
     * @param int $fromuts Inclusive lower timestamp bound (0 = none).
     * @param int $touts Exclusive upper timestamp bound (0 = none).
     * @param int $courseid Optional course.id filter (0 = all).
     * @param int $contesterid Optional contester.id filter (0 = all).
     * @return array{0: string, 1: string, 2: array<string, mixed>}
     */
    private static function build_scope_sql(int $fromuts, int $touts, int $courseid, int $contesterid): array {
        $joins = '';
        $wheres = ['1 = 1'];
        $params = [];

        if ($courseid > 0) {
            $joins = 'JOIN {contester} c ON c.id = s.contester';
            $wheres[] = 'c.course = :courseid';
            $params['courseid'] = $courseid;
        }
        if ($contesterid > 0) {
            $wheres[] = 's.contester = :contesterid';
            $params['contesterid'] = $contesterid;
        }
        if ($fromuts > 0) {
            $wheres[] = 's.submitted_uts >= :fromuts';
            $params['fromuts'] = $fromuts;
        }
        if ($touts > 0) {
            $wheres[] = 's.submitted_uts < :touts';
            $params['touts'] = $touts;
        }

        return [$joins, implode(' AND ', $wheres), $params];
    }

    /**
     * Queries aggregated language metrics over the given time window and scope.
     *
     * @param int $fromuts Inclusive start timestamp (0 = all time).
     * @param int $touts Exclusive end timestamp (0 = unbounded).
     * @param int $courseid Optional course filter (0 = whole site).
     * @param int $contesterid Optional contest filter (0 = whole site/course).
     * @return array
     */
    public static function get_language_stats(
        int $fromuts = 0,
        int $touts = 0,
        int $courseid = 0,
        int $contesterid = 0
    ): array {
        global $DB;

        [$joins, $whereclause, $params] = self::build_scope_sql($fromuts, $touts, $courseid, $contesterid);
        $testingjoin = user_history::latest_testing_join_sql();
        $acceptedexpr = user_history::accepted_sql();

        $rawrows = $DB->get_records_sql(
            "SELECT s.lang AS langid,
                    l.name AS langname,
                    l.ext AS langext,
                    l.display AS langdisplay,
                    COUNT(s.id) AS total_submits,
                    SUM(CASE WHEN {$acceptedexpr} THEN 1 ELSE 0 END) AS accepted_submits,
                    COUNT(DISTINCT s.student) AS unique_users
               FROM {contester_submits} s
               {$joins}
          LEFT JOIN {contester_languages} l ON l.id = s.lang
          LEFT JOIN {contester_testings} t ON t.id = {$testingjoin}
              WHERE {$whereclause}
           GROUP BY s.lang, l.name, l.ext, l.display",
            $params
        );

        $overallunique = (int)$DB->get_field_sql(
            "SELECT COUNT(DISTINCT s.student)
               FROM {contester_submits} s
               {$joins}
              WHERE {$whereclause}",
            $params
        );

        return self::build_language_rows(array_values($rawrows), $overallunique);
    }

    /**
     * Queries per-calendar-year language submission statistics across the selected scope.
     *
     * @param int $courseid Optional course filter (0 = whole site).
     * @param int $contesterid Optional contest filter (0 = whole site/course).
     * @return array
     */
    public static function get_yearly_language_stats(int $courseid = 0, int $contesterid = 0): array {
        global $DB;

        [$joins, $whereclause, $params] = self::build_scope_sql(0, 0, $courseid, $contesterid);
        $whereclause .= ' AND s.submitted_uts > 0';
        $testingjoin = user_history::latest_testing_join_sql();
        $acceptedexpr = user_history::accepted_sql();
        $yearexpr = self::year_sql_expr($DB->get_dbfamily());

        if ($yearexpr !== null) {
            $rawrows = [];
            $rs = $DB->get_recordset_sql(
                "SELECT {$yearexpr} AS year,
                        s.lang AS langid,
                        l.name AS langname,
                        l.ext AS langext,
                        l.display AS langdisplay,
                        COUNT(s.id) AS total_submits,
                        SUM(CASE WHEN {$acceptedexpr} THEN 1 ELSE 0 END) AS accepted_submits,
                        COUNT(DISTINCT s.student) AS unique_users
                   FROM {contester_submits} s
                   {$joins}
              LEFT JOIN {contester_languages} l ON l.id = s.lang
              LEFT JOIN {contester_testings} t ON t.id = {$testingjoin}
                  WHERE {$whereclause}
               GROUP BY {$yearexpr}, s.lang, l.name, l.ext, l.display",
                $params
            );
            foreach ($rs as $row) {
                $rawrows[] = $row;
            }
            $rs->close();

            $yearunique = $DB->get_records_sql_menu(
                "SELECT {$yearexpr} AS year, COUNT(DISTINCT s.student) AS cnt
                   FROM {contester_submits} s
                   {$joins}
                  WHERE {$whereclause}
               GROUP BY {$yearexpr}",
                $params
            );
            $yearuniquemap = [];
            foreach ($yearunique as $yr => $cnt) {
                $yearuniquemap[(int)$yr] = (int)$cnt;
            }

            return self::build_yearly_breakdown($rawrows, $yearuniquemap);
        }

        // Portable fallback for non-PostgreSQL/MySQL DB families.
        $bounds = $DB->get_record_sql(
            "SELECT MIN(s.submitted_uts) AS minuts, MAX(s.submitted_uts) AS maxuts
               FROM {contester_submits} s
               {$joins}
              WHERE {$whereclause}",
            $params
        );
        if (!$bounds || empty($bounds->minuts) || empty($bounds->maxuts)) {
            return self::build_yearly_breakdown([], []);
        }

        $minyear = (int)gmdate('Y', (int)$bounds->minuts);
        $maxyear = (int)gmdate('Y', (int)$bounds->maxuts);
        $tz = new \DateTimeZone('UTC');
        $rawrows = [];
        $yearuniquemap = [];

        for ($yr = $minyear; $yr <= $maxyear; $yr++) {
            $yfrom = (new \DateTimeImmutable(sprintf('%04d-01-01 00:00:00', $yr), $tz))->getTimestamp();
            $yto = (new \DateTimeImmutable(sprintf('%04d-01-01 00:00:00', $yr + 1), $tz))->getTimestamp();
            $yrstats = self::get_language_stats($yfrom, $yto, $courseid, $contesterid);
            if ($yrstats['totals']['total_submits'] === 0) {
                continue;
            }
            $yearuniquemap[$yr] = $yrstats['totals']['unique_users'];
            foreach ($yrstats['rows'] as $row) {
                $rawrows[] = [
                    'year' => $yr,
                    'langid' => $row['langid'],
                    'langname' => $row['name'],
                    'langext' => $row['ext'],
                    'langdisplay' => $row['archived'] ? null : 1,
                    'total_submits' => $row['total_submits'],
                    'accepted_submits' => $row['accepted_submits'],
                    'unique_users' => $row['unique_users'],
                ];
            }
        }

        return self::build_yearly_breakdown($rawrows, $yearuniquemap);
    }

    /**
     * Loads course and contest dropdown options for the statistics filter form.
     *
     * @param int $courseid Optional selected course.id to narrow the contest list.
     * @return array{courses: array<int, string>, contests: array<int, string>}
     */
    public static function get_filter_options(int $courseid = 0): array {
        global $DB;

        $courserows = $DB->get_records_sql(
            "SELECT DISTINCT crs.id, crs.fullname
               FROM {contester} c
               JOIN {course} crs ON crs.id = c.course
           ORDER BY crs.fullname ASC, crs.id ASC"
        );
        $courses = [];
        foreach ($courserows as $row) {
            $courses[(int)$row->id] = (string)$row->fullname;
        }

        $params = [];
        $where = '';
        if ($courseid > 0) {
            $where = 'WHERE c.course = :courseid';
            $params['courseid'] = $courseid;
        }
        $contestrows = $DB->get_records_sql(
            "SELECT c.id, c.name, crs.shortname
               FROM {contester} c
               JOIN {course} crs ON crs.id = c.course
               {$where}
           ORDER BY crs.shortname ASC, c.name ASC, c.id ASC",
            $params
        );
        $contests = [];
        foreach ($contestrows as $row) {
            $contests[(int)$row->id] = (string)$row->shortname . ': ' . (string)$row->name;
        }

        return [
            'courses' => $courses,
            'contests' => $contests,
        ];
    }
}
