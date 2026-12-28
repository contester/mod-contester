<?php
// Standalone CLI unit test suite for mod_contester v2 pure helpers and bridge_client.
// Usage: php tests/standalone_test.php [optional mock bridge base URL]

declare(strict_types=1);

define('MOODLE_INTERNAL', true);
define('FORMAT_MOODLE', 0);
define('FORMAT_HTML', 1);
define('FORMAT_PLAIN', 2);
define('FORMAT_MARKDOWN', 4);
define('FEATURE_MOD_INTRO', 'mod_intro');
define('FEATURE_SHOW_DESCRIPTION', 'showdescription');
define('FEATURE_GROUPS', 'groups');
define('FEATURE_GROUPINGS', 'groupings');
define('FEATURE_GRADE_HAS_GRADE', 'grade_has_grade');
define('FEATURE_BACKUP_MOODLE2', 'backup_moodle2');
define('FEATURE_MOD_PURPOSE', 'mod_purpose');
define('MOD_PURPOSE_ASSESSMENT', 'assessment');

$root = dirname(__DIR__);
require_once $root . '/lib.php';
require_once $root . '/classes/local/bridge_exception.php';
require_once $root . '/classes/local/bridge_client.php';
require_once $root . '/classes/local/problem_ref.php';
require_once $root . '/classes/local/verdict.php';
require_once $root . '/classes/local/scoring.php';
require_once $root . '/classes/local/problem_order.php';
require_once $root . '/classes/local/problem_usage.php';
require_once $root . '/classes/local/user_history.php';
require_once $root . '/classes/local/stats.php';
require_once $root . '/classes/local/statement_assets.php';
require_once $root . '/classes/local/problem_sync.php';

use mod_contester\local\bridge_client;
use mod_contester\local\bridge_exception;
use mod_contester\local\problem_order;
use mod_contester\local\problem_usage;
use mod_contester\local\stats;
use mod_contester\local\user_history;
use mod_contester\local\problem_ref;
use mod_contester\local\problem_sync;
use mod_contester\local\scoring;
use mod_contester\local\statement_assets;
use mod_contester\local\verdict;

$passed = 0;
$failed = 0;

function assert_eq(mixed $actual, mixed $expected, string $label): void {
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
        return;
    }
    $failed++;
    fwrite(STDERR, sprintf("FAIL: %s\n  got:  %s\n  want: %s\n",
        $label, json_encode($actual), json_encode($expected)));
}

function assert_true(bool $cond, string $label): void {
    assert_eq($cond, true, $label);
}

// --- 1. Verdict tests ---
assert_eq(verdict::format_time_ms(null), '—', 'time null');
assert_eq(verdict::format_time_ms(125), '125 ms', 'time 125ms');
assert_eq(verdict::format_memory_bytes(null), '—', 'mem null');
assert_true(str_contains(verdict::format_memory_bytes(2048), '2'), 'mem 2KiB');

// Legacy bug fix: processed=255 && compiled=0 must report COMPILE_ERROR (2), not COMPILE_OK (1).
$ce = verdict::submit_summary(
    (object)['processed' => 255],
    (object)['compiled' => 0, 'passed' => 0, 'taken' => 0]
);
assert_eq($ce['code'], verdict::COMPILE_ERROR, 'uncompiled done submit is COMPILE_ERROR');
assert_eq($ce['finished'], true, 'uncompiled done submit is finished');
assert_eq($ce['compiled'], false, 'uncompiled done submit compiled=false');
assert_eq($ce['pending'], false, 'uncompiled done submit pending=false');

$failedSub = verdict::submit_summary((object)['processed' => 254], null);
assert_eq($failedSub['code'], verdict::TESTING_ERROR, 'processed=254 is TESTING_ERROR');
assert_eq($failedSub['finished'], true, 'processed=254 is finished');

$ac = verdict::submit_summary(
    (object)['processed' => 255],
    (object)['compiled' => 1, 'passed' => 10, 'taken' => 10]
);
assert_eq($ac['code'], verdict::ACCEPTED, 'all passed is ACCEPTED');
assert_eq($ac['pending'], false, 'accepted pending=false');

$testing = verdict::submit_summary(
    (object)['processed' => 1],
    (object)['compiled' => 1, 'passed' => 3, 'taken' => 5]
);
assert_eq($testing['code'], verdict::COMPILE_OK, 'in-progress compiled is COMPILE_OK');
assert_eq($testing['pending'], true, 'in-progress compiled pending=true');

$queued = verdict::submit_summary((object)['processed' => null], null);
assert_eq($queued['code'], verdict::QUEUED, 'null processed is QUEUED');
assert_eq($queued['pending'], true, 'queued pending=true');

// --- 2. Scoring tests ---
assert_eq(scoring::calculate_points(0, 10, 10), 30.0, 'first attempt full pass = 30');
assert_eq(scoring::calculate_points(5, 10, 10), 25.0, '6th attempt full pass = 25');
assert_eq(scoring::calculate_points(15, 10, 10), 15.0, '16th attempt full pass = 15');
assert_eq(scoring::calculate_points(40, 10, 10), 15.0, '41st attempt floor = 15');
assert_eq(scoring::calculate_points(0, 5, 10), 10.0, 'first attempt half pass = 30*0.5/1.5 = 10');
assert_eq(scoring::calculate_points(0, 0, 0), 0.0, 'CE/untested = 0');

