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
 * English language strings for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester Team
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Plugin metadata & module strings.
$string['modulename'] = 'Contester';
$string['modulenameplural'] = 'Contesters';
$string['modulename_help'] = 'The Contester module enables programming contests with automated compilation, testing, and grading via bridge-moodle.';
$string['pluginname'] = 'Contester';
$string['pluginadministration'] = 'Contester administration';
$string['contester'] = 'Contester';
$string['contesterfieldset'] = 'Contest settings';
$string['contestername'] = 'Contest name';
$string['contestername_help'] = 'Display name of the programming contest activity.';
$string['nocontesters'] = 'No contesters found in this course.';

// Capabilities.
$string['contester:addinstance'] = 'Add a new contester activity';
$string['contester:myaddinstance'] = 'Add a new contester activity to Dashboard';
$string['contester:view'] = 'View contester activities and problems';
$string['contester:submit'] = 'Submit solutions';
$string['contester:viewallsolutions'] = 'View all student solutions and judging artifacts';
$string['contester:manageproblems'] = 'Manage problems mapped to a contest';
$string['contester:rejudge'] = 'Rejudge submissions and recalculate grades';
$string['contester:editproblems'] = 'Edit global problems, tags, and view bridge status';

// Navigation & common labels.
$string['nav_problems'] = 'Problems';
$string['nav_rejudge'] = 'Rejudge';
$string['bridge_status'] = 'Bridge status';
$string['action'] = 'Action';
$string['all'] = 'All';
$string['alltags'] = 'All tags';
$string['attempt'] = 'Attempt';
$string['available'] = 'Available';
$string['availableproblems'] = 'Available problems';
$string['artifactsource'] = 'Artifact source';
$string['backend_ref'] = 'Backend problem URL';
$string['backend_revision'] = 'Revision';
$string['checkermsg'] = 'Checker message';
$string['chooselanguage'] = 'Choose a language';
$string['chooseproblem'] = 'Choose a problem';
$string['code'] = 'Code';
$string['compiled'] = 'Compilation';
$string['compilestderr'] = 'Compiler stderr';
$string['compilestdout'] = 'Compiler stdout';
$string['consoleio'] = 'Console I/O (stdin/stdout)';
$string['consoleioshort'] = 'stdin/stdout';
$string['contestsettings'] = 'Contest settings';
$string['createnewtag'] = 'Create new tags';
$string['createnewtag_help'] = 'Comma-separated tag names';
$string['datefrom'] = 'From';
$string['dbid'] = 'dbid';
$string['defintoupload'] = 'Problem package (.zip)';
$string['deletedcontest'] = '[deleted contest]';
$string['deletedproblem'] = '[deleted problem]';
$string['deltags'] = 'Remove tags';
$string['description'] = 'Statement';
$string['details'] = 'Details';
$string['digest'] = 'SHA-256 digest';
$string['download'] = 'Download';
$string['downloadarchive'] = 'Download ZIP archive';
$string['downloadarchivefs2'] = 'Open archive in /fs2';
$string['downloadcompiled'] = 'Download compiled binary';
$string['downloadsource'] = 'Download source';
$string['exitcode'] = 'Exit code';
$string['expectedanswer'] = 'Expected answer';
$string['fetchedat'] = 'Fetched at';
$string['fileio'] = 'File I/O (input.txt / output.txt)';
$string['fileioshort'] = 'input.txt / output.txt';
$string['find'] = 'Filter';
$string['grademode'] = 'Grading mode';
$string['grademode_attempt_decay'] = 'Attempt decay (legacy)';
$string['grademode_best_ratio'] = 'Best passed-test ratio';
$string['grademode_solved_count'] = 'Solved problems count';
$string['gradesrecalculated'] = 'Grades recalculated successfully.';
$string['group'] = 'Group';
$string['id'] = 'ID';
$string['input'] = 'Input';
$string['inputformat'] = 'Input format';
$string['iomethod'] = 'Allowed I/O modes:';
$string['iomethodshort'] = 'I/O mode';
$string['journal'] = 'Journal';
$string['lang'] = 'Language';
$string['legacyproblem'] = 'legacy';
$string['limit'] = 'Limit (0 = default)';
$string['linkandsync'] = 'Link and sync existing problem from bridge';
$string['manageproblems'] = 'Manage contest problems';
$string['memory'] = 'Memory';
$string['memorylimit'] = 'Memory limit';
$string['memorylimit_bytes'] = 'Memory limit (bytes)';
$string['mode_both'] = 'File or console (chosen on submit)';
$string['mode_console'] = 'Console (stdin/stdout)';
$string['mode_file'] = 'File (input.txt to output.txt)';
$string['mysolutions'] = 'My solutions';
$string['name'] = 'Name';
$string['nocorrectsolutions'] = 'No accepted solutions yet. Yours could be the first!';
$string['nolanguagesavailable'] = 'No active languages are currently available on online invokers.';
$string['nomodules'] = 'No modules reported by bridge.';
$string['nonutf8warning'] = 'This source file contains non-UTF-8 bytes; invalid sequences are displayed with replacement characters.';
$string['noproblems'] = 'No problems to display.';
$string['nosolutions'] = 'No submissions found.';
$string['notags'] = 'No tags.';
$string['notsubmitted'] = 'Not submitted';
$string['number'] = '#';
$string['numchecked'] = 'checked';
$string['numinqueue'] = 'Submissions in queue';
$string['oftask'] = 'for problem';
$string['onlineinvokers'] = 'Online invokers';
$string['open'] = 'Open';
$string['outof'] = 'of';
$string['output'] = 'Output';
$string['outputformat'] = 'Output format';
$string['passed'] = 'Tests passed';
$string['points'] = 'Points';
$string['prlanguage'] = 'Programming language';
$string['problem'] = 'Problem';
$string['problem_slug'] = 'Problem slug';
$string['problemdetails'] = 'Edit';
$string['problemlist'] = 'Problem list';
$string['problemname'] = 'Problem name';
$string['problems'] = 'Problems';
$string['problemspreview'] = 'Problem bank';
$string['problemspreviewall'] = 'All statements';
$string['problemstatement'] = 'Statement';
$string['problemstodelete'] = 'Problems currently in this contest (check to remove)';
$string['processed'] = 'Finished';
$string['recalcgrades'] = 'Recalculate grades';
$string['refresh'] = 'Refresh';
$string['rejudge'] = 'Rejudge';
$string['rejudgecontest'] = 'Rejudge entire contest';
$string['rejudgeproblem'] = 'Rejudge problem';
$string['rejudgescope'] = 'Rejudge scope';
$string['rejudgesinglesubmit'] = 'Rejudge single submission';
$string['rejudgesummary'] = 'Rejudge result: requested {$a->requested}, submitted {$a->submitted}, skipped {$a->skipped}, failed {$a->failed}.';
$string['remove'] = 'Remove';
$string['result'] = 'Result';
$string['samples'] = 'Samples';
$string['save'] = 'Save changes';
$string['script'] = 'Script';
$string['show'] = 'Show';
$string['show_checker_msg'] = 'Show checker message to students';
$string['size'] = 'Size';
$string['slots'] = 'Free / total slots';
$string['solution'] = 'Solution source code';
$string['solutionfile'] = 'Or upload source file';
$string['solutionlist'] = 'Solutions';
$string['sortby'] = 'Sort by';
$string['started'] = 'Started';
$string['status'] = 'Status';
$string['student'] = 'Student';
$string['submit'] = 'Submit';
$string['submitted'] = 'Submitted';
$string['successsubmit'] = 'Solution submitted successfully.';
$string['syncfrombridge'] = 'Sync from bridge';
$string['syncsuccess'] = 'Problem synchronized from bridge successfully.';
$string['tags'] = 'Tags';
$string['tagsdetails'] = 'Edit tags';
$string['teacherartifacts'] = 'Teacher artifacts';
$string['testingid'] = 'Testing ID';
$string['testingrun'] = 'Testing run';
$string['testno'] = 'Test #{$a}';
$string['testresults'] = 'Test results';
$string['thiscontester'] = 'This contest';
$string['time'] = 'Time';
$string['timelimit'] = 'Time limit';
$string['timelimit_ms'] = 'Time limit (ms)';
$string['to'] = 'to';
$string['total'] = 'Total';
$string['totalpoints'] = 'Total points';
$string['totalsolved'] = 'Solved';
$string['truncated'] = 'truncated';
$string['updatesuccess'] = 'Changes saved successfully.';
$string['upload_format'] = 'Package format';
$string['upload_format_direct_bundle'] = 'Direct bundle (.zip + spec JSON)';
$string['upload_format_polygon_zip'] = 'Polygon package (.zip)';
$string['upload_spec_invalid_json'] = 'Spec must be valid JSON.';
$string['upload_spec_json'] = 'Direct problem spec (JSON)';
$string['upload_spec_required'] = 'Spec JSON is required for direct_bundle format.';
$string['uploadanothertask'] = 'Upload another problem';
$string['uploadsuccess'] = 'Problem uploaded and synced successfully.';
$string['uploadsuccessnosync'] = 'Problem uploaded, but bridge did not return a problem URL to sync.';
$string['uploadtask'] = 'Upload problem';
$string['viewable'] = 'All solutions are viewable by everyone';
$string['viewown'] = 'Students can view their own solutions';
$string['viewsource'] = 'View source';
$string['addtags'] = 'Add tags';

