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
$string['addoruploadtask'] = 'Add / upload problem';
$string['addtocontest'] = 'Add to this contest after syncing';
$string['backend_ref'] = 'Backend problem URL';
$string['backend_ref_help'] = 'Supported formats: Polygon descriptor URL https://polygon.codeforces.com/<token>/<owner>/<name> (legacy/hybrid mode), pasted Polygon browser URL containing ?problemId=<id>, polygon://main/id/<id>, polygon://main/p/<owner>/<name>, or polygon://main/<contest_id>/<letter> (when api_key/api_secret are configured in director, including hybrid mode), or direct://<frontend>/<slug>. Optional @<revision> suffix pins a revision.';
$string['backend_revision'] = 'Revision';
$string['backend_revision_help'] = 'Problem package revision to fetch. Use 0 to fetch the latest READY revision from Polygon or bridge.';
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
$string['dbid_help'] = 'Numeric external problem identifier stored in submissions. Leave 0 when importing a new problem to auto-assign the next free dbid, or enter an existing dbid to update that problem.';
$string['dbid_hint'] = '0 = assign new dbid';
$string['defintoupload'] = 'Problem package (.zip)';
$string['defintoupload_help'] = 'Upload a Polygon Standard or Full problem package ZIP (must contain problem.xml), or a direct_bundle archive with a JSON spec.';
$string['deletedcontest'] = '[deleted contest]';
$string['deletedproblem'] = '[deleted problem]';
$string['deltags'] = 'Remove tags';
$string['description'] = 'Statement';
$string['details'] = 'Details';
$string['digest'] = 'SHA-256 digest';
$string['download'] = 'Download';
$string['downloadarchive'] = 'Download ZIP archive';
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
$string['importandsync'] = 'Import / sync problem';
$string['linkandsync'] = 'Import or sync problem from Polygon / bridge';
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
$string['problem_slug_help'] = 'Lowercase identifier matching ^[a-z0-9][a-z0-9_-]{0,63}$ (for example a-plus-b).';
$string['problem_url_hint'] = 'Descriptor URL https://polygon.codeforces.com/<token>/<owner>/<name>, Polygon URL with ?problemId=<id>, polygon://main/id/<id>, polygon://main/p/<owner>/<name>, polygon://main/<contest_id>/<letter>, or direct://<frontend>/<slug>. API-based formats require api_key/api_secret in director (API or hybrid mode).';
$string['revision_hint'] = '0 = latest revision';
$string['revision_hint_current'] = '0 = latest; current: #{$a}';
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
$string['sort_name'] = 'Student name (A–Z)';
$string['sort_solved'] = 'Solved problems';
$string['sort_points'] = 'Total points';
$string['sortable_column'] = 'Sortable';
$string['sorted_status'] = 'Sorted by {$a->column}, {$a->direction}, {$a->count} rows';
$string['order'] = 'Order';
$string['reorder_handle_label'] = 'Reorder problem {$a}';
$string['reorder_move_up'] = 'Move problem {$a} up';
$string['reorder_move_down'] = 'Move problem {$a} down';
$string['reorder_hint'] = 'Drag handle (⋮⋮) or use ↑ / ↓ buttons (or Space + arrow keys on the handle) to reorder.';
$string['reorder_saving'] = 'Saving order…';
$string['reorder_saved'] = 'Order saved.';
$string['reorder_failed'] = 'Could not save order automatically ({$a}). Click Save changes to retry.';
$string['reorder_moved_status'] = 'Moved "{$a->name}" to position {$a->pos} of {$a->total}.';
$string['reorder_grabbed_status'] = 'Grabbed "{$a->name}" at position {$a->pos} of {$a->total}. Use Up/Down arrow keys to move, Space or Enter to drop, Escape to cancel.';
$string['reorder_dropped_status'] = 'Dropped "{$a->name}" at position {$a->pos} of {$a->total}.';
$string['reorder_cancelled_status'] = 'Cancelled reordering "{$a->name}".';
$string['orderupdated'] = 'Problem order updated.';
$string['problemnavigation'] = 'Contest problem navigation';
$string['prevproblem'] = 'Previous';
$string['nextproblem'] = 'Next';
$string['usedincontests'] = 'Contests using this problem';
$string['usedincontests_summary'] = 'Used in contests: {$a}';
$string['usedincontests_summary_hidden'] = 'Used in contests: {$a->visible} (+{$a->hidden} hidden)';
$string['usedin_none'] = 'This problem is not currently mapped to any active contest.';
$string['usedin_more_hidden'] = 'and in {$a} other contest(s).';
$string['submissionscount'] = 'Submissions';
$string['contests'] = 'Contests';
$string['hiddenlabel'] = 'hidden';
$string['openproblem'] = 'Open problem';
$string['myproblemsolutions'] = 'My solutions to this problem';
$string['myproblemsolutions_summary'] = 'My solutions to this problem: {$a->accepted} accepted, {$a->total} total';
$string['acceptedonly'] = 'Accepted only';
$string['allsubmissions'] = 'All submissions';
$string['fullproblemhistory'] = 'Full history for this problem →';
$string['showingfirstn'] = 'Showing the {$a} most recent submissions.';
$string['userhistory'] = 'Submission history';
$string['myhistory'] = 'My submission history';
$string['allhistory'] = 'All (history)';
$string['historylink'] = 'History';
$string['historylink_title'] = 'Submission history for {$a}';
$string['searchusers'] = 'Find user';
$string['searchusers_placeholder'] = 'Name, username, or email';
$string['nousersfound'] = 'No matching users found.';
$string['searchresults'] = 'Results';
$string['viewprofile'] = 'Moodle profile';
$string['archivedlabel'] = 'archived';
$string['verdict_pending'] = 'Queued / testing';
$string['resetfilters'] = 'Reset';
$string['totalsubmissions'] = 'Total submissions';
$string['acceptedsubmissions'] = 'Accepted (AC)';
$string['uniquesolved'] = 'Unique solved problems';
$string['toplanguages'] = 'Top languages';
$string['langstats'] = 'Language statistics';
$string['stats_period_all'] = 'All time';
$string['stats_period_year'] = 'Last 12 months';
$string['stats_period_by_year'] = 'By year';
$string['stats_sitewide'] = 'Entire site';
$string['stats_reset_sitewide'] = 'Reset to site-wide';
$string['stats_this_contest_only'] = 'This contest only';
$string['stats_share_pct'] = 'Share %';
$string['stats_ac_pct'] = 'AC %';
$string['stats_unique_users'] = 'Unique users';
$string['stats_languages_count'] = 'Languages';
$string['stats_yearly_chart_title'] = 'Submissions by language and calendar year';
$string['stats_year'] = 'Year';
$string['stats_yearly_matrix'] = 'Year-by-year summary';
$string['stats_yearly_details'] = 'Detailed breakdown by year';
$string['stats_year_summary'] = '{$a->total} submissions, {$a->accepted} AC ({$a->ac_pct}%), {$a->users} unique users';
$string['started'] = 'Started';
$string['status'] = 'Status';
$string['student'] = 'Student';
$string['submit'] = 'Submit';
$string['submitted'] = 'Submitted';
$string['successsubmit'] = 'Solution submitted successfully.';
$string['syncfrombridge'] = 'Sync from bridge';
$string['synclatest'] = 'Update to latest revision';
$string['syncsuccess'] = 'Problem synchronized from bridge successfully.';
$string['syncsuccessadded'] = 'Problem synchronized from bridge and added to this contest.';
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
$string['upload_format_help'] = 'Choose Polygon package (.zip) for archives exported from Polygon, or Direct bundle for custom packages accompanied by a JSON spec.';
$string['upload_format_direct_bundle'] = 'Direct bundle (.zip + spec JSON)';
$string['upload_format_polygon_zip'] = 'Polygon package (.zip)';
$string['upload_spec_invalid_json'] = 'Spec must be valid JSON.';
$string['upload_spec_json'] = 'Direct problem spec (JSON)';
$string['upload_spec_required'] = 'Spec JSON is required for direct_bundle format.';
$string['upload_succeeded_sync_failed'] = 'The archive was uploaded to director as {$a}, but statement sync failed. You can retry syncing that URL above without re-uploading the ZIP.';
$string['uploadanothertask'] = 'Upload another problem';
$string['uploadsuccess'] = 'Problem uploaded and synced successfully.';
$string['uploadsuccessadded'] = 'Problem uploaded, synced, and added to this contest.';
$string['uploadsuccessnosync'] = 'Problem uploaded, but bridge did not return a problem URL to sync.';
$string['uploadtask'] = 'Upload problem package (.zip)';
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
$string['err_dbid_positive'] = 'dbid must be a positive integer.';
$string['err_dbid_duplicate'] = 'dbid {$a} is already assigned to another problem.';
$string['err_dbid_non_negative'] = 'dbid must be 0 or a positive integer.';
$string['err_non_negative'] = 'Value cannot be negative.';
$string['err_ref_empty'] = 'Please enter a problem URL.';
$string['err_ref_too_long'] = 'Problem URL exceeds the 255-character limit.';
$string['err_ref_whitespace'] = 'Problem URL must not contain spaces or whitespace.';
$string['err_ref_invalid_revision_suffix'] = 'Invalid @revision suffix. Use a positive integer (for example @3), or omit it for the latest revision.';
$string['err_ref_polygon_editor_url'] = 'That looks like a Polygon browser link without a valid numeric problemId (?contestId=, ?ccid=, /edit-*, /problems, or /contests). Copy a link with ?problemId=<id>, or use polygon://main/id/<id>, polygon://main/p/<owner>/<name>, or a full descriptor URL.';
$string['err_ref_polygon_contest_page_url'] = 'That is a Polygon contest page URL (/c/<id>), not a single problem. Use polygon://main/<contest_id>/<letter> or the problem descriptor URL.';
$string['err_ref_trailing_problem_xml'] = 'Remove the trailing /problem.xml from the problem URL.';
$string['err_ref_polygon_short_path'] = 'Polygon URL is missing path segments. Use https://polygon.codeforces.com/<token>/<owner>/<name>, a URL with ?problemId=<id>, polygon://main/id/<id>, or polygon://main/p/<owner>/<name>.';
$string['err_ref_invalid_polygon_uri'] = 'Invalid polygon:// URI. Use polygon://<instance>/p/<owner>/<name> or polygon://<instance>/<contest_id>/<letter>.';
$string['err_ref_invalid_direct_uri'] = 'Invalid direct:// URI. Use direct://<frontend>/<slug> with lowercase letters, digits, underscores, and hyphens.';
$string['err_ref_unsupported_scheme'] = 'Unsupported URL scheme. Start the URL with https://, http://, polygon://, or direct://.';
$string['err_ref_invalid_url'] = 'Invalid problem URL format.';
$string['err_ref_invalid_slug'] = 'Invalid slug. Start with a lowercase letter or digit and use only a-z, 0-9, _ or - (max 64 characters).';
$string['err_sync_timeout'] = 'The request to bridge/Polygon timed out. Wait a moment and retry, or upload the exported Polygon ZIP package instead.';
$string['err_sync_unreachable'] = 'Could not connect to bridge-moodle. Check that the bridge service is running and contact an administrator if the problem persists.';
$string['err_sync_upload_too_large'] = 'The uploaded archive exceeds the maximum allowed size. Export a smaller package (or contact an administrator).';
$string['err_sync_rate_limited'] = 'Polygon rate-limited the request (HTTP 429). Wait 30–60 seconds and retry.';
$string['err_sync_unknown_instance'] = 'The Polygon instance name in the URL is not configured in director. Verify the instance name (usually "main") or contact an administrator.';
$string['err_sync_package_not_ready'] = 'The problem has no READY package in Polygon yet. Open the problem in Polygon, build a Standard or Full package, wait until it shows READY, and retry.';
$string['err_sync_invalid_zip'] = 'The uploaded file is not a valid problem ZIP archive or is missing problem.xml. Export the Standard or Full package ZIP from Polygon.';
$string['err_sync_invalid_slug'] = 'The problem slug was rejected. Use lowercase letters, digits, underscores, or hyphens starting with a letter or digit (max 64 characters).';
$string['err_sync_api_required'] = 'Importing by problemId or /p/<owner>/<name> requires Polygon API credentials (api_key and api_secret) configured in director.toml (hybrid or API mode). Alternatively, use a full descriptor URL or upload the exported Polygon ZIP package.';
$string['err_sync_polygon_access_or_cloudflare'] = 'Polygon denied access, returned an unexpected HTML/Cloudflare page instead of XML/ZIP, or rejected API credentials. Verify descriptor/sharing permissions in Polygon or upload the exported ZIP package instead.';
$string['err_sync_not_found_or_unshared'] = 'The problem was not found or is not shared with the configured Polygon account/descriptor URL. Check the URL and access permissions in Polygon.';
$string['err_sync_invalid_url'] = 'The backend rejected the problem URL format. Check the URL against the supported formats in the guide below.';
$string['err_sync_generic'] = 'Problem synchronization failed. Review the technical detail below and retry.';
$string['warn_sync_statement_missing'] = 'No statement text was returned by the backend (the problem metadata and samples may still have been updated).';
$string['warn_sync_statement_pdf_fallback'] = 'The statement was supplied as a PDF and attached as {$a} instead of inline HTML. For inline rendering with MathJax, enable HTML statements in Polygon and rebuild the package.';
$string['warn_sync_statement_binary_fallback'] = 'The statement contained binary data and was attached as {$a}.';
$string['warn_sync_bridge_warning'] = 'Bridge warning: {$a}';
$string['polygon_guide_summary'] = 'Guide: how to add a problem from Polygon';
$string['polygon_guide_html'] = '<h5 class="h6">1. Direct import / sync from Polygon (recommended)</h5>'
    . '<p>Use the first form on this page. Choose a URL format matching the director configuration:</p>'
    . '<ul>'
    . '<li><strong>Descriptor URL</strong> (legacy or hybrid mode): <code>https://polygon.codeforces.com/&lt;token&gt;/&lt;owner&gt;/&lt;name&gt;</code></li>'
    . '<li><strong>Pasted Polygon browser URL with <code>problemId</code></strong> (requires <code>api_key</code>/<code>api_secret</code> in <code>director.toml</code>, API or hybrid mode): e.g. <code>https://polygon.codeforces.com/p?problemId=12345</code> or <code>/edit-start?problemId=12345&amp;ccid=...</code></li>'
    . '<li><strong>API problem ID URI</strong> (API or hybrid mode): <code>polygon://main/id/&lt;problem_id&gt;</code> (for example <code>polygon://main/id/12345</code>)</li>'
    . '<li><strong>API problem URI</strong> (API or hybrid mode): <code>polygon://main/p/&lt;owner&gt;/&lt;name&gt;</code></li>'
    . '<li><strong>API contest problem URI</strong> (API or hybrid mode): <code>polygon://main/&lt;contest_id&gt;/&lt;letter&gt;</code> (for example <code>polygon://main/5001/A</code>)</li>'
    . '</ul>'
    . '<p>In <strong>hybrid mode</strong> (<code>use_api = false</code> with <code>api_key</code>/<code>api_secret</code> configured in <code>director.toml</code>), legacy contests and descriptor URLs keep working unchanged while <code>?problemId=</code>, <code>polygon://main/id/&lt;id&gt;</code>, and <code>/p/&lt;owner&gt;/&lt;name&gt;</code> work via the Polygon API.</p>'
    . '<p><strong>Do not paste</strong> Polygon browser links <em>without</em> a valid numeric <code>problemId</code> (such as <code>/problems</code>, <code>/contests</code>, <code>/edit-start</code> without <code>problemId</code>, <code>?contestId=</code>, <code>?ccid=</code>), contest page links <code>/c/&lt;id&gt;</code>, or a trailing <code>/problem.xml</code>.</p>'
    . '<h5 class="h6 mt-3">2. Polygon checklist before syncing</h5>'
    . '<ul>'
    . '<li>Build a <strong>Standard</strong> or <strong>Full</strong> package in Polygon and wait for status <strong>READY</strong>.</li>'
    . '<li>Enable <strong>HTML</strong> statements for Russian/English (PDF-only statements are attached as a downloadable link).</li>'
    . '<li>Ensure the descriptor URL is valid or the problem is shared with the portal Polygon account.</li>'
    . '</ul>'
    . '<h5 class="h6 mt-3">3. Updating to a newer revision</h5>'
    . '<p>Leave <strong>Revision</strong> set to <code>0</code> to always fetch the latest READY revision. You can also click <strong>Update to latest revision</strong> on the problem preview page. To pin a specific revision, enter a positive integer (or append <code>@&lt;rev&gt;</code> to the URL).</p>'
    . '<h5 class="h6 mt-3">4. Uploading a ZIP package (fallback)</h5>'
    . '<p>If Polygon is blocked or unavailable, download the problem package ZIP (Standard or Full, containing <code>problem.xml</code>) from Polygon and upload it in the second form with format <code>polygon_zip</code> and a lowercase slug (<code>a-z</code>, <code>0-9</code>, <code>_</code>, <code>-</code>).</p>'
    . '<h5 class="h6 mt-3">5. Adding the problem to a contest</h5>'
    . '<p>Keep <strong>Add to this contest after syncing</strong> checked, or attach any existing bank problem later on the <strong>Problems</strong> tab.</p>'
    . '<h5 class="h6 mt-3">6. Common errors</h5>'
    . '<table class="table table-sm table-bordered mb-0"><thead><tr><th>Symptom</th><th>Fix</th></tr></thead><tbody>'
    . '<tr><td>Editor URL rejected</td><td>Use a link with <code>?problemId=&lt;id&gt;</code>, <code>polygon://main/id/&lt;id&gt;</code>, the descriptor URL, or <code>polygon://main/p/&lt;owner&gt;/&lt;name&gt;</code>.</td></tr>'
    . '<tr><td>HTTP 409 / requires Polygon API credentials</td><td>Configure <code>api_key</code>/<code>api_secret</code> in <code>director.toml</code> (hybrid or API mode), use a full descriptor URL, or upload the ZIP archive.</td></tr>'
    . '<tr><td>No READY package</td><td>Build the package in Polygon and wait until it completes.</td></tr>'
    . '<tr><td>HTTP 403 / Cloudflare / XML error</td><td>Check Polygon permissions or upload the ZIP archive manually.</td></tr>'
    . '<tr><td>Not found / not shared</td><td>Verify owner/name spelling and sharing permissions.</td></tr>'
    . '<tr><td>HTTP 429</td><td>Wait 30–60 seconds and retry.</td></tr>'
    . '</tbody></table>';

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
