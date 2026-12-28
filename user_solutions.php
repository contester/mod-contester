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
 * Unified cross-contest submission history page for a user.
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
$courseid = optional_param('courseid', 0, PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);
$fcourse = optional_param('fcourse', 0, PARAM_INT);
$fcontest = optional_param('fcontest', 0, PARAM_INT);
$problemdbid = optional_param('problem', 0, PARAM_INT);
$langid = optional_param('lang', 0, PARAM_INT);
$verdictraw = optional_param('verdict', '', PARAM_ALPHA);
$datefromraw = trim(optional_param('datefrom', '', PARAM_RAW_TRIMMED));
$datetoraw = trim(optional_param('dateto', '', PARAM_RAW_TRIMMED));
$searchq = trim(optional_param('q', '', PARAM_TEXT));
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 25;

$validverdicts = ['', 'ac', 'partial', 'ce', 'failed', 'pending'];
$verdictfilter = in_array($verdictraw, $validverdicts, true) ? $verdictraw : '';

$cm = null;
$course = null;
$contester = null;
$context = null;
$basecontextparams = [];

if ($id > 0 || $a > 0) {
    [$cm, $course, $contester, $context] = \mod_contester\local\access::resolve_context($id, $a);
    require_login($course, true, $cm);
    $courseid = (int)$course->id;
    $basecontextparams['a'] = (int)$contester->id;
} else if ($courseid > 0) {
    $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
    require_course_login($course);
    $context = context_course::instance((int)$course->id);
    $basecontextparams['courseid'] = (int)$course->id;
} else {
    require_login();
    $context = context_system::instance();
}

