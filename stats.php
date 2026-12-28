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
 * Admin/manager statistics page for submissions by programming language.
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
$periodraw = optional_param('period', 'all', PARAM_ALPHANUMEXT);
$courseid = max(0, optional_param('courseid', 0, PARAM_INT));
$contesterid = max(0, optional_param('contesterid', 0, PARAM_INT));

$period = in_array($periodraw, ['all', 'year', 'by_year'], true) ? $periodraw : 'all';

$cm = null;
$course = null;
$contester = null;
$context = null;
$basecontextparams = [];

if ($id > 0 || $a > 0) {
    [$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
    require_login($course, true, $cm);
    $basecontextparams['a'] = (int)$contester->id;
} else {
    require_login();
    $context = context_system::instance();
}

if (!\mod_contester\local\access::can_edit_problems()) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$filteroptions = \mod_contester\local\stats::get_filter_options($courseid);
if ($courseid > 0 && $contesterid > 0 && !isset($filteroptions['contests'][$contesterid])) {
    $contesterid = 0;
}

$pageparams = array_merge($basecontextparams, ['period' => $period]);
if ($courseid > 0) {
    $pageparams['courseid'] = $courseid;
}
if ($contesterid > 0) {
    $pageparams['contesterid'] = $contesterid;
}

$url = new moodle_url('/mod/contester/stats.php', $pageparams);
$title = get_string('langstats', 'mod_contester');

if ($contester !== null) {
    contester_page_header($cm, $course, $contester, $context, $url, $title, '');
    echo $OUTPUT->heading(s($title), 3);
} else {
    $PAGE->set_url($url);
    $PAGE->set_context($context);
    $PAGE->set_pagelayout('report');
    $PAGE->set_title($title);
    $PAGE->set_heading($title);
    echo $OUTPUT->header();
}

// Period switcher pills.
$periodlabels = [
    'all' => get_string('stats_period_all', 'mod_contester'),
    'year' => get_string('stats_period_year', 'mod_contester'),
    'by_year' => get_string('stats_period_by_year', 'mod_contester'),
];
$pills = [];
foreach ($periodlabels as $pkey => $plabel) {
    $pparams = array_merge($basecontextparams, ['period' => $pkey]);
    if ($courseid > 0) {
        $pparams['courseid'] = $courseid;
    }
    if ($contesterid > 0) {
        $pparams['contesterid'] = $contesterid;
    }
    $attrs = ['class' => 'nav-link' . ($period === $pkey ? ' active' : '')];
    if ($period === $pkey) {
        $attrs['aria-current'] = 'page';
    }
    $pills[] = html_writer::tag(
        'li',
        html_writer::link(new moodle_url('/mod/contester/stats.php', $pparams), s($plabel), $attrs),
        ['class' => 'nav-item']
    );
}
echo html_writer::tag('ul', implode('', $pills), ['class' => 'nav nav-pills mb-3']);

// Filter bar (course/contest; defaults to site-wide).
echo html_writer::start_tag('form', [
    'method' => 'get',
    'action' => (new moodle_url('/mod/contester/stats.php'))->out(false),
    'class' => 'card card-body mb-4',
]);
foreach ($basecontextparams as $pk => $pv) {
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $pk, 'value' => (string)$pv]);
}
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'period', 'value' => $period]);

echo html_writer::start_div('row g-2 align-items-end');