$agg = scoring::aggregate_problem_attempts([
    ['id' => 1, 'submitted_uts' => 100, 'processed' => 255, 'compiled' => 0, 'passed' => 0, 'taken' => 0],
    ['id' => 2, 'submitted_uts' => 200, 'processed' => 255, 'compiled' => 1, 'passed' => 5, 'taken' => 10],
    ['id' => 3, 'submitted_uts' => 300, 'processed' => 255, 'compiled' => 1, 'passed' => 10, 'taken' => 10],
    ['id' => 4, 'submitted_uts' => 400, 'processed' => 255, 'compiled' => 1, 'passed' => 10, 'taken' => 10],
]);
assert_eq($agg['correct'], true, 'aggregate marks full pass correct');
assert_eq($agg['points'], 28.0, 'full pass after 2 prior attempts (CE + partial) = 28');
assert_eq($agg['sid'], 3, 'keeps earliest highest-point full pass sid');
assert_eq($agg['text'], '+ 28', 'formatted full pass text');

$aggPartial = scoring::aggregate_problem_attempts([
    ['id' => 10, 'submitted_uts' => 100, 'processed' => 255, 'compiled' => 1, 'passed' => 3, 'taken' => 10],
    ['id' => 11, 'submitted_uts' => 200, 'processed' => 1, 'compiled' => null, 'passed' => 0, 'taken' => 0],
]);
assert_eq($aggPartial['correct'], false, 'partial not marked correct');
assert_eq($aggPartial['pending'], true, 'in-progress sibling sets pending=true');
assert_eq($aggPartial['text'], '- (3/10)', 'partial text format');

$perProb = [
    1 => ['attempted' => true, 'correct' => true, 'points' => 30.0, 'ratio' => 1.0, 'has_attempts' => true],
    2 => ['attempted' => true, 'correct' => false, 'points' => 10.0, 'ratio' => 0.5, 'has_attempts' => true],
];
assert_eq(scoring::compute_contest_grade($perProb, 4, scoring::GRADEMODE_ATTEMPT_DECAY, 100.0), 33.33, 'grademode attempt decay (40/120*100)');
assert_eq(scoring::compute_contest_grade($perProb, 4, scoring::GRADEMODE_SOLVED_COUNT, 100.0), 25.0, 'grademode solved count (1/4*100)');
assert_eq(scoring::compute_contest_grade($perProb, 4, scoring::GRADEMODE_BEST_RATIO, 100.0), 37.5, 'grademode best ratio (1.5/4*100)');

// --- 2b. Journal sorting tests ---
$journalInput = [
    10 => [
        'user' => (object)['id' => 10, 'lastname' => 'Петров', 'firstname' => 'Алексей'],
        'problems' => [],
        'solved' => 2,
        'total_points' => 50.0,
    ],
    20 => [
        'user' => (object)['id' => 20, 'lastname' => 'Абрамов', 'firstname' => 'Борис'],
        'problems' => [],
        'solved' => 1,
        'total_points' => 29.0,
    ],
    30 => [
        'user' => (object)['id' => 30, 'lastname' => 'Иванов', 'firstname' => 'Сергей'],
        'problems' => [],
        'solved' => 2,
        'total_points' => 55.0,
    ],
    40 => [
        'user' => (object)['id' => 40, 'lastname' => 'Борисов', 'firstname' => 'Дмитрий'],
        'problems' => [],
        'solved' => 2,
        'total_points' => 55.0,
    ],
];
assert_eq(array_keys(scoring::sort_journal_entries($journalInput)), [20, 40, 30, 10], 'journal default sort is alphabetical ascending');
assert_eq(array_keys(scoring::sort_journal_entries($journalInput, 'name', 'desc')), [10, 30, 40, 20], 'journal name desc reverses alpha');
assert_eq(array_keys(scoring::sort_journal_entries($journalInput, 'solved')), [40, 30, 10, 20], 'journal solved desc ties by points then alpha');
assert_eq(array_keys(scoring::sort_journal_entries($journalInput, 'solved', 'asc')), [20, 10, 40, 30], 'journal solved asc ties by points asc then alpha asc');
assert_eq(array_keys(scoring::sort_journal_entries($journalInput, 'points')), [40, 30, 10, 20], 'journal points desc ties by solved then alpha');
assert_eq(array_keys(scoring::sort_journal_entries($journalInput, 'points', 'asc')), [20, 10, 40, 30], 'journal points asc ties by solved asc then alpha asc');
assert_eq(array_keys(scoring::sort_journal_entries($journalInput, 'bogus', 'bogus')), [20, 40, 30, 10], 'journal invalid sort falls back to name asc');

// --- 2c. Problem order tests ---
assert_eq(problem_order::compute_reordered_ids([10, 20, 30, 40], [30, 10, 40, 20]), [30, 10, 40, 20], 'reordered exact permutation');
assert_eq(problem_order::compute_reordered_ids([10, 20, 30], [30, 999, 30, 0]), [30, 10, 20], 'reordered drops invalid/dupes and appends omitted');
assert_eq(problem_order::compute_reordered_ids([10, 20, 30], []), [10, 20, 30], 'reordered empty keeps current');
assert_eq(problem_order::compute_moved_ids([10, 20, 30], 20, 'up'), [20, 10, 30], 'move middle up');
assert_eq(problem_order::compute_moved_ids([10, 20, 30], 20, 'down'), [10, 30, 20], 'move middle down');
assert_eq(problem_order::compute_moved_ids([10, 20, 30], 10, 'up'), [10, 20, 30], 'move first up is no-op');
assert_eq(problem_order::compute_moved_ids([10, 20, 30], 30, 'down'), [10, 20, 30], 'move last down is no-op');
assert_eq(problem_order::compute_moved_ids([10, 20, 30], 999, 'up'), [10, 20, 30], 'move missing id is no-op');
assert_eq(problem_order::compute_moved_ids([10, 20, 30], 20, 'sideways'), [10, 20, 30], 'move invalid dir is no-op');