if (isguestuser()) {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$isadmin = \mod_contester\local\access::can_edit_problems();
$teachercontesters = $isadmin ? [] : \mod_contester\local\user_history::get_teacher_contester_ids((int)$USER->id);
$isteacher = !empty($teachercontesters);

$targetuserid = ($userid > 0) ? $userid : (int)$USER->id;
$isviewingother = ($targetuserid !== (int)$USER->id);

if ($isadmin) {
    $scope = 'admin';
} else if (!$isviewingother) {
    $scope = 'self';
} else if ($isteacher) {
    if (!\mod_contester\local\user_history::teacher_can_view_target_user($targetuserid, $teachercontesters)) {
        throw new \moodle_exception('accessdenied', 'mod_contester');
    }
    $scope = 'teacher';
} else {
    throw new \moodle_exception('accessdenied', 'mod_contester');
}

$targetuser = $DB->get_record(
    'user',
    ['id' => $targetuserid, 'deleted' => 0],
    'id, username, email, firstname, lastname, firstnamephonetic, lastnamephonetic, middlename, alternatename',
    MUST_EXIST
);

$tz = \core_date::get_user_timezone_object();
$daterange = \mod_contester\local\user_history::parse_date_range($datefromraw, $datetoraw, $tz);

// Build allowed contest scope for querying targetuser's submissions.
$clickablemap = [];
$allowedcontesterids = null; // null means unrestricted (admin).
$selfscope = null;

if ($scope === 'admin') {
    $allactive = $DB->get_records_sql(
        "SELECT c.id AS contesterid,
                c.course AS courseid,
                c.name AS contestername,
                crs.fullname AS coursefullname,
                crs.shortname AS courseshortname,
                cm.id AS cmid
           FROM {contester} c
           JOIN {course} crs ON crs.id = c.course
           JOIN {modules} m ON m.name = 'contester'
           JOIN {course_modules} cm ON cm.module = m.id AND cm.instance = c.id AND cm.deletioninprogress = 0
       ORDER BY crs.fullname ASC, c.name ASC, c.id ASC"
    );
    foreach ($allactive as $crow) {
        $clickablemap[(int)$crow->contesterid] = $crow;
    }
} else if ($scope === 'teacher') {
    $clickablemap = $teachercontesters;
    $allowedcontesterids = array_keys($teachercontesters);
} else {
    $selfscope = \mod_contester\local\user_history::get_self_accessible_scope($targetuserid, null, false);
    $clickablemap = $selfscope['clickable'];
    $allowedcontesterids = array_values(array_unique(array_merge(
        $selfscope['clickable_ids'],
        $selfscope['deleted_ids']
    )));
}

// Populate filter dropdowns strictly from allowed scope.
$courseoptions = [];
$contestoptions = [];
foreach ($clickablemap as $cid => $crow) {
    $crsid = (int)$crow->courseid;
    $courseoptions[$crsid] = (string)$crow->coursefullname;
    if ($fcourse === 0 || $crsid === $fcourse) {
        $contestoptions[(int)$cid] = (string)$crow->courseshortname . ': ' . (string)$crow->contestername;
    }
}
asort($courseoptions);
asort($contestoptions);

if ($fcourse > 0 && $fcontest > 0 && !isset($contestoptions[$fcontest])) {
    $fcontest = 0;
}

$pageparams = array_merge($basecontextparams, [
    'userid' => $targetuserid,
]);
if ($fcourse > 0) {
    $pageparams['fcourse'] = $fcourse;
}
if ($fcontest > 0) {
    $pageparams['fcontest'] = $fcontest;
}
if ($problemdbid > 0) {
    $pageparams['problem'] = $problemdbid;
}
if ($langid > 0) {
    $pageparams['lang'] = $langid;
}
if ($verdictfilter !== '') {
    $pageparams['verdict'] = $verdictfilter;
}
if ($daterange['from_value'] !== '') {
    $pageparams['datefrom'] = $daterange['from_value'];
}
if ($daterange['to_value'] !== '') {
    $pageparams['dateto'] = $daterange['to_value'];
}
if ($page > 0) {
    $pageparams['page'] = $page;
}

$url = new moodle_url('/mod/contester/user_solutions.php', $pageparams);
$targetfullname = fullname($targetuser);
$pagetitle = get_string('userhistory', 'mod_contester') . ': ' . $targetfullname;

if ($contester !== null) {
    $activetab = $isviewingother ? 'journal' : 'mysolutions';
    contester_page_header($cm, $course, $contester, $context, $url, $pagetitle, $activetab);
} else if ($course !== null) {
    $PAGE->set_url($url);
    $PAGE->set_context($context);
    $PAGE->set_pagelayout('incourse');
    $PAGE->set_title($course->shortname . ': ' . $pagetitle);
    $PAGE->set_heading($course->fullname);
    echo $OUTPUT->header();
    echo $OUTPUT->heading(s($pagetitle), 3);
} else {
    $PAGE->set_url($url);
    $PAGE->set_context($context);
    $PAGE->set_pagelayout('report');
    $PAGE->set_title($pagetitle);
    $PAGE->set_heading($pagetitle);
    echo $OUTPUT->header();
}

// Search / switch user panel for admins and teachers.
if ($isadmin || $isteacher) {
    echo html_writer::start_tag('form', [
        'method' => 'get',
        'action' => (new moodle_url('/mod/contester/user_solutions.php'))->out(false),
        'class' => 'card card-body mb-3',
    ]);
    foreach ($basecontextparams as $pk => $pv) {
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $pk, 'value' => (string)$pv]);
    }
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'userid', 'value' => (string)$targetuserid]);
    echo html_writer::start_div('row g-2 align-items-end');
    echo html_writer::start_div('col-md-6');
    echo html_writer::tag('label', s(get_string('searchusers', 'mod_contester')), ['for' => 'contester-user-search', 'class' => 'form-label']);
    echo html_writer::empty_tag('input', [
        'type' => 'text',
        'id' => 'contester-user-search',
        'name' => 'q',
        'class' => 'form-control',
        'value' => $searchq,
        'placeholder' => get_string('searchusers_placeholder', 'mod_contester'),
    ]);
    echo html_writer::end_div();
    echo html_writer::start_div('col-auto');
    echo html_writer::tag('button', s(get_string('find', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-outline-primary']);
    echo html_writer::end_div();
    if ($isviewingother) {
        echo html_writer::start_div('col-auto');
        echo html_writer::link(
            new moodle_url('/mod/contester/user_solutions.php', array_merge($basecontextparams, ['userid' => (int)$USER->id])),
            s(get_string('myhistory', 'mod_contester')),
            ['class' => 'btn btn-outline-secondary']
        );
        echo html_writer::end_div();
    }
    echo html_writer::end_div();

    if ($searchq !== '') {
        $matches = \mod_contester\local\user_history::search_users($searchq, $isadmin, $teachercontesters, 25);
        if (empty($matches)) {
            echo html_writer::tag('p', s(get_string('nousersfound', 'mod_contester')), ['class' => 'text-muted small mt-2 mb-0']);
        } else {
            $items = [];
            foreach ($matches as $muser) {
                $link = html_writer::link(
                    new moodle_url('/mod/contester/user_solutions.php', array_merge($basecontextparams, ['userid' => (int)$muser->id])),
                    s(fullname($muser))
                );
                $items[] = $link . ' ' . html_writer::span('(' . s((string)$muser->username) . ')', 'text-muted small');
            }
            echo html_writer::div(
                html_writer::tag('strong', s(get_string('searchresults', 'mod_contester')) . ': ', ['class' => 'small']) .
                implode(' · ', $items),
                'mt-2'
            );
        }
    }
    echo html_writer::end_tag('form');
}

// Target user header and profile link.
$profileparams = ['id' => $targetuserid];
if ($courseid > 0) {
    $profileparams['course'] = $courseid;
}
$profilelink = html_writer::link(
    new moodle_url('/user/view.php', $profileparams),
    s(get_string('viewprofile', 'mod_contester')),
    ['class' => 'btn btn-outline-secondary btn-sm']
);
echo html_writer::div(
    html_writer::tag('h4', s($targetfullname), ['class' => 'h5 mb-0']) . $profilelink,
    'd-flex flex-wrap align-items-center justify-content-between gap-2 mb-3'
);

if ($daterange['invalid']) {
    echo $OUTPUT->notification(s(get_string('invaliddate', 'mod_contester')), \core\output\notification::NOTIFY_WARNING);
}

$languages = $DB->get_records('contester_languages', null, 'name ASC, id ASC');

$scopeproblemwhere = 's.student = :puid';
$scopeproblemparams = ['puid' => $targetuserid];
if ($allowedcontesterids !== null) {
    if (empty($allowedcontesterids)) {
        $problemoptions = [];
    } else {
        [$pcinsql, $pcinparams] = $DB->get_in_or_equal($allowedcontesterids, SQL_PARAMS_NAMED, 'pcid');
        $scopeproblemwhere .= " AND s.contester {$pcinsql}";
        $scopeproblemparams = array_merge($scopeproblemparams, $pcinparams);
        $problemoptions = $DB->get_records_sql(
            "SELECT DISTINCT s.problem AS dbid, p.name
               FROM {contester_submits} s
          LEFT JOIN {contester_problems} p ON p.dbid = s.problem
              WHERE {$scopeproblemwhere}
           ORDER BY p.name ASC, s.problem ASC",
            $scopeproblemparams
        );
    }
} else {
    $problemoptions = $DB->get_records_sql(
        "SELECT DISTINCT s.problem AS dbid, p.name
           FROM {contester_submits} s
      LEFT JOIN {contester_problems} p ON p.dbid = s.problem
          WHERE {$scopeproblemwhere}
       ORDER BY p.name ASC, s.problem ASC",
        $scopeproblemparams
    );
}

// Filter form.
echo html_writer::start_tag('form', [
    'method' => 'get',
    'action' => (new moodle_url('/mod/contester/user_solutions.php'))->out(false),
    'class' => 'card card-body mb-3',
]);
foreach ($basecontextparams as $pk => $pv) {
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $pk, 'value' => (string)$pv]);
}
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'userid', 'value' => (string)$targetuserid]);

