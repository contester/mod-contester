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

namespace mod_contester\local;

/**
 * Pure pre-flight validation and human-readable error classification for problem URLs, slugs, and bridge errors.
 *
 * Validation and classification methods are pure and safe to invoke without Moodle bootstrap.
 * Formatting methods use Moodle's get_string(), s(), and html_writer.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class problem_ref {
    /** @var array<int, string> Known validation error codes mapped to err_ref_<code> strings. */
    private const VALIDATION_CODES = [
        'empty',
        'too_long',
        'whitespace',
        'invalid_revision_suffix',
        'polygon_editor_url',
        'polygon_contest_page_url',
        'trailing_problem_xml',
        'polygon_short_path',
        'invalid_polygon_uri',
        'invalid_direct_uri',
        'unsupported_scheme',
        'invalid_url',
        'invalid_slug',
    ];

    /**
     * Validates a director/Polygon problem URL before sending it to bridge-moodle.
     *
     * @param string $url Raw problem URL or URI.
     * @return array{ok: bool, code: string, detail: string}
     */
    public static function validate_url(string $url): array {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return ['ok' => false, 'code' => 'empty', 'detail' => ''];
        }
        if (strlen($trimmed) > 255) {
            return ['ok' => false, 'code' => 'too_long', 'detail' => (string)strlen($trimmed)];
        }
        if (preg_match('/\s/', $trimmed)) {
            return ['ok' => false, 'code' => 'whitespace', 'detail' => ''];
        }

        // Split optional @<rev> suffix only after the last '/' so URL userinfo is not confused.
        $base = $trimmed;
        $lastslash = strrpos($trimmed, '/');
        if ($lastslash !== false && !preg_match('#^https?://[^/]+$#i', $trimmed)) {
            $atpos = strpos($trimmed, '@', $lastslash + 1);
            if ($atpos !== false) {
                $rev = substr($trimmed, $atpos + 1);
                if (!preg_match('/^[1-9][0-9]*$/', $rev)) {
                    return ['ok' => false, 'code' => 'invalid_revision_suffix', 'detail' => $rev];
                }
                $base = substr($trimmed, 0, $atpos);
            }
        }

        if (preg_match('#^https?://#i', $base)) {
            return self::validate_http_url($base);
        }

        if (preg_match('#^polygon://#i', $base)) {
            $rest = substr($base, strlen('polygon://'));
            $slashpos = strpos($rest, '/');
            if ($slashpos === false) {
                return ['ok' => false, 'code' => 'invalid_polygon_uri', 'detail' => $base];
            }
            $instance = substr($rest, 0, $slashpos);
            $tail = substr($rest, $slashpos + 1);
            if ($instance === '' || $tail === '' || !preg_match('/^[A-Za-z0-9._-]+$/', $instance)) {
                return ['ok' => false, 'code' => 'invalid_polygon_uri', 'detail' => $base];
            }

            if (preg_match('#^https?://#i', $tail)) {
                return self::validate_http_url($tail);
            }
            if (preg_match('#^[1-9]\d*/[^/\s?]+$#', $tail)) {
                return ['ok' => true, 'code' => 'ok', 'detail' => ''];
            }

            $tailnofrag = explode('#', $tail, 2)[0];
            $tailparts = explode('?', $tailnofrag, 2);
            $tailpath = $tailparts[0];
            $tailquery = $tailparts[1] ?? '';

            $problemid = self::extract_query_param_ci($tailquery, 'problemId');
            if ($problemid !== null) {
                if (preg_match('/^[1-9][0-9]*$/', $problemid)) {
                    return ['ok' => true, 'code' => 'ok', 'detail' => ''];
                }
                return ['ok' => false, 'code' => 'polygon_editor_url', 'detail' => $tail];
            }

            if (
                self::extract_query_param_ci($tailquery, 'contestId') !== null
                || self::extract_query_param_ci($tailquery, 'ccid') !== null
            ) {
                return ['ok' => false, 'code' => 'polygon_editor_url', 'detail' => $tail];
            }

            $trimmedtailpath = trim($tailpath, '/');
            if (preg_match('#^id/([^/]+)$#i', $trimmedtailpath, $matches)) {
                if (preg_match('/^[1-9][0-9]*$/', $matches[1])) {
                    return ['ok' => true, 'code' => 'ok', 'detail' => ''];
                }
                return ['ok' => false, 'code' => 'polygon_editor_url', 'detail' => $tailpath];
            }

            if (str_ends_with(strtolower($tailpath), '/problem.xml')) {
                return ['ok' => false, 'code' => 'trailing_problem_xml', 'detail' => $tailpath];
            }

            $segments = array_values(array_filter(explode('/', $tailpath), static fn(string $s): bool => $s !== ''));
            if (count($segments) < 3) {
                return ['ok' => false, 'code' => 'polygon_short_path', 'detail' => $tailpath];
            }

            return ['ok' => true, 'code' => 'ok', 'detail' => ''];
        }

        if (preg_match('#^direct://#i', $base)) {
            $rest = substr($base, strlen('direct://'));
            if (!preg_match('#^[a-z0-9][a-z0-9_-]{0,63}/[a-z0-9][a-z0-9_-]{0,63}$#', $rest)) {
                return ['ok' => false, 'code' => 'invalid_direct_uri', 'detail' => $base];
            }
            return ['ok' => true, 'code' => 'ok', 'detail' => ''];
        }

        return ['ok' => false, 'code' => 'unsupported_scheme', 'detail' => $base];
    }

    /**
     * Validates an HTTP(S) problem URL.
     *
     * @param string $url URL without trailing @revision suffix.
     * @return array{ok: bool, code: string, detail: string}
     */
    private static function validate_http_url(string $url): array {
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) {
            return ['ok' => false, 'code' => 'invalid_url', 'detail' => $url];
        }

        $host = strtolower((string)$parts['host']);
        $path = (string)($parts['path'] ?? '');
        $query = (string)($parts['query'] ?? '');

        $problemid = self::extract_query_param_ci($query, 'problemId');
        if ($problemid !== null) {
            if (preg_match('/^[1-9][0-9]*$/', $problemid)) {
                return ['ok' => true, 'code' => 'ok', 'detail' => ''];
            }
            return ['ok' => false, 'code' => 'polygon_editor_url', 'detail' => $url];
        }

        if (
            self::extract_query_param_ci($query, 'contestId') !== null
            || self::extract_query_param_ci($query, 'ccid') !== null
        ) {
            return ['ok' => false, 'code' => 'polygon_editor_url', 'detail' => $url];
        }

        $trimmedpath = rtrim($path, '/');
        if (str_starts_with($path, '/edit-') || $trimmedpath === '/problems' || $trimmedpath === '/contests') {
            return ['ok' => false, 'code' => 'polygon_editor_url', 'detail' => $path];
        }
        if (preg_match('#^/c/\d+(?:/(?:contest\.xml)?)?$#i', $path)) {
            return ['ok' => false, 'code' => 'polygon_contest_page_url', 'detail' => $path];
        }
        if (str_ends_with(strtolower($path), '/problem.xml')) {
            return ['ok' => false, 'code' => 'trailing_problem_xml', 'detail' => $path];
        }

        if (str_contains($host, 'polygon')) {
            if (preg_match('#^/id/([^/]+)$#i', $trimmedpath, $matches)) {
                if (preg_match('/^[1-9][0-9]*$/', $matches[1])) {
                    return ['ok' => true, 'code' => 'ok', 'detail' => ''];
                }
                return ['ok' => false, 'code' => 'polygon_editor_url', 'detail' => $path];
            }

            $segments = array_values(array_filter(explode('/', $path), static fn(string $s): bool => $s !== ''));
            if (count($segments) < 3) {
                return ['ok' => false, 'code' => 'polygon_short_path', 'detail' => $path];
            }
        }

        return ['ok' => true, 'code' => 'ok', 'detail' => ''];
    }

    /**
     * Looks up a query parameter by name case-insensitively using parse_str().
     *
     * @param string $query Raw query string without leading '?'.
     * @param string $name Parameter name to match.
     * @return string|null Trimmed parameter value when present, or null when absent.
     */
    private static function extract_query_param_ci(string $query, string $name): ?string {
        if ($query === '') {
            return null;
        }
        $params = [];
        parse_str($query, $params);
        $target = strtolower($name);
        foreach ($params as $key => $value) {
            if (strtolower((string)$key) === $target) {
                return is_string($value) ? trim($value) : '';
            }
        }
        return null;
    }

    /**
     * Validates a problem slug against director's slug pattern.
     *
     * @param string $slug Problem slug.
     * @return array{ok: bool, code: string}
     */
    public static function validate_slug(string $slug): array {
        $trimmed = trim($slug);
        if ($trimmed === '') {
            return ['ok' => false, 'code' => 'empty'];
        }
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/', $trimmed)) {
            return ['ok' => false, 'code' => 'invalid_slug'];
        }
        return ['ok' => true, 'code' => 'ok'];
    }

    /**
     * Classifies a bridge-moodle error into a structured diagnostic code.
     *
     * Handles both legacy HTTP 502 error strings and newer 4xx/5xx status codes.
     *
     * @param int $httpstatus HTTP status code (0 for transport errors).
     * @param string $message Error message from bridge_exception.
     * @param int $curlerrno cURL error number (0 if none).
     * @param bool $isupload True when classifying an archive upload error.
     * @return array{code: string, detail: string}
     */
    public static function classify_bridge_error(
        int $httpstatus,
        string $message,
        int $curlerrno = 0,
        bool $isupload = false
    ): array {
        $msg = trim($message);
        $lower = strtolower($msg);

        if (
            $curlerrno === 28
            || $httpstatus === 504
            || str_contains($lower, 'deadlineexceeded')
            || str_contains($lower, 'timed out')
        ) {
            return ['code' => 'timeout', 'detail' => $msg];
        }

        if ($curlerrno !== 0) {
            return ['code' => 'unreachable', 'detail' => $msg];
        }

        if ($httpstatus === 413 || str_contains($lower, 'exceeds maximum size')) {
            return ['code' => 'upload_too_large', 'detail' => $msg];
        }

        if ($httpstatus === 429 || str_contains($lower, 'http 429')) {
            return ['code' => 'rate_limited', 'detail' => $msg];
        }

        if (
            str_contains($lower, 'unknown polygon instance')
            || str_contains($lower, 'no polygon instance configured')
        ) {
            return ['code' => 'unknown_instance', 'detail' => $msg];
        }

        if (str_contains($lower, 'has no ready package')) {
            return ['code' => 'package_not_ready', 'detail' => $msg];
        }

        if (
            str_contains($lower, 'does not contain problem.xml')
            || ($isupload && str_contains($lower, 'not a valid zip'))
        ) {
            return ['code' => 'invalid_zip', 'detail' => $msg];
        }

        if (str_contains($lower, 'invalid problem slug')) {
            return ['code' => 'invalid_slug', 'detail' => $msg];
        }

        if (str_contains($lower, 'requires polygon api credentials')) {
            return ['code' => 'api_required', 'detail' => $msg];
        }

        if (
            $httpstatus === 401
            || $httpstatus === 403
            || str_contains($lower, 'http 401')
            || str_contains($lower, 'http 403')
            || str_contains($lower, 'permissiondenied')
            || str_contains($lower, 'not allowed')
            || str_contains($lower, 'wrong apikey')
            || str_contains($lower, 'apisig')
            || str_contains($lower, 'parse problem xml')
            || str_contains($lower, 'parse contest xml')
            || str_contains($lower, 'response is not a zip')
            || (!$isupload && str_contains($lower, 'not a valid zip'))
        ) {
            return ['code' => 'polygon_access_or_cloudflare', 'detail' => $msg];
        }

        if (
            $httpstatus === 404
            || str_contains($lower, 'http 404')
            || str_contains($lower, 'not found via api')
            || str_contains($lower, 'contest problem not found')
            || str_contains($lower, 'problem not found')
        ) {
            return ['code' => 'not_found_or_unshared', 'detail' => $msg];
        }

        if (
            $httpstatus === 400
            || str_contains($lower, 'cannot find owner/name')
            || str_contains($lower, 'unsupported problem uri')
            || str_contains($lower, 'invalid polygon uri')
            || str_contains($lower, 'invalid direct problem url')
            || str_contains($lower, 'invalid revision suffix')
        ) {
            return ['code' => 'invalid_url', 'detail' => $msg];
        }

        return ['code' => 'generic', 'detail' => $msg];
    }

    /**
     * Formats a bridge_exception into localized HTML with escaped technical detail.
     *
     * @param bridge_exception $e Bridge exception.
     * @param bool $isupload True when formatting an upload failure.
     * @return string Safe HTML fragment.
     */
    public static function format_bridge_error_html(bridge_exception $e, bool $isupload = false): string {
        $info = self::classify_bridge_error(
            $e->get_http_status(),
            $e->getMessage(),
            $e->get_curl_errno(),
            $isupload
        );
        $summary = get_string('err_sync_' . $info['code'], 'mod_contester');
        $detail = $info['detail'] !== '' ? $info['detail'] : $e->getMessage();
        if ($e->get_http_status() > 0) {
            $detail = trim($detail . ' (HTTP ' . $e->get_http_status() . ')');
        }
        return s($summary) . \html_writer::tag('div', s($detail), ['class' => 'small text-muted mt-1']);
    }

    /**
     * Formats a validate_url() or validate_slug() result into a localized plain-text error message.
     *
     * @param array{ok?: bool, code?: string, detail?: string} $res Validation result.
     * @return string
     */
    public static function format_validation_error_text(array $res): string {
        $code = (string)($res['code'] ?? 'invalid_url');
        if (!in_array($code, self::VALIDATION_CODES, true)) {
            $code = 'invalid_url';
        }
        return get_string('err_ref_' . $code, 'mod_contester');
    }
}
