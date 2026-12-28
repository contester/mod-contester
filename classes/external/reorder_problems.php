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
use mod_contester\local\problem_order;

/**
 * External AJAX endpoint to persist contest problem ordering.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reorder_problems extends external_api {
    /**
     * Defines input parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module ID'),
            'order' => new external_multiple_structure(
                new external_value(PARAM_INT, 'contester_problemmap.id'),
                'Ordered list of contest problem mapping IDs'
            ),
        ]);
    }

    /**
     * Reorders mapped problems in a contest activity.
     *
     * @param int $cmid Course module ID.
     * @param array<int, int> $order Ordered list of contester_problemmap.id values.
     * @return array{order: array<int, int>}
     */
    public static function execute(int $cmid, array $order): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'order' => $order,
        ]);

        [$cm, $course, $contester, $context] = access::resolve_context((int)$params['cmid'], 0);
        unset($cm, $course);
        self::validate_context($context);
        require_capability('mod/contester:manageproblems', $context);

        $finalorder = problem_order::save_order((int)$contester->id, $params['order']);
        return ['order' => $finalorder];
    }

    /**
     * Defines the return value structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'order' => new external_multiple_structure(
                new external_value(PARAM_INT, 'contester_problemmap.id'),
                'Persisted order of contest problem mapping IDs'
            ),
        ]);
    }
}
