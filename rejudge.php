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

/**
 * Teacher UI and POST handler for rejudging submissions via bridge-moodle.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/locallib.php');

$id = optional_param('id', 0, PARAM_INT);
$a = optional_param('a', 0, PARAM_INT);
$sid = optional_param('sid', 0, PARAM_INT);
$pid = optional_param('pid', 0, PARAM_INT);
$problemdbid = optional_param('problem_dbid', 0, PARAM_INT);
$limit = optional_param('limit', 0, PARAM_INT);
$scope = optional_param('scope', '', PARAM_ALPHA);
$confirm = optional_param('confirm', 0, PARAM_INT);

[$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
require_login($course, true, $cm);

if (!\mod_contester\local\access::can_rejudge($context)) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$mappedproblems = $DB->get_records_sql(
    'SELECT pm.id AS pm_id, p.id AS problemid, p.dbid, p.name
       FROM {contester_problemmap} pm
       JOIN {contester_problems} p ON p.id = pm.problemid
      WHERE pm.contesterid = ?
      ORDER BY pm.sortorder ASC, pm.id ASC',
    [$contester->id]
);

$resolveddbid = 0;
$resolvedproblem = null;
if ($problemdbid > 0) {
    foreach ($mappedproblems as $mp) {
        if ((int)$mp->dbid === $problemdbid) {
            $resolveddbid = (int)$mp->dbid;
            $resolvedproblem = $mp;
            break;
        }
    }
    if ($resolvedproblem === null) {
        throw new \moodle_exception('noproblem', 'mod_contester');
    }
} else if ($pid > 0) {
    foreach ($mappedproblems as $mp) {
        if ((int)$mp->pm_id === $pid) {
            $resolveddbid = (int)$mp->dbid;
            $resolvedproblem = $mp;
            break;
        }
    }
    if ($resolvedproblem === null) {
        foreach ($mappedproblems as $mp) {
            if ((int)$mp->dbid === $pid) {
                $resolveddbid = (int)$mp->dbid;
                $resolvedproblem = $mp;
                break;
            }
        }
    }
    if ($resolvedproblem === null) {
        throw new \moodle_exception('noproblem', 'mod_contester');
    }
}

if ($scope === '') {
    if ($sid > 0) {
        $scope = 'submit';
    } else if ($resolveddbid > 0) {
        $scope = 'problem';
    } else {
        $scope = 'contest';
    }
}

$urlparams = ['a' => $contester->id];
if ($sid > 0) {
    $urlparams['sid'] = $sid;
}
if ($resolveddbid > 0) {
    $urlparams['problem_dbid'] = $resolveddbid;
}
$url = new moodle_url('/mod/contester/rejudge.php', $urlparams);

$result = null;
$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $confirm === 1) {
    require_sesskey();
    $filter = [];
    if ($scope === 'submit') {
        if ($sid <= 0) {
            throw new \moodle_exception('invalidsubmitid', 'mod_contester');
        }
        $submit = $DB->get_record('contester_submits', ['id' => $sid, 'contester' => $contester->id], '*', MUST_EXIST);
        $filter['submit_ids'] = [(int)$submit->id];
    } else if ($scope === 'problem') {
        if ($resolveddbid <= 0) {
            throw new \moodle_exception('shudchuzprob', 'mod_contester');
        }
        $filter['contest_id'] = (int)$contester->id;
        $filter['problem_dbid'] = $resolveddbid;
    } else {
        $filter['contest_id'] = (int)$contester->id;
    }

    $safelimit = max(0, $limit);
    try {
        $result = \mod_contester\local\bridge_client::from_config()->rejudge($filter, $safelimit);
    } catch (\mod_contester\local\bridge_exception $e) {
        $error = $e->getMessage() . ' (HTTP ' . $e->get_http_status() . ')';
    } catch (\Throwable $e) {
        $error = $e->getMessage();
    }
}

contester_page_header(
    $cm,
    $course,
    $contester,
    $context,
    $url,
    get_string('rejudge', 'mod_contester'),
    'rejudge'
);

if ($error !== null) {
    echo $OUTPUT->notification(s($error), \core\output\notification::NOTIFY_ERROR);
}

if (is_array($result)) {
    $requested = (int)($result['requested'] ?? 0);
    $submitted = (int)($result['submitted'] ?? 0);
    $skipped = (int)($result['skipped'] ?? 0);
    $failed = (int)($result['failed'] ?? 0);

    $summary = get_string('rejudgesummary', 'mod_contester', (object)[
        'requested' => $requested,
        'submitted' => $submitted,
        'skipped' => $skipped,
        'failed' => $failed,
    ]);
    $level = $failed > 0 ? \core\output\notification::NOTIFY_WARNING : \core\output\notification::NOTIFY_SUCCESS;
    echo $OUTPUT->notification(s($summary), $level);

    $items = is_array($result['items'] ?? null) ? $result['items'] : [];
    if ($items) {
        $table = new html_table();
        $table->attributes['class'] = 'table table-striped table-bordered table-sm generaltable mb-4';
        $table->head = [
            'submit_id',
            'testing_id',
            'task_id',
            get_string('status', 'mod_contester'),
            get_string('error'),
        ];
        foreach ($items as $item) {
            $itemstatus = (string)($item['status'] ?? '');
            $badgecls = match ($itemstatus) {
                'submitted' => 'badge bg-success text-white',
                'skipped' => 'badge bg-secondary text-white',
                default => 'badge bg-danger text-white',
            };
            $itemsid = (int)($item['submit_id'] ?? 0);
            $sidcell = $itemsid > 0
                ? html_writer::link(new moodle_url('/mod/contester/details.php', ['a' => $contester->id, 'sid' => $itemsid]), (string)$itemsid)
                : '';
            $table->data[] = [
                $sidcell,
                !empty($item['testing_id']) ? (string)(int)$item['testing_id'] : '',
                !empty($item['task_id']) ? (string)(int)$item['task_id'] : '',
                html_writer::span(s($itemstatus), $badgecls),
                s((string)($item['error'] ?? '')),
            ];
        }
        echo html_writer::table($table);
    }
}

echo html_writer::start_tag('form', ['method' => 'post', 'action' => (new moodle_url('/mod/contester/rejudge.php'))->out(false), 'class' => 'card card-body mb-3']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'a', 'value' => (string)$contester->id]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'confirm', 'value' => '1']);

echo html_writer::tag('h4', s(get_string('rejudge', 'mod_contester')), ['class' => 'card-title']);

echo html_writer::start_div('mb-3');
echo html_writer::tag('label', s(get_string('rejudgescope', 'mod_contester')), ['class' => 'form-label d-block']);
foreach (['submit' => 'rejudgesinglesubmit', 'problem' => 'rejudgeproblem', 'contest' => 'rejudgecontest'] as $key => $labelkey) {
    $checked = ($scope === $key) ? ['checked' => 'checked'] : [];
    echo html_writer::div(
        html_writer::empty_tag('input', array_merge([
            'type' => 'radio',
            'class' => 'form-check-input',
            'name' => 'scope',
            'id' => 'rejudge-scope-' . $key,
            'value' => $key,
        ], $checked)) . ' ' .
        html_writer::tag('label', s(get_string($labelkey, 'mod_contester')), ['class' => 'form-check-label', 'for' => 'rejudge-scope-' . $key]),
        'form-check'
    );
}
echo html_writer::end_div();

echo html_writer::start_div('row g-3 mb-3');
echo html_writer::start_div('col-md-4');
echo html_writer::tag('label', 'submit_id', ['class' => 'form-label', 'for' => 'rejudge-sid']);
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'min' => 0,
    'class' => 'form-control',
    'id' => 'rejudge-sid',
    'name' => 'sid',
    'value' => $sid > 0 ? (string)$sid : '',
]);
echo html_writer::end_div();

echo html_writer::start_div('col-md-5');
echo html_writer::tag('label', s(get_string('problem', 'mod_contester')), ['class' => 'form-label', 'for' => 'rejudge-problem']);
echo html_writer::start_tag('select', ['class' => 'form-select', 'id' => 'rejudge-problem', 'name' => 'problem_dbid']);
echo html_writer::tag('option', s(get_string('chooseproblem', 'mod_contester')), ['value' => '0']);
foreach ($mappedproblems as $mp) {
    $attrs = ['value' => (string)(int)$mp->dbid];
    if ($resolveddbid === (int)$mp->dbid) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($mp->name . ' [' . (int)$mp->dbid . ']'), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-md-3');
echo html_writer::tag('label', s(get_string('limit', 'mod_contester')), ['class' => 'form-label', 'for' => 'rejudge-limit']);
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'min' => 0,
    'class' => 'form-control',
    'id' => 'rejudge-limit',
    'name' => 'limit',
    'value' => $limit > 0 ? (string)$limit : '0',
]);
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::tag('button', s(get_string('rejudge', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-warning']);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
