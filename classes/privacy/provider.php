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

namespace mod_contester\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\core_userlist_provider;
use core_privacy\local\request\helper;
use core_privacy\local\request\plugin\provider as plugin_provider;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy API provider for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    plugin_provider,
    core_userlist_provider {

    /**
     * Describes personal data stored by mod_contester.
     *
     * @param collection $collection Metadata collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'contester_submits',
            [
                'contester' => 'privacy:metadata:contester_submits:contester',
                'student' => 'privacy:metadata:contester_submits:student',
                'problem' => 'privacy:metadata:contester_submits:problem',
                'lang' => 'privacy:metadata:contester_submits:lang',
                'iomethod' => 'privacy:metadata:contester_submits:iomethod',
                'submitted_uts' => 'privacy:metadata:contester_submits:submitted_uts',
                'processed' => 'privacy:metadata:contester_submits:processed',
                'source_size' => 'privacy:metadata:contester_submits:source_size',
                'source_digest' => 'privacy:metadata:contester_submits:source_digest',
            ],
            'privacy:metadata:contester_submits'
        );

        $collection->add_database_table(
            'contester_testings',
            [
                'submitid' => 'privacy:metadata:contester_testings:submitid',
                'start_uts' => 'privacy:metadata:contester_testings:start_uts',
                'finish_uts' => 'privacy:metadata:contester_testings:finish_uts',
                'compiled' => 'privacy:metadata:contester_testings:compiled',
                'taken' => 'privacy:metadata:contester_testings:taken',
                'passed' => 'privacy:metadata:contester_testings:passed',
            ],
            'privacy:metadata:contester_testings'
        );

        $collection->add_database_table(
            'contester_results',
            [
                'testingid' => 'privacy:metadata:contester_results:testingid',
                'test' => 'privacy:metadata:contester_results:test',
                'result' => 'privacy:metadata:contester_results:result',
                'timex' => 'privacy:metadata:contester_results:timex',
                'memory' => 'privacy:metadata:contester_results:memory',
                'testerexitcode' => 'privacy:metadata:contester_results:testerexitcode',
            ],
            'privacy:metadata:contester_results'
        );

        $collection->add_external_location_link(
            'bridge_moodle',
            [
                'user_id' => 'privacy:metadata:bridge_moodle:user_id',
                'source' => 'privacy:metadata:bridge_moodle:source',
            ],
            'privacy:metadata:bridge_moodle'
        );

        return $collection;
    }

    /**
     * Returns module contexts containing data for the specified user.
     *
     * @param int $userid User ID.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $sql = 'SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {contester} c ON c.id = cm.instance
                  JOIN {contester_submits} s ON s.contester = c.id
                 WHERE s.student = :userid';

        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_MODULE,
            'modname' => 'contester',
            'userid' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Finds users who have submitted data within a module context.
     *
     * @param userlist $userlist User list to populate.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }

        $sql = 'SELECT s.student
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {contester} c ON c.id = cm.instance
                  JOIN {contester_submits} s ON s.contester = c.id
                 WHERE cm.id = :cmid';

        $userlist->add_from_sql('student', $sql, [
            'modname' => 'contester',
            'cmid' => $context->instanceid,
        ]);
    }

    /**
     * Exports all user submission metadata and test results for approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        if ($contextlist->count() === 0) {
            return;
        }

        $user = $contextlist->get_user();
        [$insql, $inparams] = $DB->get_in_or_equal($contextlist->get_contextids(), SQL_PARAMS_NAMED, 'ctx');
        $params = array_merge($inparams, [
            'contextlevel' => CONTEXT_MODULE,
            'modname' => 'contester',
            'userid' => $user->id,
        ]);

        $sql = "SELECT s.id,
                       s.contester,
                       s.problem,
                       s.lang,
                       s.iomethod,
                       s.submitted_uts,
                       s.processed,
                       s.testing_id,
                       s.source_size,
                       s.source_digest,
                       ctx.id AS contextid
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {contester} c ON c.id = cm.instance
                  JOIN {contester_submits} s ON s.contester = c.id
                 WHERE ctx.id {$insql}
                   AND s.student = :userid
              ORDER BY ctx.id, s.submitted_uts ASC, s.id ASC";

        $submits = $DB->get_records_sql($sql, $params);
        $bycontext = [];
        foreach ($submits as $submit) {
            $bycontext[(int)$submit->contextid][] = $submit;
        }

        foreach ($bycontext as $contextid => $items) {
            $context = \context::instance_by_id($contextid);
            $contextdata = helper::get_context_data($context, $user);
            $exported = [];

            foreach ($items as $submit) {
                $testings = $DB->get_records('contester_testings', ['submitid' => $submit->id], 'id ASC');
                $testingexport = [];
                foreach ($testings as $testing) {
                    $results = $DB->get_records(
                        'contester_results',
                        ['testingid' => $testing->id],
                        'test ASC',
                        'id, test, result, timex, memory, testerexitcode, processed_uts'
                    );
                    $resexport = [];
                    foreach ($results as $r) {
                        $resexport[] = [
                            'test' => (int)$r->test,
                            'result' => (int)$r->result,
                            'timex' => $r->timex !== null ? (int)$r->timex : null,
                            'memory' => $r->memory !== null ? (int)$r->memory : null,
                            'testerexitcode' => $r->testerexitcode !== null ? (int)$r->testerexitcode : null,
                            'processed_at' => transform::datetime((int)$r->processed_uts),
                        ];
                    }
                    $testingexport[] = [
                        'id' => (int)$testing->id,
                        'start_at' => transform::datetime((int)$testing->start_uts),
                        'finish_at' => $testing->finish_uts !== null ? transform::datetime((int)$testing->finish_uts) : null,
                        'compiled' => transform::yesno(!empty($testing->compiled)),
                        'taken' => $testing->taken !== null ? (int)$testing->taken : null,
                        'passed' => $testing->passed !== null ? (int)$testing->passed : null,
                        'results' => $resexport,
                    ];
                }

                $exported[] = [
                    'id' => (int)$submit->id,
                    'problem_dbid' => (int)$submit->problem,
                    'lang_id' => (int)$submit->lang,
                    'iomethod' => (int)$submit->iomethod,
                    'submitted_at' => transform::datetime((int)$submit->submitted_uts),
                    'processed' => $submit->processed !== null ? (int)$submit->processed : null,
                    'source_size' => $submit->source_size !== null ? (int)$submit->source_size : null,
                    'source_digest' => $submit->source_digest,
                    'testings' => $testingexport,
                ];
            }

            $contextdata->submissions = $exported;
            writer::with_context($context)->export_data([], $contextdata);
        }
    }

    /**
     * Deletes all user submissions in the given module context.
     *
     * @param \context $context Context to purge.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('contester', $context->instanceid);
        if (!$cm) {
            return;
        }

        $submitids = $DB->get_fieldset_select('contester_submits', 'id', 'contester = :cid', ['cid' => $cm->instance]);
        self::delete_submits($submitids);
    }

    /**
     * Deletes user submissions for the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        if ($contextlist->count() === 0) {
            return;
        }
        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('contester', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $submitids = $DB->get_fieldset_select(
                'contester_submits',
                'id',
                'contester = :cid AND student = :uid',
                ['cid' => $cm->instance, 'uid' => $userid]
            );
            self::delete_submits($submitids);
        }
    }

    /**
     * Deletes data for multiple approved users in a single context.
     *
     * @param approved_userlist $userlist Approved users.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('contester', $context->instanceid);
        if (!$cm) {
            return;
        }
        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }

        [$uinsql, $uinparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'uid');
        $uinparams['cid'] = (int)$cm->instance;
        $submitids = $DB->get_fieldset_select(
            'contester_submits',
            'id',
            "contester = :cid AND student {$uinsql}",
            $uinparams
        );
        self::delete_submits($submitids);
    }

    /**
     * Deletes submits and their cascading testing and result rows.
     *
     * @param array<int, int|string> $submitids Submission IDs.
     * @return void
     */
    private static function delete_submits(array $submitids): void {
        global $DB;

        if (empty($submitids)) {
            return;
        }
        $ids = array_map('intval', $submitids);
        [$sinsql, $sinparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'sid');
        $testingids = $DB->get_fieldset_select('contester_testings', 'id', "submitid {$sinsql}", $sinparams);
        if (!empty($testingids)) {
            [$tinsql, $tinparams] = $DB->get_in_or_equal($testingids, SQL_PARAMS_NAMED, 'tid');
            $DB->delete_records_select('contester_results', "testingid {$tinsql}", $tinparams);
            $DB->delete_records_select('contester_testings', "id {$tinsql}", $tinparams);
        }
        $DB->delete_records_select('contester_submits', "id {$sinsql}", $sinparams);
    }
}