$navList = [
    (object)['pm_id' => 101, 'dbid' => 1, 'name' => 'A+B'],
    ['pm_id' => 102, 'dbid' => 2, 'name' => 'Sort'],
    (object)['id' => 103, 'dbid' => 3, 'name' => 'Graphs'],
];
$navFirst = problem_order::compute_navigation($navList, 101);
assert_eq($navFirst['index'], 0, 'nav first index=0');
assert_eq($navFirst['total'], 3, 'nav total=3');
assert_eq($navFirst['prev'], null, 'nav first has no prev');
assert_eq($navFirst['current']['number'], 1, 'nav first number=1');
assert_eq($navFirst['next']['pm_id'], 102, 'nav first next=102');

$navMid = problem_order::compute_navigation($navList, 102);
assert_eq($navMid['prev']['pm_id'], 101, 'nav mid prev=101');
assert_eq($navMid['next']['pm_id'], 103, 'nav mid next=103');
assert_eq($navMid['next']['name'], 'Graphs', 'nav mid next name=Graphs');

$navLast = problem_order::compute_navigation($navList, 103);
assert_eq($navLast['prev']['pm_id'], 102, 'nav last prev=102');
assert_eq($navLast['next'], null, 'nav last has no next');

$navMiss = problem_order::compute_navigation($navList, 999);
assert_eq($navMiss['index'], -1, 'nav missing index=-1');
assert_eq($navMiss['prev'], null, 'nav missing prev=null');
assert_eq($navMiss['current'], null, 'nav missing current=null');
assert_eq($navMiss['next'], null, 'nav missing next=null');

// --- 2d. Problem usage counts tests ---
$usageCounts = problem_usage::aggregate_counts([
    ['problemid' => 1, 'contesterid' => 10],
    ['problemid' => 1, 'contesterid' => 10], // duplicate pair ignored
    (object)['problemid' => 1, 'contesterid' => 20],
    ['problemid' => 1, 'contesterid' => 30],
    ['problemid' => 2, 'contesterid' => 20],
    ['problemid' => 0, 'contesterid' => 10], // invalid ignored
], [10 => true, 20 => false, 30 => true]);
assert_eq($usageCounts[1], ['visible' => 2, 'hidden' => 1, 'total' => 3], 'usage counts dedupe and split visible/hidden');
assert_eq($usageCounts[2], ['visible' => 0, 'hidden' => 1, 'total' => 1], 'usage counts hidden only');
assert_true(!isset($usageCounts[0]), 'usage counts skips invalid problemid');

// --- 2e. User history pure helper tests ---
assert_eq(user_history::is_accepted_row(['processed' => 255, 'compiled' => 1, 'taken' => 10, 'passed' => 10]), true, 'AC row');
assert_eq(user_history::is_accepted_row((object)['processed' => 255, 'compiled' => 1, 'taken' => 10, 'passed' => 9]), false, 'partial not AC');
assert_eq(user_history::is_accepted_row(['processed' => 255, 'compiled' => 0, 'taken' => 0, 'passed' => 0]), false, 'CE not AC');
assert_eq(user_history::is_accepted_row(['processed' => 1, 'compiled' => 1, 'taken' => 5, 'passed' => 5]), false, 'testing not AC');

$sampleSubs = [
    ['id' => 1, 'problem' => 10, 'lang' => 1, 'langname' => 'C++', 'processed' => 255, 'compiled' => 1, 'taken' => 5, 'passed' => 5],
    ['id' => 2, 'problem' => 10, 'lang' => 1, 'langname' => 'C++', 'processed' => 255, 'compiled' => 1, 'taken' => 5, 'passed' => 3],
    ['id' => 3, 'problem' => 10, 'lang' => 2, 'langname' => 'Python 3', 'processed' => 255, 'compiled' => 1, 'taken' => 5, 'passed' => 5],
    ['id' => 4, 'problem' => 20, 'lang' => 2, 'langname' => 'Python 3', 'processed' => 255, 'compiled' => 1, 'taken' => 8, 'passed' => 8],
    ['id' => 5, 'problem' => 30, 'lang' => 3, 'langname' => 'Pascal', 'processed' => 255, 'compiled' => 0, 'taken' => 0, 'passed' => 0],
];
$filteredAc = user_history::filter_problem_submissions($sampleSubs, 'ac');
assert_eq($filteredAc['mode'], 'ac', 'filter mode ac');
assert_eq($filteredAc['accepted_count'], 3, 'filter ac count=3');
assert_eq($filteredAc['total_count'], 5, 'filter total count=5');
assert_eq(count($filteredAc['rows']), 3, 'filter ac rows=3');

$filteredAll = user_history::filter_problem_submissions($sampleSubs, 'all');
assert_eq($filteredAll['mode'], 'all', 'filter mode all');
assert_eq(count($filteredAll['rows']), 5, 'filter all rows=5');

$histSummary = user_history::build_summary($sampleSubs, 2);
assert_eq($histSummary['total'], 5, 'summary total=5');
assert_eq($histSummary['accepted'], 3, 'summary accepted=3');
assert_eq($histSummary['ac_pct'], 60.0, 'summary ac_pct=60.0');
assert_eq($histSummary['unique_solved'], 2, 'summary unique_solved=2');
assert_eq(count($histSummary['top_languages']), 2, 'summary top_languages capped at 2');
assert_eq($histSummary['top_languages'][0]['name'], 'C++', 'summary top lang tie breaks alphabetically');
assert_eq($histSummary['top_languages'][0]['count'], 2, 'summary top lang count=2');

$utc = new DateTimeZone('UTC');
$dr = user_history::parse_date_range('2026-01-10', '2026-01-12', $utc);
assert_eq($dr['invalid'], false, 'valid date range');
assert_eq($dr['from_uts'], (new DateTimeImmutable('2026-01-10 00:00:00', $utc))->getTimestamp(), 'date range from start of day');
assert_eq($dr['to_uts'], (new DateTimeImmutable('2026-01-12 23:59:59', $utc))->getTimestamp(), 'date range to end of day');

