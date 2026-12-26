<?php
// Standalone CLI unit test suite for mod_contester v2 pure helpers and bridge_client.
// Usage: php tests/standalone_test.php [optional mock bridge base URL]

declare(strict_types=1);

define('MOODLE_INTERNAL', true);
define('FORMAT_MOODLE', 0);
define('FORMAT_HTML', 1);
define('FORMAT_PLAIN', 2);
define('FORMAT_MARKDOWN', 4);

$root = dirname(__DIR__);
require_once $root . '/classes/local/bridge_exception.php';
require_once $root . '/classes/local/bridge_client.php';
require_once $root . '/classes/local/verdict.php';
require_once $root . '/classes/local/scoring.php';
require_once $root . '/classes/local/statement_assets.php';
require_once $root . '/classes/local/problem_sync.php';

use mod_contester\local\bridge_client;
use mod_contester\local\bridge_exception;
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
