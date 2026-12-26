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

namespace mod_contester\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_contester\local\access;
use mod_contester\local\bridge_client;
use mod_contester\local\bridge_exception;
use mod_contester\local\verdict;

/**
 * External AJAX endpoint returning live status for submissions in a contest.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_submit_status extends external_api {
    /**
     * Defines input parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'submitids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Submission ID'),
                'List of submission IDs to query'
            ),
        ]);
    }

    /**
     * Returns live status summaries for permitted submissions.
     *
     * @param int $cmid Course module ID.
     * @param array<int, int> $submitids Submission IDs.
     * @return array{statuses: array<int, array>}
     */
    public static function execute(int $cmid, array $submitids): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'submitids' => $submitids,
        ]);

        [$cm, $course, $contester, $context] = access::resolve_context((int)$params['cmid'], 0);
        self::validate_context($context);
        require_capability('mod/contester:view', $context);

        $ids = array_values(array_unique(array_filter(array_map('intval', $params['submitids']), static fn(int $id): bool => $id > 0)));
        $ids = array_slice($ids, 0, 100);
        if (empty($ids)) {
            return ['statuses' => []];
        }

        [$insql, $inparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'sid');
        $inparams['cid'] = (int)$contester->id;
        $sql = "SELECT s.id,
                       s.contester,
                       s.student,
                       s.processed,
                       s.testing_id,
                       t.id AS tid,
                       t.compiled,
                       t.passed,
                       t.taken,
                       t.finish_uts
                  FROM {contester_submits} s
             LEFT JOIN {contester_testings} t ON t.id = COALESCE(
                       s.testing_id,
                       (SELECT MAX(t2.id) FROM {contester_testings} t2 WHERE t2.submitid = s.id)
                   )
                 WHERE s.contester = :cid
                   AND s.id {$insql}";

        $rows = $DB->get_records_sql($sql, $inparams);
        $client = null;
        $statuses = [];

        foreach ($rows as $row) {
            if (!access::can_view_submit($contester, $row, $context, (int)$USER->id)) {
                continue;
            }

            $testing = $row->tid !== null ? (object)[
                'id' => (int)$row->tid,
                'compiled' => $row->compiled,
                'passed' => $row->passed,
                'taken' => $row->taken,
                'finish_uts' => $row->finish_uts,
            ] : null;
            $summary = verdict::submit_summary($row, $testing);
            $artifactsstate = '';
            $testingid = $row->tid !== null ? (int)$row->tid : (int)($row->testing_id ?? 0);

            if ($summary['pending']) {
                try {
                    if ($client === null) {
                        $client = bridge_client::from_config();
                    }
                    $live = $client->get_submit_status((int)$row->id);
                    if (isset($live['testing_id']) && (int)$live['testing_id'] > 0) {
                        $testingid = (int)$live['testing_id'];
                    }
                    $artifactsstate = (string)($live['artifacts_state'] ?? '');
                    $livesubmit = (object)[
                        'processed' => array_key_exists('processed', $live) && $live['processed'] !== null
                            ? (int)$live['processed']
                            : (!empty($live['finished']) ? verdict::PROCESSED_DONE : $row->processed),
                    ];
                    $livetesting = (object)[
                        'compiled' => !empty($live['compiled']) ? 1 : 0,
                        'passed' => (int)($live['passed'] ?? $summary['passed']),
                        'taken' => (int)($live['taken'] ?? $summary['taken']),
                    ];
                    $summary = verdict::submit_summary($livesubmit, $livetesting);
                } catch (bridge_exception $e) {
                    // Fall back to database state on transient bridge errors.
                    $artifactsstate = 'unavailable';
                }
            }

            $statuses[] = [
                'submitid' => (int)$row->id,
                'testingid' => $testingid,
                'code' => (int)$summary['code'],
                'label' => (string)$summary['label'],
                'badge' => (string)$summary['badge'],
                'finished' => (bool)$summary['finished'],
                'pending' => (bool)$summary['pending'],
                'compiled' => (bool)$summary['compiled'],
                'passed' => (int)$summary['passed'],
                'taken' => (int)$summary['taken'],
                'artifacts_state' => $artifactsstate,
            ];
        }

        return ['statuses' => $statuses];
    }

    /**
     * Defines the return value structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'statuses' => new external_multiple_structure(
                new external_single_structure([
                    'submitid' => new external_value(PARAM_INT, 'Submission ID'),
                    'testingid' => new external_value(PARAM_INT, 'Latest testing ID'),
                    'code' => new external_value(PARAM_INT, 'Verdict code'),
                    'label' => new external_value(PARAM_TEXT, 'Localized verdict label'),
                    'badge' => new external_value(PARAM_RAW_TRIMMED, 'Bootstrap badge CSS classes'),
                    'finished' => new external_value(PARAM_BOOL, 'Whether judging has reached a terminal state'),
                    'pending' => new external_value(PARAM_BOOL, 'Whether judging is still in flight'),
                    'compiled' => new external_value(PARAM_BOOL, 'Whether compilation succeeded'),
                    'passed' => new external_value(PARAM_INT, 'Passed test count'),
                    'taken' => new external_value(PARAM_INT, 'Executed test count'),
                    'artifacts_state' => new external_value(PARAM_ALPHANUMEXT, 'Bridge artifact sync state'),
                ])
            ),
        ]);
    }
}