$drSwap = user_history::parse_date_range('2026-05-10', '2026-05-01', $utc);
assert_eq($drSwap['from_value'], '2026-05-01', 'date range swaps from');
assert_eq($drSwap['to_value'], '2026-05-10', 'date range swaps to');
assert_true($drSwap['from_uts'] < $drSwap['to_uts'], 'swapped timestamps ordered');

$drBad = user_history::parse_date_range('2026-02-31', 'not-a-date', $utc);
assert_eq($drBad['invalid'], true, 'invalid dates flagged');
assert_eq($drBad['from_uts'], null, 'invalid from null');
assert_eq($drBad['to_uts'], null, 'invalid to null');

// --- 2f. Language statistics pure helper tests ---
$langStats = stats::build_language_rows([
    ['langid' => 1, 'langname' => 'C++ (g++)', 'langext' => 'g++', 'langdisplay' => 10, 'total_submits' => 60, 'accepted_submits' => 30, 'unique_users' => 15],
    ['langid' => 2, 'langname' => 'Old Pascal', 'langext' => 'dpr', 'langdisplay' => null, 'total_submits' => 40, 'accepted_submits' => 10, 'unique_users' => 8],
], 20);
assert_eq($langStats['totals'], ['total_submits' => 100, 'accepted_submits' => 40, 'ac_pct' => 40.0, 'unique_users' => 20], 'stats totals');
assert_eq($langStats['rows'][0]['name'], 'C++ (g++)', 'stats sorted desc by submits');
assert_eq($langStats['rows'][0]['share_pct'], 60.0, 'stats share_pct 60%');
assert_eq($langStats['rows'][0]['ac_pct'], 50.0, 'stats ac_pct 50%');
assert_eq($langStats['rows'][0]['archived'], false, 'active language not archived');
assert_eq($langStats['rows'][1]['archived'], true, 'null display language marked archived');
assert_eq($langStats['rows'][1]['share_pct'], 40.0, 'archived language kept individually');
assert_eq($langStats['rows'][1]['ac_pct'], 25.0, 'archived language ac_pct 25%');

$emptyStats = stats::build_language_rows([], 0);
assert_eq($emptyStats['totals']['ac_pct'], 0.0, 'empty stats no division by zero');

$yearly = stats::build_yearly_breakdown([
    ['year' => 2025, 'langid' => 1, 'langname' => 'C++', 'langext' => 'g++', 'langdisplay' => 10, 'total_submits' => 30, 'accepted_submits' => 15, 'unique_users' => 10],
    ['year' => 2026, 'langid' => 1, 'langname' => 'C++', 'langext' => 'g++', 'langdisplay' => 10, 'total_submits' => 40, 'accepted_submits' => 20, 'unique_users' => 12],
    ['year' => 2026, 'langid' => 2, 'langname' => 'Old Pascal', 'langext' => 'dpr', 'langdisplay' => null, 'total_submits' => 10, 'accepted_submits' => 2, 'unique_users' => 3],
], [2025 => 10, 2026 => 14]);
assert_eq($yearly['years_asc'], [2025, 2026], 'yearly years_asc');
assert_eq($yearly['years_desc'], [2026, 2025], 'yearly years_desc');
assert_eq($yearly['languages'][0]['langid'], 1, 'yearly languages sorted by total');
assert_eq($yearly['languages'][1]['archived'], true, 'yearly archived preserved');
assert_eq($yearly['year_totals'][2026], ['total_submits' => 50, 'accepted_submits' => 22, 'ac_pct' => 44.0, 'unique_users' => 14], 'yearly 2026 totals');
assert_eq($yearly['matrix'][2026][1]['share_pct'], 80.0, 'yearly 2026 C++ share 80%');
assert_eq($yearly['matrix'][2026][2]['share_pct'], 20.0, 'yearly 2026 Pascal share 20%');
assert_true(stats::year_sql_expr('postgres') !== null, 'postgres year SQL expr');
assert_true(stats::year_sql_expr('mysql') !== null, 'mysql year SQL expr');
assert_eq(stats::year_sql_expr('sqlite'), null, 'sqlite uses fallback');

// --- 3. Statement assets tests ---
$imgRes = statement_assets::rewrite_img_task_urls(
    '<p><img src="http://school.sgu.ru/file.php/1/img_task/tree.png"><img src="https://school.sgu.ru/file.php/1/img_task/435.gif"><img src="https://example.org/keep.png"></p>'
);
assert_eq($imgRes['files'], ['tree.png', '435.gif'], 'extracts both http and https img_task files');
assert_true(str_contains($imgRes['html'], '@@PLUGINFILE@@/tree.png'), 'rewrites http img_task');
assert_true(str_contains($imgRes['html'], '@@PLUGINFILE@@/435.gif'), 'rewrites https img_task');
assert_true(str_contains($imgRes['html'], 'https://example.org/keep.png'), 'keeps external url untouched');

$relRes = statement_assets::rewrite_relative_asset_urls(
    '<img src="./fig1.png"><img src="fig2.svg"><link rel="stylesheet" href="style.css"><img src="https://cdn.example/a.png">',
    ['fig1.png', 'fig2.svg', 'style.css']
);
assert_true(str_contains($relRes, 'src="@@PLUGINFILE@@/fig1.png"'), 'rewrites ./ relative img');
assert_true(str_contains($relRes, 'src="@@PLUGINFILE@@/fig2.svg"'), 'rewrites bare relative img');
assert_true(str_contains($relRes, 'href="@@PLUGINFILE@@/style.css"'), 'rewrites relative css');
assert_true(str_contains($relRes, 'src="https://cdn.example/a.png"'), 'leaves absolute https untouched');