// Bridge diagnostics.
$string['bridgecapabilities'] = 'Invoker capabilities';
$string['bridgeping'] = 'Bridge health';
$string['bridgeschemacaps'] = 'Database schema capabilities';
$string['bridgestorage'] = 'Object storage';
$string['bridgeunreachablefallback'] = 'Bridge is currently unreachable ({$a}). Showing all active database languages.';

// Errors & warnings.
$string['accessdenied'] = 'Access denied.';
$string['fileerror'] = 'Failed to read the uploaded file.';
$string['incorrect_cm_id'] = 'Invalid course module ID.';
$string['incorrect_contester_id'] = 'Invalid contester ID.';
$string['invalidartifact'] = 'Invalid artifact requested.';
$string['invaliddate'] = 'Invalid date filter supplied; using default date range.';
$string['invalidformat'] = 'Invalid package format.';
$string['invalidsubmitid'] = 'Invalid submission ID.';
$string['misconfigured_course'] = 'Course associated with this contester was not found.';
$string['missingproblemurl'] = 'Please provide a problem URL.';
$string['missingslug'] = 'Please provide a problem slug.';
$string['missingspec'] = 'Direct bundle uploads require a spec JSON payload.';
$string['noproblem'] = 'Problem not found in this contest.';
$string['notesting'] = 'No testing run exists for this submission yet.';
$string['shudchuzcode'] = 'Please paste source code or upload a file.';
$string['shudchuzlang'] = 'Please select a programming language.';
$string['shudchuzprob'] = 'Please select a problem.';

