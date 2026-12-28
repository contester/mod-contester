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
 * Pure and database helpers for ordering problems within a contester instance.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class problem_order {
    /**
     * Merges a requested ordering of problemmap IDs with the current IDs in a contest.
     *
     * Unknown IDs and duplicates are ignored; any valid current IDs omitted from the
     * requested list are appended in their existing order.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param array<int, int|string> $currentids Existing contester_problemmap.id list in current order.
     * @param array<int, int|string> $requestedids Requested contester_problemmap.id list.
     * @return array<int, int>
     */
    public static function compute_reordered_ids(array $currentids, array $requestedids): array {
        $valid = [];
        $normalizedcurrent = [];
        foreach ($currentids as $rawid) {
            $id = (int)$rawid;
            if ($id > 0 && !isset($valid[$id])) {
                $valid[$id] = true;
                $normalizedcurrent[] = $id;
            }
        }

        $result = [];
        $seen = [];
        foreach ($requestedids as $rawid) {
            $id = (int)$rawid;
            if ($id > 0 && isset($valid[$id]) && !isset($seen[$id])) {
                $result[] = $id;
                $seen[$id] = true;
            }
        }

        foreach ($normalizedcurrent as $id) {
            if (!isset($seen[$id])) {
                $result[] = $id;
                $seen[$id] = true;
            }
        }

        return $result;
    }

    /**
     * Moves one problemmap ID a single step up or down in the ordered list.
     *
     * Returns the list unchanged if the target ID is absent, direction is invalid,
     * or the item is already at the boundary.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param array<int, int|string> $currentids Existing contester_problemmap.id list in current order.
     * @param int $targetid contester_problemmap.id to move.
     * @param string $direction Either 'up' or 'down'.
     * @return array<int, int>
     */
    public static function compute_moved_ids(array $currentids, int $targetid, string $direction): array {
        $list = [];
        $seen = [];
        foreach ($currentids as $rawid) {
            $id = (int)$rawid;
            if ($id > 0 && !isset($seen[$id])) {
                $list[] = $id;
                $seen[$id] = true;
            }
        }

        if ($targetid <= 0 || ($direction !== 'up' && $direction !== 'down')) {
            return $list;
        }

        $idx = array_search($targetid, $list, true);
        if ($idx === false) {
            return $list;
        }

        $swapidx = ($direction === 'up') ? ($idx - 1) : ($idx + 1);
        if ($swapidx < 0 || $swapidx >= count($list)) {
            return $list;
        }

        $tmp = $list[$idx];
        $list[$idx] = $list[$swapidx];
        $list[$swapidx] = $tmp;

        return $list;
    }

    /**
     * Returns contester_problemmap.id values for a contest in display order.
     *
     * @param int $contesterid Contester instance ID.
     * @return array<int, int>
     */
    public static function get_mapped_ids(int $contesterid): array {
        global $DB;

        if ($contesterid <= 0) {
            return [];
        }

        $records = $DB->get_records(
            'contester_problemmap',
            ['contesterid' => $contesterid],
            'sortorder ASC, id ASC',
            'id'
        );
        return array_values(array_map('intval', array_keys($records)));
    }

    /**
     * Adds a problem mapping to the end of a contest if not already present.
     *
     * @param int $contesterid Contester instance ID.
     * @param int $problemid contester_problems.id.
     * @return bool True if inserted, false if already mapped.
     */
    public static function add_problem(int $contesterid, int $problemid): bool {
        global $DB;

        if ($contesterid <= 0 || $problemid <= 0) {
            return false;
        }

        if ($DB->record_exists('contester_problemmap', ['contesterid' => $contesterid, 'problemid' => $problemid])) {
            return false;
        }

        $maxsort = (int)$DB->get_field_sql(
            'SELECT COALESCE(MAX(sortorder), 0) FROM {contester_problemmap} WHERE contesterid = ?',
            [$contesterid]
        );
        $DB->insert_record('contester_problemmap', (object)[
            'contesterid' => $contesterid,
            'problemid' => $problemid,
            'sortorder' => $maxsort + 1,
        ]);
        return true;
    }

    /**
     * Persists a contiguous 1..N ordering for a contest's mapped problems.
     *
     * @param int $contesterid Contester instance ID.
     * @param array<int, int|string> $orderedmapids Requested contester_problemmap.id order.
     * @return array<int, int> Resulting persisted contester_problemmap.id order.
     */
    public static function save_order(int $contesterid, array $orderedmapids): array {
        global $DB;

        if ($contesterid <= 0) {
            return [];
        }

        $tx = $DB->start_delegated_transaction();
        $rows = $DB->get_records(
            'contester_problemmap',
            ['contesterid' => $contesterid],
            'sortorder ASC, id ASC',
            'id, sortorder'
        );
        $currentids = array_values(array_map('intval', array_keys($rows)));
        $finalorder = self::compute_reordered_ids($currentids, $orderedmapids);

        $pos = 1;
        foreach ($finalorder as $mapid) {
            $currentsort = isset($rows[$mapid]) ? (int)$rows[$mapid]->sortorder : 0;
            if ($currentsort !== $pos) {
                $DB->set_field('contester_problemmap', 'sortorder', $pos, [
                    'id' => $mapid,
                    'contesterid' => $contesterid,
                ]);
            }
            $pos++;
        }

        $tx->allow_commit();
        return $finalorder;
    }

    /**
     * Moves one mapped problem one position up or down and persists the new order.
     *
     * @param int $contesterid Contester instance ID.
     * @param int $mapid contester_problemmap.id to move.
     * @param string $direction Either 'up' or 'down'.
     * @return bool True if the order changed.
     */
    public static function move(int $contesterid, int $mapid, string $direction): bool {
        if ($contesterid <= 0 || $mapid <= 0) {
            return false;
        }

        $current = self::get_mapped_ids($contesterid);
        $moved = self::compute_moved_ids($current, $mapid, $direction);
        if ($moved === $current) {
            return false;
        }

        self::save_order($contesterid, $moved);
        return true;
    }

    /**
     * Computes prev/current/next navigation metadata for an ordered contest problem list.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param array<int, array|object> $problems Ordered problems containing pm_id (or id), name, and optional dbid.
     * @param int $currentmapid Active contester_problemmap.id.
     * @return array{
     *   index: int,
     *   total: int,
     *   prev: ?array{pm_id: int, dbid: int, name: string, number: int},
     *   current: ?array{pm_id: int, dbid: int, name: string, number: int},
     *   next: ?array{pm_id: int, dbid: int, name: string, number: int},
     *   items: array<int, array{pm_id: int, dbid: int, name: string, number: int}>
     * }
     */
    public static function compute_navigation(array $problems, int $currentmapid): array {
        $items = [];
        $index = -1;
        $num = 1;
        foreach ($problems as $row) {
            $arr = is_object($row) ? get_object_vars($row) : $row;
            $pmid = isset($arr['pm_id']) ? (int)$arr['pm_id'] : (int)($arr['id'] ?? 0);
            if ($pmid <= 0) {
                continue;
            }
            $item = [
                'pm_id' => $pmid,
                'dbid' => (int)($arr['dbid'] ?? 0),
                'name' => (string)($arr['name'] ?? ''),
                'number' => $num,
            ];
            if ($pmid === $currentmapid && $index === -1) {
                $index = count($items);
            }
            $items[] = $item;
            $num++;
        }

        $total = count($items);
        return [
            'index' => $index,
            'total' => $total,
            'prev' => ($index > 0) ? $items[$index - 1] : null,
            'current' => ($index >= 0 && $index < $total) ? $items[$index] : null,
            'next' => ($index >= 0 && $index + 1 < $total) ? $items[$index + 1] : null,
            'items' => $items,
        ];
    }

    /**
     * Compacts sortorder values for a contest to contiguous 1..N.
     *
     * @param int $contesterid Contester instance ID.
     * @return void
     */
    public static function normalize(int $contesterid): void {
        if ($contesterid <= 0) {
            return;
        }
        self::save_order($contesterid, self::get_mapped_ids($contesterid));
    }
}
