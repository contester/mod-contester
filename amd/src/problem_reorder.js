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
 * Accessible drag-and-drop, keyboard grab-move-drop, and button reordering
 * for mapped contest problems with debounced AJAX persistence.
 *
 * @module     mod_contester/problem_reorder
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax'], function(Ajax) {
    'use strict';

    var SAVE_DEBOUNCE_MS = 350;

    /**
     * Checks whether the user prefers reduced motion.
     *
     * @returns {boolean}
     */
    function prefersReducedMotion() {
        return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    /**
     * Formats Moodle-style {$a} or {$a->prop} placeholders.
     *
     * @param {string} template
     * @param {Object|string} data
     * @returns {string}
     */
    function formatMsg(template, data) {
        if (!template) {
            return '';
        }
        if (typeof data === 'string') {
            return template.replace('{$a}', data);
        }
        var out = template;
        Object.keys(data).forEach(function(k) {
            out = out.replace('{$a->' + k + '}', String(data[k]));
        });
        return out;
    }

    /**
     * Moves an existing row before refRow (or to the end when refRow is null).
     *
     * @param {HTMLTableSectionElement} tbody
     * @param {HTMLTableRowElement} row
     * @param {HTMLTableRowElement|null} refRow
     */
    function moveRowDom(tbody, row, refRow) {
        if ('moveBefore' in Element.prototype) {
            tbody.moveBefore(row, refRow);
        } else if (refRow) {
            refRow.before(row);
        } else {
            tbody.appendChild(row);
        }
    }

    /**
     * Finishes any running WAAPI animations on an element.
     *
     * @param {HTMLElement} el
     */
    function finishAnimations(el) {
        if (typeof el.getAnimations === 'function') {
            el.getAnimations().forEach(function(anim) {
                anim.finish();
            });
        }
    }

    /**
     * Animates an element from its old rect to its new rect using translate (FLIP).
     *
     * @param {HTMLElement} el
     * @param {DOMRect} oldRect
     * @param {Function} [onDone]
     */
    function animateFlip(el, oldRect, onDone) {
        if (prefersReducedMotion() || typeof el.animate !== 'function') {
            if (onDone) {
                onDone();
            }
            return;
        }
        var newRect = el.getBoundingClientRect();
        var dx = oldRect.left - newRect.left;
        var dy = oldRect.top - newRect.top;
        if (Math.abs(dx) < 0.5 && Math.abs(dy) < 0.5) {
            if (onDone) {
                onDone();
            }
            return;
        }
        var anim = el.animate(
            [
                {translate: dx + 'px ' + dy + 'px'},
                {translate: '0px 0px'}
            ],
            {
                duration: 180,
                easing: 'cubic-bezier(0.2, 0, 0, 1)'
            }
        );
        if (onDone) {
            anim.onfinish = onDone;
            anim.oncancel = onDone;
        }
    }

    /**
     * Captures bounding rects for all row children in a tbody.
     *
     * @param {HTMLTableSectionElement} tbody
     * @returns {Map<HTMLTableRowElement, DOMRect>}
     */
    function snapshotRects(tbody) {
        var map = new Map();
        Array.prototype.forEach.call(tbody.rows, function(row) {
            finishAnimations(row);
            map.set(row, row.getBoundingClientRect());
        });
        return map;
    }

    /**
     * Plays FLIP transitions for all moved sibling rows.
     *
     * @param {HTMLTableSectionElement} tbody
     * @param {Map<HTMLTableRowElement, DOMRect>} oldRects
     * @param {HTMLTableRowElement|null} skipRow
     */
    function playSiblingFlip(tbody, oldRects, skipRow) {
        if (prefersReducedMotion()) {
            return;
        }
        Array.prototype.forEach.call(tbody.rows, function(row) {
            if (row === skipRow) {
                return;
            }
            var oldRect = oldRects.get(row);
            if (oldRect) {
                animateFlip(row, oldRect);
            }
        });
    }

    return {
        /**
         * Initializes reordering on the mapped problems tbody.
         *
         * @param {string} tbodyId ID of the tbody element.
         * @param {string} statusId ID of the visible save-status element.
         * @param {string} liveId ID of the visually hidden polite announcer.
         * @param {number} cmid Course module ID.
         * @param {Object} strings Localized status messages.
         */
        init: function(tbodyId, statusId, liveId, cmid, strings) {
            var tbody = document.getElementById(tbodyId);
            if (!tbody) {
                return;
            }
            var statusEl = document.getElementById(statusId);
            var liveEl = document.getElementById(liveId);
            var msgs = strings || {};
            var hasMoveBefore = 'moveBefore' in Element.prototype;
            var saveTimer = null;
            var liveTimer = null;
            var dragState = null;
            var grabbed = null;
            var ignoreBlur = false;

            function setSaveStatus(text, isError) {
                if (!statusEl) {
                    return;
                }
                statusEl.textContent = text;
                statusEl.className = isError ? 'small text-danger ms-auto' : 'small text-muted ms-auto';
            }

            function announce(text) {
                if (!liveEl || !text) {
                    return;
                }
                if (liveTimer !== null) {
                    window.clearTimeout(liveTimer);
                    liveTimer = null;
                }
                liveEl.textContent = '';
                var delay = hasMoveBefore ? 30 : 500;
                liveTimer = window.setTimeout(function() {
                    liveEl.textContent = text;
                    liveTimer = null;
                }, delay);
            }

            function getRows() {
                return Array.prototype.slice.call(tbody.rows);
            }

            function getOrderIds() {
                return getRows().map(function(row) {
                    return parseInt(row.dataset.mapid || '0', 10);
                }).filter(function(n) {
                    return n > 0;
                });
            }

            function renumberAndSyncControls() {
                var rows = getRows();
                var lastIdx = rows.length - 1;
                rows.forEach(function(row, idx) {
                    var posEl = row.querySelector('.contester-problem-pos');
                    if (posEl) {
                        posEl.textContent = String(idx + 1);
                    }
                    var upBtn = row.querySelector('.contester-move-up');
                    if (upBtn) {
                        upBtn.disabled = (idx === 0);
                    }
                    var downBtn = row.querySelector('.contester-move-down');
                    if (downBtn) {
                        downBtn.disabled = (idx === lastIdx);
                    }
                });
            }

            function scheduleSave() {
                if (saveTimer !== null) {
                    window.clearTimeout(saveTimer);
                }
                setSaveStatus(msgs.saving || 'Saving…', false);
                saveTimer = window.setTimeout(function() {
                    saveTimer = null;
                    Ajax.call([{
                        methodname: 'mod_contester_reorder_problems',
                        args: {
                            cmid: parseInt(cmid, 10),
                            order: getOrderIds()
                        }
                    }])[0].then(function() {
                        setSaveStatus(msgs.saved || 'Saved.', false);
                    }).catch(function(err) {
                        var detail = (err && (err.message || err.error)) ? String(err.message || err.error) : 'error';
                        setSaveStatus(formatMsg(msgs.failed || 'Save failed: {$a}', detail), true);
                    });
                }, SAVE_DEBOUNCE_MS);
            }

            function clearDropMarker() {
                tbody.removeAttribute('data-drop');
                tbody.style.removeProperty('--drop-x');
                tbody.style.removeProperty('--drop-y');
                tbody.style.removeProperty('--drop-w');
                tbody.style.removeProperty('--drop-h');
            }

            /**
             * Finds the drop target reference row using layout midpoints
             * (immune to in-flight CSS translates and pointer capture redirects).
             *
             * @param {number} clientY
             * @returns {HTMLTableRowElement|null}
             */
            function findDropRef(clientY) {
                var rows = getRows();
                for (var i = 0; i < rows.length; i++) {
                    var row = rows[i];
                    var op = row.offsetParent;
                    if (!op) {
                        continue;
                    }
                    var opTop = op.getBoundingClientRect().top + op.clientTop;
                    var midY = opTop + row.offsetTop + (row.offsetHeight / 2);
                    if (clientY < midY) {
                        return row;
                    }
                }
                return null;
            }

            function updateDropMarker(item, refRow) {
                if (refRow === item || refRow === item.nextElementSibling) {
                    clearDropMarker();
                    return;
                }
                var tbodyRect = tbody.getBoundingClientRect();
                var y;
                if (refRow) {
                    var prev = refRow.previousElementSibling;
                    var refTop = refRow.getBoundingClientRect().top;
                    if (prev) {
                        y = (prev.getBoundingClientRect().bottom + refTop) / 2;
                    } else {
                        y = refTop;
                    }
                } else {
                    var last = tbody.lastElementChild;
                    y = last ? last.getBoundingClientRect().bottom : tbodyRect.bottom;
                }
                tbody.setAttribute('data-drop', 'true');
                tbody.style.setProperty('--drop-x', tbodyRect.left + 'px');
                tbody.style.setProperty('--drop-y', y + 'px');
                tbody.style.setProperty('--drop-w', tbodyRect.width + 'px');
                tbody.style.setProperty('--drop-h', '2px');
            }

            function getRowName(row) {
                return row.dataset.problemName || '';
            }

            function getRowPosition(row) {
                return getRows().indexOf(row) + 1;
            }

            function endPointerDrag(commit) {
                if (!dragState) {
                    return;
                }
                var state = dragState;
                dragState = null;

                document.removeEventListener('pointermove', onPointerMove);
                document.removeEventListener('pointerup', onPointerUp);
                document.removeEventListener('pointercancel', onPointerCancel);
                document.removeEventListener('keydown', onDragKeyDown);
                state.handle.removeEventListener('lostpointercapture', onLostPointerCapture);

                clearDropMarker();
                document.documentElement.classList.remove('contester-dragging');

                var item = state.item;
                var releasedRect = item.getBoundingClientRect();
                var didMove = commit && (state.dropRef !== item) && (state.dropRef !== item.nextElementSibling);

                if (didMove) {
                    var oldRects = snapshotRects(tbody);
                    item.style.translate = '';
                    moveRowDom(tbody, item, state.dropRef);
                    renumberAndSyncControls();
                    item.scrollIntoView({block: 'nearest', inline: 'nearest'});
                    playSiblingFlip(tbody, oldRects, item);
                    finishAnimations(item);
                    animateFlip(item, releasedRect, function() {
                        if (!dragState || dragState.item !== item) {
                            item.classList.remove('contester-row-dragging');
                        }
                    });
                    state.handle.focus({preventScroll: true});
                    announce(formatMsg(msgs.moved, {
                        name: getRowName(item),
                        pos: getRowPosition(item),
                        total: getRows().length
                    }));
                    scheduleSave();
                } else {
                    item.style.translate = '';
                    if (!commit) {
                        item.scrollIntoView({block: 'nearest', inline: 'nearest'});
                        announce(formatMsg(msgs.cancelled, {name: getRowName(item)}));
                    }
                    finishAnimations(item);
                    animateFlip(item, releasedRect, function() {
                        if (!dragState || dragState.item !== item) {
                            item.classList.remove('contester-row-dragging');
                        }
                    });
                }

                try {
                    if (state.handle.hasPointerCapture(state.pointerId)) {
                        state.handle.releasePointerCapture(state.pointerId);
                    }
                } catch (err) {
                    // Ignore if capture was already lost.
                }
            }

            function onPointerMove(event) {
                if (!dragState || event.pointerId !== dragState.pointerId) {
                    return;
                }
                var tbodyRect = tbody.getBoundingClientRect();
                var clampedY = Math.max(tbodyRect.top, Math.min(tbodyRect.bottom, event.clientY));
                var dy = clampedY - dragState.startY + (window.scrollY - dragState.startScrollY);
                dragState.item.style.translate = '0px ' + dy + 'px';
                dragState.dropRef = findDropRef(clampedY);
                updateDropMarker(dragState.item, dragState.dropRef);
            }

            function onPointerUp(event) {
                if (!dragState || event.pointerId !== dragState.pointerId) {
                    return;
                }
                endPointerDrag(true);
            }

            function onPointerCancel(event) {
                if (!dragState || event.pointerId !== dragState.pointerId) {
                    return;
                }
                endPointerDrag(false);
            }

            function onLostPointerCapture(event) {
                if (!dragState || event.pointerId !== dragState.pointerId) {
                    return;
                }
                if (dragState.reestablishing) {
                    return;
                }
                endPointerDrag(false);
            }

            function onDragKeyDown(event) {
                if (dragState && event.key === 'Escape') {
                    event.preventDefault();
                    endPointerDrag(false);
                }
            }

            function finishKeyboardGrab(restoreOrder) {
                if (!grabbed) {
                    return;
                }
                var state = grabbed;
                grabbed = null;
                state.handle.setAttribute('aria-pressed', 'false');
                state.item.classList.remove('contester-row-grabbed');

                if (restoreOrder) {
                    var oldRects = snapshotRects(tbody);
                    state.originalOrder.forEach(function(row) {
                        moveRowDom(tbody, row, null);
                    });
                    renumberAndSyncControls();
                    state.item.scrollIntoView({block: 'nearest', inline: 'nearest'});
                    playSiblingFlip(tbody, oldRects, null);
                    state.handle.focus({preventScroll: true});
                    announce(formatMsg(msgs.cancelled, {name: getRowName(state.item)}));
                } else {
                    announce(formatMsg(msgs.dropped, {
                        name: getRowName(state.item),
                        pos: getRowPosition(state.item),
                        total: getRows().length
                    }));
                    var changed = getRows().some(function(r, idx) {
                        return r !== state.originalOrder[idx];
                    });
                    if (changed) {
                        scheduleSave();
                    }
                }
            }

            function stepRow(row, direction, focusTargetSelector) {
                var target = (direction === 'up') ? row.previousElementSibling : row.nextElementSibling;
                if (!target) {
                    return false;
                }
                var oldRects = snapshotRects(tbody);
                ignoreBlur = true;
                if (direction === 'up') {
                    moveRowDom(tbody, row, target);
                } else {
                    moveRowDom(tbody, row, target.nextElementSibling);
                }
                renumberAndSyncControls();
                row.scrollIntoView({block: 'nearest', inline: 'nearest'});
                playSiblingFlip(tbody, oldRects, null);

                var focusEl = focusTargetSelector ? row.querySelector(focusTargetSelector) : null;
                if (focusEl && focusEl.disabled) {
                    var altSelector = (focusTargetSelector === '.contester-move-up')
                        ? '.contester-move-down'
                        : '.contester-move-up';
                    focusEl = row.querySelector(altSelector) || row.querySelector('.contester-drag-handle');
                }
                if (focusEl) {
                    focusEl.focus({preventScroll: true});
                }
                window.setTimeout(function() {
                    ignoreBlur = false;
                }, 0);

                announce(formatMsg(msgs.moved, {
                    name: getRowName(row),
                    pos: getRowPosition(row),
                    total: getRows().length
                }));
                return true;
            }

            tbody.addEventListener('pointerdown', function(event) {
                if (event.button !== 0 || dragState) {
                    return;
                }
                var handle = event.target.closest('.contester-drag-handle');
                if (!handle || !tbody.contains(handle)) {
                    return;
                }
                var row = handle.closest('tr.contester-problem-row');
                if (!row) {
                    return;
                }
                if (grabbed) {
                    finishKeyboardGrab(false);
                }
                event.preventDefault();
                finishAnimations(row);

                dragState = {
                    pointerId: event.pointerId,
                    handle: handle,
                    item: row,
                    startY: event.clientY,
                    startScrollY: window.scrollY,
                    dropRef: row.nextElementSibling,
                    reestablishing: false
                };

                row.classList.add('contester-row-dragging');
                document.documentElement.classList.add('contester-dragging');
                handle.setPointerCapture(event.pointerId);
                handle.addEventListener('lostpointercapture', onLostPointerCapture);
                document.addEventListener('pointermove', onPointerMove);
                document.addEventListener('pointerup', onPointerUp);
                document.addEventListener('pointercancel', onPointerCancel);
                document.addEventListener('keydown', onDragKeyDown);
            });

            tbody.addEventListener('click', function(event) {
                var upBtn = event.target.closest('.contester-move-up');
                var downBtn = event.target.closest('.contester-move-down');
                if (!upBtn && !downBtn) {
                    return;
                }
                var btn = upBtn || downBtn;
                var row = btn.closest('tr.contester-problem-row');
                if (!row || btn.disabled) {
                    return;
                }
                event.preventDefault();
                var dir = upBtn ? 'up' : 'down';
                var sel = upBtn ? '.contester-move-up' : '.contester-move-down';
                if (stepRow(row, dir, sel)) {
                    scheduleSave();
                }
            });

            tbody.addEventListener('keydown', function(event) {
                var handle = event.target.closest('.contester-drag-handle');
                if (!handle || !tbody.contains(handle)) {
                    return;
                }
                var row = handle.closest('tr.contester-problem-row');
                if (!row) {
                    return;
                }

                if (event.key === ' ' || event.key === 'Enter') {
                    event.preventDefault();
                    if (grabbed && grabbed.handle === handle) {
                        finishKeyboardGrab(false);
                    } else {
                        if (grabbed) {
                            finishKeyboardGrab(false);
                        }
                        grabbed = {
                            handle: handle,
                            item: row,
                            originalOrder: getRows()
                        };
                        handle.setAttribute('aria-pressed', 'true');
                        row.classList.add('contester-row-grabbed');
                        announce(formatMsg(msgs.grabbed, {
                            name: getRowName(row),
                            pos: getRowPosition(row),
                            total: getRows().length
                        }));
                    }
                    return;
                }

                if (!grabbed || grabbed.handle !== handle) {
                    return;
                }
                if (event.key === 'Escape') {
                    event.preventDefault();
                    finishKeyboardGrab(true);
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    stepRow(row, 'up', '.contester-drag-handle');
                } else if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    stepRow(row, 'down', '.contester-drag-handle');
                }
            });

            tbody.addEventListener('focusout', function(event) {
                if (ignoreBlur || !grabbed) {
                    return;
                }
                if (event.target === grabbed.handle) {
                    finishKeyboardGrab(false);
                }
            });

            tbody.addEventListener('focusin', function(event) {
                var row = event.target.closest('tr.contester-problem-row');
                if (!row) {
                    return;
                }
                if (typeof event.target.matches === 'function' && event.target.matches(':focus-visible')) {
                    if (typeof row.getAnimations !== 'function' || row.getAnimations().length === 0) {
                        row.scrollIntoView({block: 'nearest', inline: 'nearest'});
                    }
                }
            });
        }
    };
});