// Events & tasks.
$string['event_solution_viewed'] = 'Submission source viewed';
$string['event_submission_created'] = 'Solution submitted';
$string['task_sync_grades'] = 'Sync contester grades to gradebook';

// Settings.
$string['settings_bridge_heading'] = 'bridge-moodle connection';
$string['settings_bridge_url'] = 'Bridge URL';
$string['settings_bridge_url_desc'] = 'Base URL or Unix socket URI for bridge-moodle (e.g. unix:///run/bridge-moodle/school.sock or http://127.0.0.1:8080).';
$string['settings_bridge_token'] = 'Bridge Bearer token';
$string['settings_bridge_token_desc'] = 'Optional Bearer token sent in Authorization header when calling bridge-moodle.';
$string['settings_bridge_timeout'] = 'Bridge timeout (seconds)';
$string['settings_bridge_timeout_desc'] = 'HTTP request timeout for bridge-moodle API calls.';
$string['settings_grade_ping_token'] = 'Grade ping Bearer token';
$string['settings_grade_ping_token_desc'] = 'Shared Bearer token verified by grade_ping.php. Must match [moodle].grade_ping_token in bridge-moodle.toml.';
$string['settings_frontend_id'] = 'Frontend ID';
$string['settings_frontend_id_desc'] = 'Optional frontend identifier verified against grade_ping.php payloads.';
$string['settings_legacy_sanitize_code'] = 'Legacy source sanitization';
$string['settings_legacy_sanitize_code_desc'] = 'When enabled, comments out Console.Read in file I/O mode and system("pause"); before submitting.';