echo html_writer::start_div('col-md-4');
echo html_writer::tag('label', s(get_string('course')), ['for' => 'stats-course', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'courseid', 'id' => 'stats-course', 'class' => 'form-select form-select-sm']);
echo html_writer::tag('option', s(get_string('stats_sitewide', 'mod_contester')), ['value' => '0'] + ($courseid === 0 ? ['selected' => 'selected'] : []));
foreach ($filteroptions['courses'] as $cidopt => $cname) {
    $attrs = ['value' => (string)$cidopt];
    if ($courseid === $cidopt) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($cname), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-md-4');
echo html_writer::tag('label', s(get_string('modulename', 'mod_contester')), ['for' => 'stats-contest', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'contesterid', 'id' => 'stats-contest', 'class' => 'form-select form-select-sm']);
echo html_writer::tag('option', s(get_string('all', 'mod_contester')), ['value' => '0'] + ($contesterid === 0 ? ['selected' => 'selected'] : []));
foreach ($filteroptions['contests'] as $cntid => $cntname) {
    $attrs = ['value' => (string)$cntid];
    if ($contesterid === $cntid) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($cntname), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-md-4 d-flex flex-wrap gap-2');
echo html_writer::tag('button', s(get_string('find', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-primary btn-sm']);
if ($courseid > 0 || $contesterid > 0) {
    echo html_writer::link(
        new moodle_url('/mod/contester/stats.php', array_merge($basecontextparams, ['period' => $period])),
        s(get_string('stats_reset_sitewide', 'mod_contester')),
        ['class' => 'btn btn-outline-secondary btn-sm']
    );
}
if ($contester !== null && $contesterid !== (int)$contester->id) {
    echo html_writer::link(
        new moodle_url('/mod/contester/stats.php', array_merge($basecontextparams, [
            'period' => $period,
            'contesterid' => (int)$contester->id,
        ])),
        s(get_string('stats_this_contest_only', 'mod_contester')),
        ['class' => 'btn btn-outline-info btn-sm']
    );
}
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_tag('form');

/**
 * Renders a 5-metric language breakdown table with a bold totals row.
 *
 * @param array $data Output of stats::build_language_rows().
 * @return string HTML markup.
 */
function contester_render_language_stats_table(array $data): string {
    $rows = $data['rows'] ?? [];
    $totals = $data['totals'] ?? ['total_submits' => 0, 'accepted_submits' => 0, 'ac_pct' => 0.0, 'unique_users' => 0];

    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-hover table-sm generaltable mb-0';
    $table->head = [
        get_string('prlanguage', 'mod_contester'),
        get_string('totalsubmissions', 'mod_contester'),
        get_string('stats_share_pct', 'mod_contester'),
        get_string('acceptedsubmissions', 'mod_contester'),
        get_string('stats_ac_pct', 'mod_contester'),
        get_string('stats_unique_users', 'mod_contester'),
    ];
    $table->align = ['left', 'right', 'right', 'right', 'right', 'right'];

    foreach ($rows as $row) {
        $langcell = s($row['name']);
        if ($row['ext'] !== '') {
            $langcell .= ' ' . html_writer::tag('code', s($row['ext']), ['class' => 'small']);
        }
        if (!empty($row['archived'])) {
            $langcell .= ' ' . html_writer::span(
                s(get_string('archivedlabel', 'mod_contester')),
                'badge bg-light text-muted border'
            );
        }
        $table->data[] = [
            $langcell,
            (string)(int)$row['total_submits'],
            number_format((float)$row['share_pct'], 1) . '%',
            (string)(int)$row['accepted_submits'],
            number_format((float)$row['ac_pct'], 1) . '%',
            (string)(int)$row['unique_users'],
        ];
    }

    $totalrow = new html_table_row([
        html_writer::tag('strong', s(get_string('total', 'mod_contester'))),
        html_writer::tag('strong', (string)(int)$totals['total_submits']),
        html_writer::tag('strong', $totals['total_submits'] > 0 ? '100.0%' : '0.0%'),
        html_writer::tag('strong', (string)(int)$totals['accepted_submits']),
        html_writer::tag('strong', number_format((float)$totals['ac_pct'], 1) . '%'),
        html_writer::tag('strong', (string)(int)$totals['unique_users']),
    ]);
    $totalrow->attributes['class'] = 'table-active';
    $table->data[] = $totalrow;

    return html_writer::div(html_writer::table($table), 'table-responsive');
}

if ($period === 'by_year') {
    $yearly = \mod_contester\local\stats::get_yearly_language_stats($courseid, $contesterid);
    if (empty($yearly['years_asc'])) {
        echo $OUTPUT->notification(get_string('nosolutions', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
    } else {
        // Stacked bar chart across calendar years.
        $chart = new \core\chart_bar();
        $chart->set_stacked(true);
        $chart->set_title(get_string('stats_yearly_chart_title', 'mod_contester'));
        $chart->set_labels(array_map('strval', $yearly['years_asc']));

        foreach ($yearly['languages'] as $lang) {
            $lid = (int)$lang['langid'];
            $serieslabel = $lang['name'] . (!empty($lang['archived']) ? ' (' . get_string('archivedlabel', 'mod_contester') . ')' : '');
            $seriesvals = [];
            foreach ($yearly['years_asc'] as $yr) {
                $seriesvals[] = isset($yearly['matrix'][$yr][$lid]) ? (int)$yearly['matrix'][$yr][$lid]['total_submits'] : 0;
            }
            $chart->add_series(new \core\chart_series($serieslabel, $seriesvals));
        }

        echo html_writer::div($OUTPUT->render($chart), 'contester-stats-chart mb-4');

        // Summary year x language matrix (newest year first).
        $matrixtable = new html_table();
        $matrixtable->attributes['class'] = 'table table-bordered table-striped table-sm generaltable mb-4';
        $head = [
            get_string('stats_year', 'mod_contester'),
            get_string('totalsubmissions', 'mod_contester'),
            get_string('acceptedsubmissions', 'mod_contester'),
            get_string('stats_unique_users', 'mod_contester'),
        ];
        $align = ['center', 'right', 'right', 'right'];
        foreach ($yearly['languages'] as $lang) {
            $lbl = s($lang['name']);
            if (!empty($lang['archived'])) {
                $lbl .= ' ' . html_writer::span(
                    s(get_string('archivedlabel', 'mod_contester')),
                    'badge bg-light text-muted border'
                );
            }
            $head[] = $lbl;
            $align[] = 'right';
        }
        $matrixtable->head = $head;
        $matrixtable->align = $align;

        foreach ($yearly['years_desc'] as $yr) {
            $yt = $yearly['year_totals'][$yr];
            $cells = [
                html_writer::tag('strong', (string)(int)$yr),
                (string)(int)$yt['total_submits'],
                (int)$yt['accepted_submits'] . ' (' . number_format((float)$yt['ac_pct'], 1) . '%)',
                (string)(int)$yt['unique_users'],
            ];
            foreach ($yearly['languages'] as $lang) {
                $lid = (int)$lang['langid'];
                if (isset($yearly['matrix'][$yr][$lid])) {
                    $cell = $yearly['matrix'][$yr][$lid];
                    $cells[] = (int)$cell['total_submits'] . ' (' . number_format((float)$cell['share_pct'], 1) . '%)';
                } else {
                    $cells[] = '—';
                }
            }
            $matrixtable->data[] = $cells;
        }
        echo $OUTPUT->heading(get_string('stats_yearly_matrix', 'mod_contester'), 4);
        echo html_writer::div(html_writer::table($matrixtable), 'table-responsive mb-4');

        // Per-year collapsible detailed tables.
        echo $OUTPUT->heading(get_string('stats_yearly_details', 'mod_contester'), 4);
        foreach ($yearly['years_desc'] as $idx => $yr) {
            $yt = $yearly['year_totals'][$yr];
            $yrows = [];
            foreach ($yearly['languages'] as $lang) {
                $lid = (int)$lang['langid'];
                if (!isset($yearly['matrix'][$yr][$lid])) {
                    continue;
                }
                $c = $yearly['matrix'][$yr][$lid];
                $yrows[] = [
                    'langid' => $lid,
                    'name' => $lang['name'],
                    'ext' => $lang['ext'],
                    'archived' => $lang['archived'],
                    'total_submits' => $c['total_submits'],
                    'share_pct' => $c['share_pct'],
                    'accepted_submits' => $c['accepted_submits'],
                    'ac_pct' => $c['ac_pct'],
                    'unique_users' => $c['unique_users'],
                ];
            }
            $ydata = [
                'rows' => $yrows,
                'totals' => $yt,
            ];
            $summarytext = $yr . ' — ' . get_string('stats_year_summary', 'mod_contester', (object)[
                'total' => (int)$yt['total_submits'],
                'accepted' => (int)$yt['accepted_submits'],
                'ac_pct' => number_format((float)$yt['ac_pct'], 1),
                'users' => (int)$yt['unique_users'],
            ]);
            $dattrs = ['class' => 'contester-disclosure border rounded p-2 mb-2'];
            if ($idx === 0) {
                $dattrs['open'] = 'open';
            }
            echo html_writer::tag(
                'details',
                html_writer::tag('summary', s($summarytext)) . contester_render_language_stats_table($ydata),
                $dattrs
            );
        }
    }
} else {
    $fromuts = 0;
    if ($period === 'year') {
        $tz = \core_date::get_server_timezone_object();
        $fromuts = (new DateTimeImmutable('now', $tz))->modify('-1 year')->getTimestamp();
    }
    $data = \mod_contester\local\stats::get_language_stats($fromuts, 0, $courseid, $contesterid);
    $totals = $data['totals'];

    // Summary cards.
    echo html_writer::start_div('row g-3 mb-4 contester-summary-cards');
    echo html_writer::div(
        html_writer::div(
            html_writer::div(s(get_string('totalsubmissions', 'mod_contester')), 'text-muted small') .
            html_writer::div((string)(int)$totals['total_submits'], 'fs-4 fw-bold'),
            'card card-body py-2'
        ),
        'col-sm-6 col-lg-3'
    );
    echo html_writer::div(
        html_writer::div(
            html_writer::div(s(get_string('acceptedsubmissions', 'mod_contester')), 'text-muted small') .
            html_writer::div(
                (string)(int)$totals['accepted_submits'] . ' ' .
                html_writer::span('(' . number_format((float)$totals['ac_pct'], 1) . '%)', 'fs-6 text-muted fw-normal'),
                'fs-4 fw-bold'
            ),
            'card card-body py-2'
        ),
        'col-sm-6 col-lg-3'
    );
    echo html_writer::div(
        html_writer::div(
            html_writer::div(s(get_string('stats_unique_users', 'mod_contester')), 'text-muted small') .
            html_writer::div((string)(int)$totals['unique_users'], 'fs-4 fw-bold'),
            'card card-body py-2'
        ),
        'col-sm-6 col-lg-3'
    );
    echo html_writer::div(
        html_writer::div(
            html_writer::div(s(get_string('stats_languages_count', 'mod_contester')), 'text-muted small') .
            html_writer::div((string)count($data['rows']), 'fs-4 fw-bold'),
            'card card-body py-2'
        ),
        'col-sm-6 col-lg-3'
    );
    echo html_writer::end_div();

    if (empty($data['rows'])) {
        echo $OUTPUT->notification(get_string('nosolutions', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
    } else {
        $chart = new \core\chart_bar();
        $chart->set_horizontal(true);
        $chart->set_title($periodlabels[$period]);
        $chartlabels = [];
        $totvals = [];
        $acvals = [];
        foreach ($data['rows'] as $row) {
            $chartlabels[] = $row['name'] . (!empty($row['archived']) ? ' (' . get_string('archivedlabel', 'mod_contester') . ')' : '');
            $totvals[] = (int)$row['total_submits'];
            $acvals[] = (int)$row['accepted_submits'];
        }
        $chart->set_labels($chartlabels);
        $chart->add_series(new \core\chart_series(get_string('totalsubmissions', 'mod_contester'), $totvals));
        $chart->add_series(new \core\chart_series(get_string('acceptedsubmissions', 'mod_contester'), $acvals));

        echo html_writer::div($OUTPUT->render($chart), 'contester-stats-chart mb-4');
        echo contester_render_language_stats_table($data);
    }
}

echo $OUTPUT->footer();