// --- 4. problem_sync::extract_sync_data tests ---
$polygonHtml = '<div class="legend"><p>Compute \\(a+b\\).</p><img src="graph.png"></div>'
    . '<div class="input-specification"><div class="section-title">Input</div><p>Two ints.</p></div>'
    . '<div class="output-specification"><div class="section-title">Output</div><p>Sum.</p></div>'
    . '<div class="notes"><p>Note text.</p></div>';

$synced = problem_sync::extract_sync_data([
    'summary' => [
        'problemUrl' => 'polygon://main/p/akazachkova/aplusb',
        'revision' => 3,
        'names' => ['english' => 'A+B', 'russian' => 'А+Б'],
        'timeLimitMicros' => '2500000',
        'memoryLimit' => '268435456',
    ],
    'statement' => [
        'format' => 'html',
        'content' => base64_encode($polygonHtml),
        'assets' => [
            ['name' => 'graph.png', 'contentType' => 'image/png', 'content' => base64_encode('PNGDATA')],
        ],
    ],
    'samples' => [
        ['testId' => 1, 'input' => base64_encode("1 2\n"), 'answer' => base64_encode("3\n")],
    ],
]);
assert_eq($synced['backend_ref'], 'polygon://main/p/akazachkova/aplusb', 'sync backend_ref');
assert_eq($synced['backend_revision'], 3, 'sync revision');
assert_eq($synced['name'], 'А+Б', 'sync prefers russian name');
assert_eq($synced['timelimit_ms'], 2500, 'sync converts int64 string micros to ms');
assert_eq($synced['memorylimit_bytes'], 268435456, 'sync converts int64 string memoryLimit');
assert_eq($synced['statement_format'], FORMAT_HTML, 'sync sets FORMAT_HTML (1)');
assert_true(str_contains($synced['description'], '@@PLUGINFILE@@/graph.png'), 'sync rewrites asset url in legend');
assert_true(str_contains($synced['input_format'], 'Two ints.'), 'sync extracts input-specification');
assert_true(!str_contains($synced['input_format'], 'section-title'), 'sync strips section-title heading');
assert_true(str_contains($synced['output_format'], 'Sum.') && str_contains($synced['output_format'], 'Note text.'), 'sync appends notes to output');
assert_eq($synced['assets'][0]['content'], 'PNGDATA', 'sync decodes asset bytes');
assert_eq($synced['samples'][0]['input'], "1 2\n", 'sync decodes sample input');
assert_eq($synced['samples'][0]['output'], "3\n", 'sync decodes sample answer');
assert_eq($synced['warnings'], [], 'sync html with statement has no warnings');

// --- 4b. problem_sync Cyrillic UTF-8, interaction/scoring, math normalization, MIME & PDF tests ---
$cyrillicHtml = '<div class="legend"><p>Даны числа $$$a+b$$$ и сумма:</p>'
    . '<p>$$$$$$\\sum_{i=1}^n i$$$$$$</p>'
    . '<p>Обычный MathJax: $$x^2$$ и <code>$$$raw_code$$$</code></p>'
    . '<pre><code>$$$raw_pre$$$</code></pre></div>'
    . '<div class="interaction"><div class="section-title">Протокол взаимодействия</div><p>Выведите запрос.</p></div>'
    . '<div class="input-specification"><div class="section-title">Входные данные</div><p>Одно число $n$.</p></div>'
    . '<div class="output-specification"><div class="section-title">Выходные данные</div><p>Ответ.</p></div>'
    . '<div class="scoring"><div class="section-title">Система оценки</div><p>Баллы за подзадачи.</p></div>'
    . '<div class="notes"><p>Примечание на русском.</p></div>';

$syncedRu = problem_sync::extract_sync_data([
    'summary' => [
        'problemUrl' => 'https://polygon.codeforces.com/tok123/teacher/task-a',
        'revision' => 5,
        'names' => ['russian' => 'Задача с кириллицей'],
    ],
    'statement' => [
        'format' => 'text/html; charset=utf-8',
        'language' => 'russian',
        'content' => base64_encode($cyrillicHtml),
    ],
    'warnings' => ['Statement uses fallback fonts'],
]);
assert_eq($syncedRu['statement_format'], FORMAT_HTML, 'text/html; charset=utf-8 maps to FORMAT_HTML');
assert_true(str_contains($syncedRu['description'], 'Даны числа \\(a+b\\) и сумма:'), 'cyrillic UTF-8 preserved and inline $$$ normalized');
assert_true(str_contains($syncedRu['description'], '\\[\\sum_{i=1}^n i\\]'), 'display $$$$$$ normalized to \\[...\\]');
assert_true(str_contains($syncedRu['description'], '$$x^2$$'), 'standard $$x$$ untouched');
assert_true(str_contains($syncedRu['description'], '<code>$$$raw_code$$$</code>'), 'code tag $$$ untouched');
assert_true(str_contains($syncedRu['description'], '<pre><code>$$$raw_pre$$$</code></pre>'), 'pre tag $$$ untouched');
assert_true(str_contains($syncedRu['input_format'], 'Одно число $n$.'), 'single $ untouched and cyrillic input kept');
assert_true(str_contains($syncedRu['output_format'], 'Протокол взаимодействия') && str_contains($syncedRu['output_format'], 'Выведите запрос.'), 'interaction section and heading kept');
assert_true(str_contains($syncedRu['output_format'], 'Система оценки') && str_contains($syncedRu['output_format'], 'Баллы за подзадачи.'), 'scoring section and heading kept');
assert_true(str_contains($syncedRu['output_format'], 'Примечание на русском.'), 'notes section kept in cyrillic');
assert_eq($syncedRu['warnings'], [['code' => 'bridge_warning', 'detail' => 'Statement uses fallback fonts']], 'bridge warnings passed through');

