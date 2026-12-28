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
 * Admin diagnostic page showing bridge-moodle health and invoker capabilities.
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

if ($id > 0 || $a > 0) {
    [$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
    require_login($course, true, $cm);
    if (!\mod_contester\local\access::can_edit_problems()) {
        throw new \moodle_exception('accessdenied', 'mod_contester');
    }
    $url = new moodle_url('/mod/contester/bridge_status.php', ['a' => (int)$contester->id]);
    contester_page_header(
        $cm,
        $course,
        $contester,
        $context,
        $url,
        get_string('bridge_status', 'mod_contester'),
        'bridge'
    );
} else {
    require_login();
    if (!\mod_contester\local\access::can_edit_problems()) {
        throw new \moodle_exception('accessdenied', 'mod_contester');
    }
    $url = new moodle_url('/mod/contester/bridge_status.php');
    $PAGE->set_url($url);
    $PAGE->set_context(context_system::instance());
    $PAGE->set_pagelayout('admin');
    $PAGE->set_title(get_string('bridge_status', 'mod_contester'));
    $PAGE->set_heading(get_string('bridge_status', 'mod_contester'));
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('bridge_status', 'mod_contester'));
}

$ping = null;
$pingerror = null;
$caps = null;
$capserror = null;

try {
    $client = \mod_contester\local\bridge_client::from_config();
    try {
        $ping = $client->ping(true);
    } catch (\mod_contester\local\bridge_exception $e) {
        $pingerror = $e->getMessage() . ' (HTTP ' . $e->get_http_status() . ')';
    }
    try {
        $caps = $client->get_capabilities(true);
    } catch (\mod_contester\local\bridge_exception $e) {
        $capserror = $e->getMessage() . ' (HTTP ' . $e->get_http_status() . ')';
    }
} catch (\Throwable $e) {
    $pingerror = $e->getMessage();
    $capserror = $e->getMessage();
}

$statsurl = ($id > 0 || $a > 0)
    ? new moodle_url('/mod/contester/stats.php', ['a' => (int)$contester->id])
    : new moodle_url('/mod/contester/stats.php');
echo html_writer::div(
    html_writer::link($url, get_string('refresh', 'mod_contester'), ['class' => 'btn btn-secondary btn-sm']) . ' ' .
    html_writer::link($statsurl, get_string('langstats', 'mod_contester'), ['class' => 'btn btn-outline-primary btn-sm']),
    'mb-3'
);

echo $OUTPUT->heading(get_string('bridgeping', 'mod_contester'), 4);
if ($pingerror !== null) {
    echo $OUTPUT->notification(s($pingerror), \core\output\notification::NOTIFY_ERROR);
} else if (is_array($ping)) {
    $overallok = !empty($ping['ok']);
    $dirconnected = !empty($ping['director_connected']);
    $storage = is_array($ping['storage'] ?? null) ? $ping['storage'] : [];
    $capsinfo = is_array($ping['schema_caps'] ?? null) ? $ping['schema_caps'] : [];

    $yesno = static function (bool $val): string {
        $cls = $val ? 'badge bg-success text-white' : 'badge bg-danger text-white';
        $txt = $val ? get_string('yes') : get_string('no');
        return html_writer::span(s($txt), $cls);
    };

    $table = new html_table();
    $table->attributes['class'] = 'table table-bordered table-sm generaltable mb-4';
    $table->data = [
        [get_string('status', 'mod_contester'), $yesno($overallok)],
        ['frontend_id', s((string)($ping['frontend_id'] ?? ''))],
        ['database', s((string)($ping['database'] ?? ''))],
        ['database_server', s((string)($ping['database_server'] ?? ''))],
        ['director_connected', $yesno($dirconnected)],
        [
            get_string('bridgestorage', 'mod_contester'),
            $yesno(!empty($storage['ok'])) . ' ' .
            s((string)($storage['mode'] ?? '')) . ' ' .
            s(isset($storage['duration_ms']) ? sprintf('(%.2f ms)', (float)$storage['duration_ms']) : '') .
            (!empty($storage['checked_at']) ? ' — ' . s((string)$storage['checked_at']) : '') .
            (!empty($storage['error']) ? html_writer::div(
                s((string)($storage['error_kind'] ?? '') . ': ' . (string)$storage['error']),
                'text-danger small mt-1'
            ) : ''),
        ],
        [
            get_string('bridgeschemacaps', 'mod_contester'),
            'backend_ref: ' . $yesno(!empty($capsinfo['has_problem_backend_ref'])) . ' · ' .
            'source_meta: ' . $yesno(!empty($capsinfo['has_submit_source_meta'])) . ' · ' .
            'legacy_solution: ' . $yesno(!empty($capsinfo['has_submit_solution_col'])) . ' · ' .
            'result_text: ' . $yesno(!empty($capsinfo['has_result_text_cols'])),
        ],
    ];
    echo html_writer::table($table);
}

echo $OUTPUT->heading(get_string('bridgecapabilities', 'mod_contester'), 4);
if ($capserror !== null) {
    echo $OUTPUT->notification(s($capserror), \core\output\notification::NOTIFY_ERROR);
} else if (is_array($caps)) {
    if (!empty($caps['fetched_at'])) {
        echo html_writer::tag(
            'p',
            s(get_string('fetchedat', 'mod_contester') . ': ' . (string)$caps['fetched_at']),
            ['class' => 'text-muted small']
        );
    }
    $modules = is_array($caps['modules'] ?? null) ? $caps['modules'] : [];
    if (!$modules) {
        echo $OUTPUT->notification(get_string('nomodules', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
    } else {
        $table = new html_table();
        $table->attributes['class'] = 'table table-striped table-bordered table-sm generaltable';
        $table->head = [
            'module_id',
            get_string('name', 'mod_contester'),
            'lang_id',
            'ext',
            get_string('onlineinvokers', 'mod_contester'),
            get_string('slots', 'mod_contester'),
            get_string('script', 'mod_contester'),
            get_string('available', 'mod_contester'),
        ];
        foreach ($modules as $mod) {
            $avail = !empty($mod['available']);
            $script = !empty($mod['script']);
            $table->data[] = [
                html_writer::tag('code', s((string)($mod['module_id'] ?? ''))),
                s((string)($mod['display_name'] ?? '')),
                (string)(int)($mod['lang_id'] ?? 0),
                s((string)($mod['ext'] ?? '')),
                (string)(int)($mod['online_invokers'] ?? 0),
                (int)($mod['free_slots'] ?? 0) . ' / ' . (int)($mod['total_slots'] ?? 0),
                s($script ? get_string('yes') : get_string('no')),
                html_writer::span(
                    s($avail ? get_string('yes') : get_string('no')),
                    $avail ? 'badge bg-success text-white' : 'badge bg-secondary text-white'
                ),
            ];
        }
        echo html_writer::table($table);
    }
}

echo $OUTPUT->footer();