// Verdict status strings.
$string['status.0'] = 'Queued';
$string['status.1'] = 'Testing';
$string['status.2'] = 'Compilation error';
$string['status.10'] = 'Accepted';
$string['status.11'] = 'Time limit exceeded';
$string['status.12'] = 'Runtime error';
$string['status.13'] = 'Wrong answer';
$string['status.14'] = 'Presentation error';
$string['status.15'] = 'Memory limit exceeded';
$string['status.16'] = 'Testing error';
$string['status.17'] = 'Partial';
$string['status.21'] = 'Rejected';

// Months (legacy compatibility).
$string['january'] = 'January';
$string['february'] = 'February';
$string['march'] = 'March';
$string['april'] = 'April';
$string['may'] = 'May';
$string['june'] = 'June';
$string['july'] = 'July';
$string['august'] = 'August';
$string['september'] = 'September';
$string['october'] = 'October';
$string['november'] = 'November';
$string['december'] = 'December';

// Privacy API metadata.
$string['privacy:metadata:contester_submits'] = 'Stores metadata for solutions submitted by users.';
$string['privacy:metadata:contester_submits:contester'] = 'The contester activity instance ID.';
$string['privacy:metadata:contester_submits:student'] = 'The ID of the user who submitted the solution.';
$string['privacy:metadata:contester_submits:problem'] = 'The external problem dbid.';
$string['privacy:metadata:contester_submits:lang'] = 'The programming language ID.';
$string['privacy:metadata:contester_submits:iomethod'] = 'The selected I/O mode (0 file, 1 console).';
$string['privacy:metadata:contester_submits:submitted_uts'] = 'Timestamp when the solution was submitted.';
$string['privacy:metadata:contester_submits:processed'] = 'Processing state code.';
$string['privacy:metadata:contester_submits:source_size'] = 'Size of the submitted source code in bytes.';
$string['privacy:metadata:contester_submits:source_digest'] = 'Content digest of the submitted source code.';
$string['privacy:metadata:contester_testings'] = 'Stores testing runs associated with user submissions.';
$string['privacy:metadata:contester_testings:submitid'] = 'The related submission ID.';
$string['privacy:metadata:contester_testings:start_uts'] = 'Timestamp when the testing run started.';
$string['privacy:metadata:contester_testings:finish_uts'] = 'Timestamp when the testing run finished.';
$string['privacy:metadata:contester_testings:compiled'] = 'Whether compilation succeeded.';
$string['privacy:metadata:contester_testings:taken'] = 'Number of tests executed.';
$string['privacy:metadata:contester_testings:passed'] = 'Number of tests passed.';
$string['privacy:metadata:contester_results'] = 'Stores per-test results for user submissions.';
$string['privacy:metadata:contester_results:testingid'] = 'The related testing run ID.';
$string['privacy:metadata:contester_results:test'] = 'The test number.';
$string['privacy:metadata:contester_results:result'] = 'The numeric verdict code for the test.';
$string['privacy:metadata:contester_results:timex'] = 'Execution time in milliseconds.';
$string['privacy:metadata:contester_results:memory'] = 'Memory usage in bytes.';
$string['privacy:metadata:contester_results:testerexitcode'] = 'Exit code returned by the checker.';
$string['privacy:metadata:bridge_moodle'] = 'Submission source code and user ID are sent to bridge-moodle for compilation, testing, and artifact storage.';
$string['privacy:metadata:bridge_moodle:user_id'] = 'The Moodle user ID associated with the submission.';
$string['privacy:metadata:bridge_moodle:source'] = 'The submitted solution source code.';