$syncedMd = problem_sync::extract_sync_data([
    'summary' => ['problemUrl' => 'direct://school/md-task'],
    'statement' => [
        'format' => 'text/markdown; charset=utf-8',
        'content' => base64_encode('Compute $$$a+b$$$ and see ![fig](fig.png)'),
    ],
]);
assert_eq($syncedMd['statement_format'], FORMAT_MARKDOWN, 'text/markdown maps to FORMAT_MARKDOWN');
assert_true(str_contains($syncedMd['description'], '\\(a+b\\)'), 'markdown math normalized');

$syncedTex = problem_sync::extract_sync_data([
    'summary' => ['problemUrl' => 'direct://school/tex-task'],
    'statement' => [
        'format' => 'application/x-tex',
        'content' => base64_encode('$$$a+b$$$ \\textbf{hi}'),
    ],
]);
assert_eq($syncedTex['statement_format'], FORMAT_PLAIN, 'application/x-tex maps to FORMAT_PLAIN');
assert_eq($syncedTex['description'], '$$$a+b$$$ \\textbf{hi}', 'plain tex left verbatim');

$pdfBytes = "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF";
$syncedPdf = problem_sync::extract_sync_data([
    'summary' => ['problemUrl' => 'polygon://main/p/owner/pdf-task'],
    'statement' => [
        'format' => 'application/pdf',
        'language' => 'russian',
        'content' => base64_encode($pdfBytes),
    ],
]);
assert_eq($syncedPdf['statement_format'], FORMAT_HTML, 'pdf fallback sets FORMAT_HTML');
assert_true(!str_contains($syncedPdf['description'], '%PDF-'), 'pdf bytes never placed in description');
assert_true(str_contains($syncedPdf['description'], '@@PLUGINFILE@@/statement-russian.pdf'), 'pdf description links pluginfile');
assert_eq($syncedPdf['assets'][0]['name'], 'statement-russian.pdf', 'pdf attached as statement-russian.pdf');
assert_eq($syncedPdf['assets'][0]['content_type'], 'application/pdf', 'pdf content type preserved');
assert_eq($syncedPdf['assets'][0]['content'], $pdfBytes, 'pdf raw bytes stored in asset');
assert_eq($syncedPdf['warnings'], [['code' => 'statement_pdf_fallback', 'detail' => 'statement-russian.pdf']], 'pdf emits statement_pdf_fallback warning');

$syncedMissing = problem_sync::extract_sync_data([
    'summary' => ['problemUrl' => 'polygon://main/p/owner/no-stmt'],
]);
assert_eq($syncedMissing['warnings'], [['code' => 'statement_missing', 'detail' => '']], 'missing statement emits warning');

// --- 4c. problem_ref validation and classification tests ---
$ex = new bridge_exception('boom', 502, null, 28);
assert_eq($ex->get_curl_errno(), 28, 'bridge_exception stores curl errno');
$exDefault = new bridge_exception('boom', 500);
assert_eq($exDefault->get_curl_errno(), 0, 'bridge_exception defaults curl errno to 0');

assert_true(problem_ref::validate_url('https://polygon.codeforces.com/tok123/owner/aplusb')['ok'], 'valid descriptor URL');
assert_true(problem_ref::validate_url('https://polygon.codeforces.com/p/owner/aplusb@4')['ok'], 'valid descriptor URL with @rev');
assert_true(problem_ref::validate_url('polygon://main/p/owner/aplusb')['ok'], 'valid polygon:// p/owner/name');
assert_true(problem_ref::validate_url('polygon://main/5001/A')['ok'], 'valid polygon:// contest ref');
assert_true(problem_ref::validate_url('polygon://main/p/owner/aplusb@3')['ok'], 'valid polygon:// with @rev');
assert_true(problem_ref::validate_url('polygon://main/https://polygon.codeforces.com/tok/owner/aplusb@2')['ok'], 'valid embedded https in polygon://');
assert_true(problem_ref::validate_url('https://polygon.codeforces.com/p?problemId=12345')['ok'], 'valid https /p?problemId=');
assert_true(problem_ref::validate_url('https://polygon.codeforces.com/edit-start?problemId=12345&ccid=abc')['ok'], 'valid https /edit-start?problemId=&ccid=');
assert_true(problem_ref::validate_url('https://polygon.codeforces.com/problem?problemId=12345')['ok'], 'valid https /problem?problemId=');
assert_true(problem_ref::validate_url('https://polygon.codeforces.com/statements?problemId=12345')['ok'], 'valid https /statements?problemId=');
assert_true(problem_ref::validate_url('https://polygon.codeforces.com/packages?problemId=12345')['ok'], 'valid https /packages?problemId=');
assert_true(problem_ref::validate_url('https://polygon.codeforces.com/problems?problemId=123&ccid=9')['ok'], 'valid https /problems?problemId=&ccid=');
assert_true(problem_ref::validate_url('https://polygon.codeforces.com/id/12345')['ok'], 'valid https /id/<id>');
assert_true(problem_ref::validate_url('polygon://main/id/12345')['ok'], 'valid polygon:// id/<id>');
assert_true(problem_ref::validate_url('polygon://main/id/12345@4')['ok'], 'valid polygon:// id/<id>@rev');
assert_true(problem_ref::validate_url('polygon://main/p?problemId=12345')['ok'], 'valid polygon:// p?problemId=');
assert_true(problem_ref::validate_url('https://polygon.codeforces.com/tok/owner/task?xproblemId=abc')['ok'], 'xproblemId not confused with problemId');
assert_true(problem_ref::validate_url('https://polygon.codeforces.com/tok/owner/task?foo=1&amp;problemId=abc')['ok'], 'html-escaped amp;problemId not parsed as problemId');
assert_true(problem_ref::validate_url('direct://school/a-plus-b')['ok'], 'valid direct:// URI');

