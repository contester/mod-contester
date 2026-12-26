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
 * Live verdict polling module for mod_contester.
 *
 * @module     mod_contester/live_status
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax'], function(Ajax) {
    'use strict';

    var POLL_MS = 2500;
    var ERROR_POLL_MS = 5000;
    var MAX_ERRORS = 5;

    /**
     * Collects all pending submission elements in the document.
     *
     * @returns {HTMLElement[]}
     */
    function collectPending() {
        var nodes = document.querySelectorAll('[data-contester-submit-id][data-contester-pending="1"]');
        return Array.prototype.slice.call(nodes);
    }

    /**
     * Updates DOM nodes for a single returned status object.
     *
     * @param {Object} st Status payload from mod_contester_get_submit_status.
     * @returns {boolean} True if this submission reached a finished state.
     */
    function applyStatus(st) {
        var selector = '[data-contester-submit-id="' + String(st.submitid) + '"]';
        var nodes = document.querySelectorAll(selector);
        Array.prototype.forEach.call(nodes, function(el) {
            var badge = el.querySelector('[data-contester-badge]') || (el.hasAttribute('data-contester-badge') ? el : null);
            if (badge) {
                badge.className = st.badge;
                badge.textContent = st.label;
            }
            var tests = el.querySelector('[data-contester-tests]');
            if (tests) {
                if (st.taken > 0) {
                    tests.textContent = String(st.passed) + ' / ' + String(st.taken);
                } else {
                    tests.textContent = '—';
                }
            }
            if (st.finished) {
                el.setAttribute('data-contester-pending', '0');
            }
        });
        return Boolean(st.finished);
    }

    return {
        /**
         * Initializes periodic polling for in-flight submissions.
         *
         * @param {number} cmid Course module ID.
         * @param {Object} [options] Optional behavior flags ({reloadOnFinish: boolean}).
         */
        init: function(cmid, options) {
            var opts = options || {};
            var timer = null;
            var errorCount = 0;

            function schedule(delay) {
                if (timer !== null) {
                    window.clearTimeout(timer);
                }
                timer = window.setTimeout(poll, delay);
            }

            function poll() {
                var pendingNodes = collectPending();
                if (pendingNodes.length === 0) {
                    return;
                }

                var seen = {};
                var submitIds = [];
                pendingNodes.forEach(function(el) {
                    var sid = parseInt(el.getAttribute('data-contester-submit-id'), 10);
                    if (sid > 0 && !seen[sid]) {
                        seen[sid] = true;
                        submitIds.push(sid);
                    }
                });
                if (submitIds.length === 0) {
                    return;
                }

                Ajax.call([{
                    methodname: 'mod_contester_get_submit_status',
                    args: {
                        cmid: parseInt(cmid, 10),
                        submitids: submitIds
                    }
                }])[0].then(function(response) {
                    errorCount = 0;
                    var anyFinished = false;
                    var list = (response && Array.isArray(response.statuses)) ? response.statuses : [];
                    list.forEach(function(st) {
                        if (applyStatus(st)) {
                            anyFinished = true;
                        }
                    });
                    if (anyFinished && opts.reloadOnFinish) {
                        window.location.reload();
                        return;
                    }
                    if (collectPending().length > 0) {
                        schedule(POLL_MS);
                    }
                }).catch(function() {
                    errorCount += 1;
                    if (errorCount < MAX_ERRORS && collectPending().length > 0) {
                        schedule(ERROR_POLL_MS);
                    }
                });
            }

            if (collectPending().length > 0) {
                schedule(POLL_MS);
            }
        }
    };
});
