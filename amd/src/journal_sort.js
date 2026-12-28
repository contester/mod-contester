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
 * Progressive-enhancement client-side sorting for the contester journal table.
 *
 * Uses declarative Invoker Commands (command="--sort") with a feature-detected
 * click fallback, Intl.Collator, and moveBefore() (with appendChild fallback).
 *
 * @module     mod_contester/journal_sort
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    'use strict';

    /**
     * Reorders existing table rows in place without recreating nodes.
     *
     * @param {HTMLTableSectionElement} tbody
     * @param {HTMLTableRowElement[]} orderedRows
     */
    function reorderRows(tbody, orderedRows) {
        var useMoveBefore = 'moveBefore' in Element.prototype;
        orderedRows.forEach(function(row) {
            if (useMoveBefore) {
                tbody.moveBefore(row, null);
            } else {
                tbody.appendChild(row);
            }
        });
    }

    /**
     * Formats the localized live-region announcement string.
     *
     * @param {string} template
     * @param {string} column
     * @param {string} direction
     * @param {number} count
     * @returns {string}
     */
    function formatStatus(template, column, direction, count) {
        if (!template) {
            return 'Sorted by ' + column + ', ' + direction + ', ' + String(count) + ' rows';
        }
        return template
            .replace('{$a->column}', column)
            .replace('{$a->direction}', direction)
            .replace('{$a->count}', String(count));
    }

    return {
        /**
         * Initializes sortable column headers and filter select synchronization.
         *
         * @param {string} tableId ID of the journal table element.
         * @param {string} statusId ID of the polite role="status" container.
         * @param {string} selectId ID of the sort dropdown in the filter form.
         * @param {string} statusTemplate Localized status template using Moodle placeholders.
         */
        init: function(tableId, statusId, selectId, statusTemplate) {
            var table = document.getElementById(tableId);
            if (!table || !table.tHead || !table.tHead.rows.length || !table.tBodies.length) {
                return;
            }
            var tbody = table.tBodies[0];
            var statusEl = document.getElementById(statusId);
            var sortSelect = selectId ? document.getElementById(selectId) : null;
            var recalcSort = document.getElementById('recalc-sort');
            var recalcDir = document.getElementById('recalc-dir');
            var lang = document.documentElement.lang || undefined;
            var collator = new Intl.Collator(lang, {numeric: true, sensitivity: 'base'});

            function compareNames(a, b) {
                var cmp = collator.compare(a.name, b.name);
                if (cmp !== 0) {
                    return cmp;
                }
                return a.uid - b.uid;
            }

            function readRowData(row) {
                return {
                    row: row,
                    name: row.dataset.sortName || (row.cells[0] ? row.cells[0].textContent.trim() : ''),
                    solved: parseFloat(row.dataset.sortSolved || '0') || 0,
                    points: parseFloat(row.dataset.sortPoints || '0') || 0,
                    uid: parseInt(row.dataset.sortUid || '0', 10) || 0
                };
            }

            function applySort(th, direction, updateFocus) {
                if (!th) {
                    return;
                }
                var key = th.dataset.sortKey || 'name';
                var factor = (direction === 'descending') ? -1 : 1;
                var shortDir = (direction === 'descending') ? 'desc' : 'asc';

                Array.prototype.forEach.call(table.tHead.rows[0].cells, function(header) {
                    header.removeAttribute('aria-sort');
                });
                th.setAttribute('aria-sort', direction);

                var entries = Array.prototype.map.call(tbody.rows, readRowData);
                entries.sort(function(a, b) {
                    var cmp = 0;
                    if (key === 'solved') {
                        cmp = a.solved - b.solved;
                        if (cmp !== 0) {
                            return factor * cmp;
                        }
                        cmp = a.points - b.points;
                        if (cmp !== 0) {
                            return factor * cmp;
                        }
                        return compareNames(a, b);
                    }
                    if (key === 'points') {
                        cmp = a.points - b.points;
                        if (cmp !== 0) {
                            return factor * cmp;
                        }
                        cmp = a.solved - b.solved;
                        if (cmp !== 0) {
                            return factor * cmp;
                        }
                        return compareNames(a, b);
                    }
                    return factor * compareNames(a, b);
                });

                var orderedRows = entries.map(function(entry) {
                    return entry.row;
                });
                reorderRows(tbody, orderedRows);

                if (sortSelect && sortSelect.value !== key) {
                    sortSelect.value = key;
                }
                if (recalcSort) {
                    recalcSort.value = key;
                }
                if (recalcDir) {
                    recalcDir.value = shortDir;
                }

                try {
                    var currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.set('sort', key);
                    currentUrl.searchParams.set('dir', shortDir);
                    window.history.replaceState(null, '', currentUrl.toString());
                } catch (err) {
                    // Ignore History API errors in restricted environments.
                }

                var btn = th.querySelector('button.contester-sort-btn');
                if (updateFocus && btn) {
                    btn.focus({preventScroll: true});
                }
                if (statusEl) {
                    var label = btn ? btn.textContent.trim() : th.textContent.trim();
                    statusEl.textContent = formatStatus(statusTemplate, label, direction, orderedRows.length);
                }
            }

            function sortByButton(button) {
                var th = button.closest('th');
                if (!th) {
                    return;
                }
                var current = th.getAttribute('aria-sort');
                var direction;
                if (current === 'ascending') {
                    direction = 'descending';
                } else if (current === 'descending') {
                    direction = 'ascending';
                } else {
                    direction = th.dataset.defaultDir || 'ascending';
                }
                applySort(th, direction, true);
            }

            table.addEventListener('command', function(event) {
                if (event.command === '--sort' && event.source) {
                    sortByButton(event.source);
                }
            });

            // Only attach click fallback when native Invoker Commands are missing;
            // supporting browsers also fire `command`, so unconditional click would toggle twice.
            if (!('commandForElement' in HTMLButtonElement.prototype)) {
                var buttons = table.tHead.querySelectorAll('button[command="--sort"]');
                Array.prototype.forEach.call(buttons, function(button) {
                    button.addEventListener('click', function() {
                        sortByButton(button);
                    });
                });
            }

            if (sortSelect) {
                sortSelect.addEventListener('change', function() {
                    var desiredKey = sortSelect.value || 'name';
                    var targetTh = table.tHead.querySelector('th[data-sort-key="' + desiredKey + '"]');
                    if (targetTh) {
                        var defaultDir = targetTh.dataset.defaultDir || (desiredKey === 'name' ? 'ascending' : 'descending');
                        applySort(targetTh, defaultDir, false);
                    }
                });
            }
        }
    };
});