assert_eq(problem_ref::validate_url('')['code'], 'empty', 'reject empty URL');
assert_eq(problem_ref::validate_url('   ')['code'], 'empty', 'reject whitespace-only URL');
assert_eq(problem_ref::validate_url('https://example.org/' . str_repeat('a', 250))['code'], 'too_long', 'reject >255 URL');
assert_eq(problem_ref::validate_url('polygon://main/p/owner/my task')['code'], 'whitespace', 'reject internal whitespace');
assert_eq(problem_ref::validate_url('https://polygon.codeforces.com/tok/owner/task@0')['code'], 'invalid_revision_suffix', 'reject @0');
assert_eq(problem_ref::validate_url('polygon://main/p/owner/task@abc')['code'], 'invalid_revision_suffix', 'reject @abc');
assert_eq(problem_ref::validate_url('https://polygon.codeforces.com/edit-12345')['code'], 'polygon_editor_url', 'reject /edit- URL');
assert_eq(problem_ref::validate_url('https://polygon.codeforces.com/problems')['code'], 'polygon_editor_url', 'reject /problems URL');
assert_eq(problem_ref::validate_url('https://polygon.codeforces.com/edit-start?ccid=abc')['code'], 'polygon_editor_url', 'reject /edit-start?ccid= URL');
assert_eq(problem_ref::validate_url('https://polygon.codeforces.com/p?problemId=abc')['code'], 'polygon_editor_url', 'reject non-numeric ?problemId=');
assert_eq(problem_ref::validate_url('https://polygon.codeforces.com/id/abc')['code'], 'polygon_editor_url', 'reject non-numeric https /id/abc');
assert_eq(problem_ref::validate_url('polygon://main/id/abc')['code'], 'polygon_editor_url', 'reject non-numeric polygon:// id/abc');
assert_eq(problem_ref::validate_url('https://polygon.codeforces.com/c/5001')['code'], 'polygon_contest_page_url', 'reject /c/5001 URL');
assert_eq(problem_ref::validate_url('https://polygon.codeforces.com/c/5001/contest.xml')['code'], 'polygon_contest_page_url', 'reject /c/5001/contest.xml');
assert_eq(problem_ref::validate_url('https://polygon.codeforces.com/tok/owner/task/problem.xml')['code'], 'trailing_problem_xml', 'reject trailing problem.xml');
assert_eq(problem_ref::validate_url('polygon://main/p/owner/task/problem.xml')['code'], 'trailing_problem_xml', 'reject polygon:// trailing problem.xml');
assert_eq(problem_ref::validate_url('polygon://main/owner/name')['code'], 'polygon_short_path', 'reject 2-segment polygon://');
assert_eq(problem_ref::validate_url('https://polygon.codeforces.com/owner/name')['code'], 'polygon_short_path', 'reject 2-segment polygon https URL');
assert_eq(problem_ref::validate_url('polygon://bad instance/p/o/n')['code'], 'whitespace', 'reject whitespace in instance');
assert_eq(problem_ref::validate_url('polygon://main')['code'], 'invalid_polygon_uri', 'reject polygon:// without tail');
assert_eq(problem_ref::validate_url('direct://School/a+b')['code'], 'invalid_direct_uri', 'reject invalid direct:// URI');
assert_eq(problem_ref::validate_url('ftp://example.org/task')['code'], 'unsupported_scheme', 'reject ftp://');
assert_eq(problem_ref::validate_url('polygon.codeforces.com/tok/owner/task')['code'], 'unsupported_scheme', 'reject missing scheme');

assert_true(problem_ref::validate_slug('a-plus_b01')['ok'], 'valid slug');
assert_eq(problem_ref::validate_slug('')['code'], 'empty', 'empty slug');
assert_eq(problem_ref::validate_slug('UpperCase')['code'], 'invalid_slug', 'uppercase slug rejected');
assert_eq(problem_ref::validate_slug('-leading-dash')['code'], 'invalid_slug', 'leading dash slug rejected');
assert_eq(problem_ref::validate_slug(str_repeat('a', 65))['code'], 'invalid_slug', '65-char slug rejected');