echo html_writer::start_div('row g-2 align-items-end');

echo html_writer::start_div('col-lg-3 col-md-6');
echo html_writer::tag('label', s(get_string('course')), ['for' => 'uh-course', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'fcourse', 'id' => 'uh-course', 'class' => 'form-select form-select-sm']);
echo html_writer::tag('option', s(get_string('all', 'mod_contester')), ['value' => '0'] + ($fcourse === 0 ? ['selected' => 'selected'] : []));
foreach ($courseoptions as $optid => $optlabel) {
    $attrs = ['value' => (string)$optid];
    if ($fcourse === $optid) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($optlabel), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-lg-3 col-md-6');
echo html_writer::tag('label', s(get_string('modulename', 'mod_contester')), ['for' => 'uh-contest', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'fcontest', 'id' => 'uh-contest', 'class' => 'form-select form-select-sm']);
echo html_writer::tag('option', s(get_string('all', 'mod_contester')), ['value' => '0'] + ($fcontest === 0 ? ['selected' => 'selected'] : []));
foreach ($contestoptions as $optid => $optlabel) {
    $attrs = ['value' => (string)$optid];
    if ($fcontest === $optid) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($optlabel), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-lg-3 col-md-6');
echo html_writer::tag('label', s(get_string('problem', 'mod_contester')), ['for' => 'uh-problem', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'problem', 'id' => 'uh-problem', 'class' => 'form-select form-select-sm']);
echo html_writer::tag('option', s(get_string('all', 'mod_contester')), ['value' => '0'] + ($problemdbid === 0 ? ['selected' => 'selected'] : []));
foreach ($problemoptions as $popt) {
    $pdb = (int)$popt->dbid;
    $plabel = ($popt->name !== null && $popt->name !== '')
        ? ($popt->name . ' [' . $pdb . ']')
        : ('#' . $pdb . ' ' . get_string('deletedproblem', 'mod_contester'));
    $attrs = ['value' => (string)$pdb];
    if ($problemdbid === $pdb) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($plabel), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-lg-3 col-md-6');
echo html_writer::tag('label', s(get_string('prlanguage', 'mod_contester')), ['for' => 'uh-lang', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'lang', 'id' => 'uh-lang', 'class' => 'form-select form-select-sm']);
echo html_writer::tag('option', s(get_string('all', 'mod_contester')), ['value' => '0'] + ($langid === 0 ? ['selected' => 'selected'] : []));
foreach ($languages as $lopt) {
    $lid = (int)$lopt->id;
    $llabel = (string)$lopt->name . ($lopt->display === null ? ' (' . get_string('archivedlabel', 'mod_contester') . ')' : '');
    $attrs = ['value' => (string)$lid];
    if ($langid === $lid) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($llabel), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-lg-3 col-md-4');
echo html_writer::tag('label', s(get_string('status', 'mod_contester')), ['for' => 'uh-verdict', 'class' => 'form-label']);
echo html_writer::start_tag('select', ['name' => 'verdict', 'id' => 'uh-verdict', 'class' => 'form-select form-select-sm']);
$verdictopts = [
    '' => get_string('all', 'mod_contester'),
    'ac' => \mod_contester\local\verdict::label(\mod_contester\local\verdict::ACCEPTED),
    'partial' => \mod_contester\local\verdict::label(\mod_contester\local\verdict::PARTIAL),
    'ce' => \mod_contester\local\verdict::label(\mod_contester\local\verdict::COMPILE_ERROR),
    'failed' => \mod_contester\local\verdict::label(\mod_contester\local\verdict::TESTING_ERROR),
    'pending' => get_string('verdict_pending', 'mod_contester'),
];
foreach ($verdictopts as $vval => $vlabel) {
    $attrs = ['value' => $vval];
    if ($verdictfilter === $vval) {
        $attrs['selected'] = 'selected';
    }
    echo html_writer::tag('option', s($vlabel), $attrs);
}
echo html_writer::end_tag('select');
echo html_writer::end_div();

echo html_writer::start_div('col-lg-3 col-md-4');
echo html_writer::tag('label', s(get_string('datefrom', 'mod_contester')), ['for' => 'uh-datefrom', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'date',
    'id' => 'uh-datefrom',
    'name' => 'datefrom',
    'class' => 'form-control form-control-sm',
    'value' => $daterange['from_value'],
]);
echo html_writer::end_div();

echo html_writer::start_div('col-lg-3 col-md-4');
echo html_writer::tag('label', s(get_string('to', 'mod_contester')), ['for' => 'uh-dateto', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'date',
    'id' => 'uh-dateto',
    'name' => 'dateto',
    'class' => 'form-control form-control-sm',
    'value' => $daterange['to_value'],
]);
echo html_writer::end_div();

echo html_writer::start_div('col-lg-3 col-md-12 d-flex gap-2');
echo html_writer::tag('button', s(get_string('find', 'mod_contester')), ['type' => 'submit', 'class' => 'btn btn-primary btn-sm']);
echo html_writer::link(
    new moodle_url('/mod/contester/user_solutions.php', array_merge($basecontextparams, ['userid' => $targetuserid])),
    s(get_string('resetfilters', 'mod_contester')),
    ['class' => 'btn btn-outline-secondary btn-sm']
);
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_tag('form');

// Build main query WHERE clauses.
$wheres = ['s.student = :targetuid'];
$params = ['targetuid' => $targetuserid];
$isemptyscope = false;

if ($allowedcontesterids !== null) {
    if (empty($allowedcontesterids)) {
        $isemptyscope = true;
    } else {
        [$cinsql, $cinparams] = $DB->get_in_or_equal($allowedcontesterids, SQL_PARAMS_NAMED, 'acid');
        $wheres[] = "s.contester {$cinsql}";
        $params = array_merge($params, $cinparams);
    }
}

if ($fcourse > 0) {
    $wheres[] = 'c.course = :fcourse';
    $params['fcourse'] = $fcourse;
}
if ($fcontest > 0) {
    $wheres[] = 's.contester = :fcontest';
    $params['fcontest'] = $fcontest;
}
if ($problemdbid > 0) {
    $wheres[] = 's.problem = :fproblem';
    $params['fproblem'] = $problemdbid;
}
if ($langid > 0) {
    $wheres[] = 's.lang = :flang';
    $params['flang'] = $langid;
}
if ($daterange['from_uts'] !== null) {
    $wheres[] = 's.submitted_uts >= :fromuts';
    $params['fromuts'] = $daterange['from_uts'];
}
if ($daterange['to_uts'] !== null) {
    $wheres[] = 's.submitted_uts <= :touts';
    $params['touts'] = $daterange['to_uts'];
}

$acceptedexpr = \mod_contester\local\user_history::accepted_sql();
if ($verdictfilter === 'ac') {
    $wheres[] = $acceptedexpr;
} else if ($verdictfilter === 'partial') {
    $wheres[] = '(s.processed = ' . \mod_contester\local\verdict::PROCESSED_DONE . ' AND t.compiled = 1 AND t.taken > 0 AND t.passed < t.taken)';
} else if ($verdictfilter === 'ce') {
    $wheres[] = '(s.processed = ' . \mod_contester\local\verdict::PROCESSED_DONE . ' AND (t.compiled = 0 OR t.compiled IS NULL))';
} else if ($verdictfilter === 'failed') {
    $wheres[] = '(s.processed = ' . \mod_contester\local\verdict::PROCESSED_FAILED . ' OR (s.processed = ' . \mod_contester\local\verdict::PROCESSED_DONE . ' AND t.compiled = 1 AND (t.taken = 0 OR t.taken IS NULL)))';
} else if ($verdictfilter === 'pending') {
    $wheres[] = '(s.processed IS NULL OR s.processed = 0 OR s.processed = 1)';
}

$testingjoin = \mod_contester\local\user_history::latest_testing_join_sql();
$whereclause = implode(' AND ', $wheres);

if ($isemptyscope) {
    $summary = \mod_contester\local\user_history::build_summary([]);
    $total = 0;
    $rows = [];
} else {
    $summaryrows = [];
    $rs = $DB->get_recordset_sql(
        "SELECT s.id, s.problem, s.lang, l.name AS langname, s.processed, t.compiled, t.taken, t.passed
           FROM {contester_submits} s
      LEFT JOIN {contester} c ON c.id = s.contester
      LEFT JOIN {contester_languages} l ON l.id = s.lang
      LEFT JOIN {contester_testings} t ON t.id = {$testingjoin}
          WHERE {$whereclause}",
        $params
    );
    foreach ($rs as $srow) {
        $summaryrows[] = $srow;
    }
    $rs->close();

    $summary = \mod_contester\local\user_history::build_summary($summaryrows, 5);
    $total = $summary['total'];

    $rows = $total > 0 ? $DB->get_records_sql(
        "SELECT s.id,
                s.contester,
                s.student,
                s.problem,
                s.lang,
                s.submitted_uts,
                s.processed,
                c.name AS contestername,
                crs.shortname AS courseshortname,
                p.name AS problemname,
                pm.id AS pm_id,
                l.name AS langname,
                l.display AS langdisplay,
                t.id AS testing_id,
                t.start_uts,
                t.finish_uts,
                t.compiled,
                t.taken,
                t.passed
           FROM {contester_submits} s
      LEFT JOIN {contester} c ON c.id = s.contester
      LEFT JOIN {course} crs ON crs.id = c.course
      LEFT JOIN {contester_problems} p ON p.dbid = s.problem
      LEFT JOIN {contester_problemmap} pm ON pm.contesterid = s.contester AND pm.problemid = p.id
      LEFT JOIN {contester_languages} l ON l.id = s.lang
      LEFT JOIN {contester_testings} t ON t.id = {$testingjoin}
          WHERE {$whereclause}
       ORDER BY s.submitted_uts DESC, s.id DESC",
        $params,
        $page * $perpage,
        $perpage
    ) : [];
}

// Summary cards.
$toplanghtml = '—';
if (!empty($summary['top_languages'])) {
    $badges = [];
    foreach ($summary['top_languages'] as $tl) {
        $badges[] = html_writer::span(
            s($tl['name'] . ': ' . (int)$tl['count']),
            'badge bg-light text-dark border me-1 mb-1'
        );
    }
    $toplanghtml = implode(' ', $badges);
}

echo html_writer::start_div('row g-3 mb-4 contester-summary-cards');
echo html_writer::div(
    html_writer::div(
        html_writer::div(s(get_string('totalsubmissions', 'mod_contester')), 'text-muted small') .
        html_writer::div((string)(int)$summary['total'], 'fs-4 fw-bold'),
        'card card-body py-2'
    ),
    'col-sm-6 col-lg-3'
);
echo html_writer::div(
    html_writer::div(
        html_writer::div(s(get_string('acceptedsubmissions', 'mod_contester')), 'text-muted small') .
        html_writer::div(
            (string)(int)$summary['accepted'] . ' ' .
            html_writer::span('(' . number_format($summary['ac_pct'], 1) . '%)', 'fs-6 text-muted fw-normal'),
            'fs-4 fw-bold'
        ),
        'card card-body py-2'
    ),
    'col-sm-6 col-lg-3'
);
echo html_writer::div(
    html_writer::div(
        html_writer::div(s(get_string('uniquesolved', 'mod_contester')), 'text-muted small') .
        html_writer::div((string)(int)$summary['unique_solved'], 'fs-4 fw-bold'),
        'card card-body py-2'
    ),
    'col-sm-6 col-lg-3'
);
echo html_writer::div(
    html_writer::div(
        html_writer::div(s(get_string('toplanguages', 'mod_contester')), 'text-muted small mb-1') .
        html_writer::div($toplanghtml),
        'card card-body py-2'
    ),
    'col-sm-6 col-lg-3'
);
echo html_writer::end_div();

if (empty($rows)) {
    echo $OUTPUT->notification(get_string('nosolutions', 'mod_contester'), \core\output\notification::NOTIFY_INFO);
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-hover table-sm generaltable';
    $table->head = [
        'ID',
        get_string('problem', 'mod_contester'),
        get_string('modulename', 'mod_contester'),
        get_string('prlanguage', 'mod_contester'),
        get_string('date'),
        get_string('status', 'mod_contester'),
        get_string('passed', 'mod_contester'),
        get_string('action', 'mod_contester'),
    ];

    foreach ($rows as $row) {
        $cid = (int)$row->contester;
        $canviewlinks = isset($clickablemap[$cid]);
        $hasproblem = $row->problemname !== null && $row->problemname !== '';
        $hasmap = !empty($row->pm_id);

        if ($canviewlinks && $hasmap && $hasproblem) {
            $problemcell = html_writer::link(
                new moodle_url('/mod/contester/problem.php', ['a' => $cid, 'pid' => (int)$row->pm_id]),
                s((string)$row->problemname)
            );
        } else if ($hasproblem) {
            $problemcell = s((string)$row->problemname);
            if (!$hasmap && $canviewlinks) {
                $problemcell .= ' ' . html_writer::span(
                    s(get_string('deletedproblem', 'mod_contester')),
                    'badge bg-secondary text-white'
                );
            }
        } else {
            $problemcell = html_writer::span(
                '#' . (int)$row->problem . ' ' . s(get_string('deletedproblem', 'mod_contester')),
                'badge bg-secondary text-white'
            );
        }

        if ($canviewlinks) {
            $clabel = ($row->courseshortname !== null && $row->courseshortname !== '')
                ? ((string)$row->courseshortname . ': ' . (string)$row->contestername)
                : (string)$row->contestername;
            $contestcell = html_writer::link(
                new moodle_url('/mod/contester/view.php', ['a' => $cid]),
                s($clabel)
            );
            $idcell = html_writer::link(
                new moodle_url('/mod/contester/details.php', ['a' => $cid, 'sid' => (int)$row->id]),
                (string)(int)$row->id
            );
            $actions = html_writer::link(
                new moodle_url('/mod/contester/details.php', ['a' => $cid, 'sid' => (int)$row->id]),
                get_string('details', 'mod_contester'),
                ['class' => 'btn btn-outline-primary btn-sm me-1']
            ) . html_writer::link(
                new moodle_url('/mod/contester/show_solution.php', ['a' => $cid, 'sid' => (int)$row->id]),
                get_string('code', 'mod_contester'),
                ['class' => 'btn btn-outline-secondary btn-sm']
            );
        } else {
            $contestcell = html_writer::span(s(get_string('deletedcontest', 'mod_contester')), 'badge bg-secondary text-white');
            $idcell = (string)(int)$row->id;
            $actions = '—';
        }

        $testing = $row->testing_id !== null ? (object)[
            'id' => (int)$row->testing_id,
            'submitid' => (int)$row->id,
            'start_uts' => (int)$row->start_uts,
            'finish_uts' => $row->finish_uts !== null ? (int)$row->finish_uts : null,
            'compiled' => $row->compiled !== null ? (int)$row->compiled : null,
            'taken' => $row->taken !== null ? (int)$row->taken : null,
            'passed' => $row->passed !== null ? (int)$row->passed : null,
        ] : null;
        $verdictsum = \mod_contester\local\verdict::submit_summary($row, $testing);
        $passedtext = $verdictsum['taken'] > 0 ? ((int)$verdictsum['passed'] . ' / ' . (int)$verdictsum['taken']) : '—';

        $langcell = s((string)($row->langname ?? ('#' . (int)$row->lang)));
        if ($row->langname !== null && $row->langdisplay === null) {
            $langcell .= ' ' . html_writer::span(
                s(get_string('archivedlabel', 'mod_contester')),
                'badge bg-light text-muted border'
            );
        }

        $table->data[] = [
            $idcell,
            $problemcell,
            $contestcell,
            $langcell,
            userdate((int)$row->submitted_uts),
            html_writer::span(s((string)$verdictsum['label']), (string)$verdictsum['badge']),
            s($passedtext),
            $actions,
        ];
    }

    echo html_writer::div(html_writer::table($table), 'table-responsive');

    $pagingparams = $pageparams;
    unset($pagingparams['page']);
    echo $OUTPUT->paging_bar($total, $page, $perpage, new moodle_url('/mod/contester/user_solutions.php', $pagingparams));
}

echo $OUTPUT->footer();
