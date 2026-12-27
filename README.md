# mod_contester (v2)

Moodle activity module for the SGU Contester programming contest system, targeting Moodle 4.5–5.3 LTS and PHP 8.3/8.4.

## Architecture

- Moodle stores course/contest structure, problem metadata & rendered statements, submissions metadata, testing records, per-test results, and grades.
- `bridge-moodle` (HTTP API) owns submission creation (`POST /api/v1/submits`), rejudges (`POST /api/v1/rejudge`), runtime capabilities (`GET /api/v1/capabilities`), artifact retrieval/streaming (source, compile logs, test inputs/outputs/answers, ZIP archives), problem uploads (`POST /api/v1/problems/upload`), and problem synchronization (`POST /api/v1/problems/sync`).
- `submit.php` / `submit_form.php` do **not** pre-insert rows into `mdl_contester_submits`; `bridge_client::create_submit()` calls `bridge-moodle`, which inserts both `mdl_contester_submits` and `mdl_contester_testings`.
- When judging completes, `bridge-moodle` calls `grade_ping.php` with a Bearer token so Moodle refreshes the gradebook asynchronously.
- Students and teachers access all artifacts through `artifact.php` (authenticated proxy with `can_view_submit` / `can_view_teacher_artifacts` and testing-to-submit ownership checks).

## Schema Notes

- `mdl_contester_submits.problem` stores `mdl_contester_problems.dbid`.
- `mdl_contester_problemmap.problemid`, `mdl_contester_samples.problem_id`, and `mdl_contester_tagmap.problemid` store `mdl_contester_problems.id`.
- URL parameter `pid` conventions (preserved for backward compatibility):
  - `problem.php`, `submit_form.php`, `problem_solutions.php`: `pid` = `mdl_contester_problemmap.id`
  - `problem_details.php`, `save_problem.php`, `problem_preview.php`, `problem_tags_details.php`, `save_problem_tags.php`, `sync_problem.php`: `pid` = `mdl_contester_problems.id`

## Configuration

Configure under **Site administration → Plugins → Activity modules → Contester**:

- `bridge_url`: Base URL for `bridge-moodle` (for example `unix:///run/bridge-moodle/school.sock` or `http://127.0.0.1:8080`).
- `bridge_token`: Bearer token for calling `bridge-moodle` APIs (if required).
- `bridge_timeout`: Request timeout in seconds (default `15`).
- `grade_ping_token`: Bearer token expected by `grade_ping.php` (`Authorization: Bearer <token>`). If unset, `grade_ping.php` fails closed with HTTP 503.
- `frontend_id`: Expected `frontend_id` identifier matching `[moodle].frontend_id` in `bridge-moodle.toml`.
- `legacy_sanitize_code`: Optional legacy compatibility toggle that comments out `Console.Read` (in file I/O mode) and `system("pause");`.

## Capabilities

- `mod/contester:addinstance`: Create a new contester activity in a course.
- `mod/contester:view`: View activity and problem statements.
- `mod/contester:submit`: Submit solutions.
- `mod/contester:viewallsolutions`: View other students' submissions and teacher test artifacts.
- `mod/contester:manageproblems`: Manage contest problem mapping, contest settings, and previews.
- `mod/contester:rejudge`: Trigger single-submit, per-problem, or whole-contest rejudges and recalculate grades.
- `mod/contester:editproblems`: Edit problem statements, manage global tags, upload/sync problems, and view `bridge_status.php`.

## Documentation

- [Polygon problem import & upload guide (English)](docs/polygon-guide.md)
- [Инструкция по добавлению задач из Polygon (Русский)](docs/polygon-guide.ru.md)

## Upgrade Notes

- Upgrade from v1 runs DB migrations in `db/upgrade.php` adding `show_checker_msg` / `grademode` on `contester`, `backend_ref` / `backend_revision` / `timelimit_ms` / `memorylimit_bytes` / `statement_format` on `contester_problems`, and `source_size` / `source_digest` on `contester_submits` without removing legacy `solution` data until backfill is complete.
- Legacy `print_error()`, `print_textarea()`, `isadmin()`, raw `$_POST`/`$_GET`, and unauthenticated artifact access have been removed.
- Ensure `grade_ping_token` matches `[moodle].grade_ping_token` (or `grade_ping_token_file`) in `bridge-moodle.toml`.