assert_eq(problem_ref::classify_bridge_error(0, 'timed out', 28)['code'], 'timeout', 'classify curl 28 timeout');
assert_eq(problem_ref::classify_bridge_error(504, 'gateway timeout')['code'], 'timeout', 'classify HTTP 504 timeout');
assert_eq(problem_ref::classify_bridge_error(0, 'Failed to connect', 7)['code'], 'unreachable', 'classify curl 7 unreachable');
assert_eq(problem_ref::classify_bridge_error(413, 'archive too big', 0, true)['code'], 'upload_too_large', 'classify 413');
assert_eq(problem_ref::classify_bridge_error(429, 'too many requests')['code'], 'rate_limited', 'classify 429');
assert_eq(problem_ref::classify_bridge_error(502, 'unknown polygon instance "foo"')['code'], 'unknown_instance', 'classify unknown instance');
assert_eq(problem_ref::classify_bridge_error(502, 'problem has no READY package')['code'], 'package_not_ready', 'classify no READY package');
assert_eq(problem_ref::classify_bridge_error(400, 'archive does not contain problem.xml', 0, true)['code'], 'invalid_zip', 'classify missing problem.xml');
assert_eq(problem_ref::classify_bridge_error(502, 'file is not a valid zip', 0, true)['code'], 'invalid_zip', 'classify upload invalid zip');
assert_eq(problem_ref::classify_bridge_error(400, 'invalid problem slug "Bad"', 0, true)['code'], 'invalid_slug', 'classify invalid slug');
assert_eq(problem_ref::classify_bridge_error(409, 'problem reference requires Polygon API credentials')['code'], 'api_required', 'classify 409 api_required');
assert_eq(problem_ref::classify_bridge_error(502, 'legacy failed (HTTP 403 forbidden); API fallback failed: problem 123 has no READY package')['code'], 'package_not_ready', 'classify hybrid fallback package_not_ready');
assert_eq(problem_ref::classify_bridge_error(403, 'forbidden')['code'], 'polygon_access_or_cloudflare', 'classify 403');
assert_eq(problem_ref::classify_bridge_error(502, 'failed to parse problem xml: syntax error')['code'], 'polygon_access_or_cloudflare', 'classify XML syntax error (Cloudflare)');
assert_eq(problem_ref::classify_bridge_error(502, 'response is not a zip', 0, false)['code'], 'polygon_access_or_cloudflare', 'classify sync non-zip (Cloudflare)');
assert_eq(problem_ref::classify_bridge_error(404, 'not found')['code'], 'not_found_or_unshared', 'classify 404');
assert_eq(problem_ref::classify_bridge_error(502, 'problem not found via API')['code'], 'not_found_or_unshared', 'classify not found via API');
assert_eq(problem_ref::classify_bridge_error(400, 'bad request')['code'], 'invalid_url', 'classify 400');
assert_eq(problem_ref::classify_bridge_error(502, 'cannot find owner/name in url')['code'], 'invalid_url', 'classify cannot find owner/name');
assert_eq(problem_ref::classify_bridge_error(500, 'unexpected internal panic')['code'], 'generic', 'classify generic fallback');

// --- 4b. Core callback tests ---
assert_eq(contester_supports(FEATURE_MOD_PURPOSE), 'assessment', 'supports FEATURE_MOD_PURPOSE returns string assessment');
assert_eq(contester_supports(FEATURE_MOD_INTRO), true, 'supports FEATURE_MOD_INTRO');
assert_eq(contester_supports(FEATURE_SHOW_DESCRIPTION), true, 'supports FEATURE_SHOW_DESCRIPTION');
assert_eq(contester_supports(FEATURE_GROUPS), true, 'supports FEATURE_GROUPS');
assert_eq(contester_supports(FEATURE_GROUPINGS), true, 'supports FEATURE_GROUPINGS');
assert_eq(contester_supports(FEATURE_GRADE_HAS_GRADE), true, 'supports FEATURE_GRADE_HAS_GRADE');
assert_eq(contester_supports(FEATURE_BACKUP_MOODLE2), true, 'supports FEATURE_BACKUP_MOODLE2');
assert_eq(contester_supports('unknown_feature'), null, 'supports unknown feature returns null');

// --- 5. Optional live mock bridge_client tests ---
$mockUrl = $argv[1] ?? '';
if ($mockUrl !== '') {
    $client = new bridge_client($mockUrl, 'test-secret-token', 10);

    $ping = $client->ping(true);
    assert_eq($ping['ok'], true, 'mock ping ok');
    assert_eq($ping['frontend_id'], 'school', 'mock ping frontend_id');

    $caps = $client->get_capabilities(true);
    assert_eq($caps['modules'][0]['module_id'], 'py3', 'mock capabilities module_id');

    $binSrc = "#include <stdio.h>\n// binary\x00byte\n";
    $sub = $client->create_submit(42, 7, 100, 11, $binSrc, 1, 1700000000);
    assert_eq($sub['submit_id'], 555, 'mock submit_id');
    assert_eq($sub['echo_io_method'], 1, 'mock submit io_method');
    assert_eq($sub['echo_source_len'], strlen($binSrc), 'mock submit binary-safe source_base64');

    $rj = $client->rejudge(['submit_ids' => [555]], 10);
    assert_eq($rj['submitted'], 1, 'mock rejudge submitted');

    $src = $client->get_submit_source(555, false);
    assert_eq($src['body'], 'print(1)', 'mock source body');
    assert_eq($src['source'], 'local', 'mock X-Bridge-Artifact-Source');

    $comp = $client->get_testing_compile(777, 1024);
    assert_eq($comp['testing_id'], 777, 'mock compile testing_id');

    $tests = $client->get_testing_tests(777, 1024);
    assert_eq(count($tests['tests']), 1, 'mock tests count');

    $art = $client->get_testing_artifact(777, 'tester_out', 1, true);
    assert_eq($art['body'], "ok\n", 'mock test artifact body');
    assert_eq($art['filename'], 'testing-777-test-1-tester_out.txt', 'mock artifact filename');

    $tmpZip = tempnam(sys_get_temp_dir(), 'mc-test-');
    file_put_contents($tmpZip, 'PKTEST');
    try {
        $up = $client->upload_problem('aplusb', 'polygon_zip', $tmpZip, 'aplusb.zip');
        assert_eq($up['problemUrl'], 'polygon://main/p/u/aplusb', 'mock upload problemUrl');
    } finally {
        @unlink($tmpZip);
    }

    $sp = $client->sync_problem('polygon://main/p/u/aplusb', 2, 'russian', 'html');
    assert_eq($sp['summary']['revision'], 2, 'mock sync revision');

    $got400 = 0;
    try {
        $client->get_testing_artifact(777, 'badkind', 0, false);
    } catch (bridge_exception $e) {
        $got400 = $e->get_http_status();
    }
    assert_eq($got400, 400, 'mock HTTP 400 mapped to bridge_exception');
}

printf("standalone_test: passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
