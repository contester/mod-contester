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
 * HTTP/JSON and Unix-socket RPC client for bridge-moodle.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bridge_client {
    /** @var string Base HTTP URL (http://localhost when using a Unix socket). */
    private string $httpbase;

    /** @var string|null Unix domain socket path, or null for TCP HTTP(S). */
    private ?string $socketpath;

    /** @var string Bearer authentication token. */
    private string $token;

    /** @var int Default request timeout in seconds. */
    private int $timeout;

    /**
     * Constructs a bridge_client from explicit configuration.
     *
     * @param string $baseurl Base URL (http(s)://... or unix:///path/to.sock).
     * @param string $token Bearer auth token.
     * @param int $timeout Default request timeout in seconds.
     */
    public function __construct(string $baseurl, string $token, int $timeout = 15) {
        $trimmed = trim($baseurl);
        if ($trimmed === '') {
            throw new bridge_exception('bridge_url is not configured', 0);
        }
        if (str_starts_with($trimmed, 'unix://')) {
            $socket = rtrim(substr($trimmed, 7), '/');
            if ($socket === '') {
                throw new bridge_exception('bridge_url unix socket path is empty', 0);
            }
            $this->socketpath = $socket;
            $this->httpbase = 'http://localhost';
        } else {
            $this->socketpath = null;
            $this->httpbase = rtrim($trimmed, '/');
        }
        $this->token = $token;
        $this->timeout = max(1, $timeout);
    }

    /**
     * Builds a bridge_client from Moodle plugin configuration.
     *
     * @return self
     */
    public static function from_config(): self {
        $url = (string)get_config('mod_contester', 'bridge_url');
        if ($url === '') {
            $url = 'unix:///run/bridge-moodle/school.sock';
        }
        $token = (string)get_config('mod_contester', 'bridge_token');
        $timeout = (int)get_config('mod_contester', 'bridge_timeout');
        if ($timeout <= 0) {
            $timeout = 15;
        }
        return new self($url, $token, $timeout);
    }

    /**
     * Checks bridge, director stream, storage, and schema health.
     *
     * @param bool $refresh Force live storage/schema probe.
     * @return array
     */
    public function ping(bool $refresh = false): array {
        $path = '/api/v1/ping?refresh=' . ($refresh ? '1' : '0');
        return $this->request_json('GET', $path, null, $this->timeout);
    }

    /**
     * Lists available compilers/languages from director capabilities.
     *
     * @param bool $refresh Bypass bridge capability cache.
     * @return array
     */
    public function get_capabilities(bool $refresh = false): array {
        $path = '/api/v1/capabilities?refresh=' . ($refresh ? '1' : '0');
        return $this->request_json('GET', $path, null, $this->timeout);
    }

    /**
     * Submits a solution via bridge-moodle (which inserts submit and testing rows).
     *
     * @param int $userid Moodle user ID.
     * @param int $contestid Contester instance ID.
     * @param int $problemdbid External problem dbid.
     * @param int $langid Language row ID.
     * @param string $sourcebytes Raw source bytes.
     * @param int $iomethod 0 for file I/O, 1 for stdio.
     * @param int $submitteduts Optional submission unix timestamp (0 to let bridge stamp now).
     * @return array
     */
    public function create_submit(
        int $userid,
        int $contestid,
        int $problemdbid,
        int $langid,
        string $sourcebytes,
        int $iomethod,
        int $submitteduts = 0
    ): array {
        $payload = [
            'user_id' => $userid,
            'contest_id' => $contestid,
            'problem_dbid' => $problemdbid,
            'lang_id' => $langid,
            'io_method' => $iomethod === 1 ? 1 : 0,
            'source_base64' => base64_encode($sourcebytes),
        ];
        if ($submitteduts > 0) {
            $payload['submitted_uts'] = $submitteduts;
        }
        return $this->request_json('POST', '/api/v1/submits', $payload, $this->timeout);
    }

    /**
     * Triggers a rejudge batch for matching submissions.
     *
     * @param array $filter Filter keys (submit_ids, problem_dbid, contest_id, lang_id, user_id, processed, since_uts, until_uts).
     * @param int $limit Optional maximum number of submissions (0 for bridge default).
     * @return array
     */
    public function rejudge(array $filter, int $limit = 0): array {
        $payload = [
            'filter' => (object)$filter,
        ];
        if ($limit > 0) {
            $payload['limit'] = $limit;
        }
        return $this->request_json('POST', '/api/v1/rejudge', $payload, max(60, $this->timeout));
    }

    /**
     * Fetches live judging and artifact sync status for a submission.
     *
     * @param int $submitid Submission ID.
     * @return array
     */
    public function get_submit_status(int $submitid): array {
        return $this->request_json('GET', '/api/v1/submits/' . $submitid . '/status', null, $this->timeout);
    }

    /**
     * Downloads raw source bytes for a submission.
     *
     * @param int $submitid Submission ID.
     * @param bool $download Whether to request attachment disposition.
     * @return array{body: string, content_type: string, filename: string, source: string, size: int}
     */
    public function get_submit_source(int $submitid, bool $download = false): array {
        $path = '/api/v1/submits/' . $submitid . '/source?download=' . ($download ? '1' : '0');
        return $this->request_raw('GET', $path, $this->timeout);
    }

    /**
     * Returns truncated compilation stdout/stderr previews for a testing.
     *
     * @param int $testingid Testing ID.
     * @param int $limit Maximum bytes per stream.
     * @return array
     */
    public function get_testing_compile(int $testingid, int $limit = 65536): array {
        $path = '/api/v1/testings/' . $testingid . '/compile?limit=' . max(1, $limit);
        return $this->request_json('GET', $path, null, $this->timeout);
    }

    /**
     * Returns truncated per-test artifact previews for all tests in a testing.
     *
     * @param int $testingid Testing ID.
     * @param int $limit Maximum bytes per blob.
     * @return array
     */
    public function get_testing_tests(int $testingid, int $limit = 2048): array {
        $path = '/api/v1/testings/' . $testingid . '/tests?limit=' . max(1, $limit);
        return $this->request_json('GET', $path, null, $this->timeout);
    }

    /**
     * Returns truncated artifact previews for a single test in a testing.
     *
     * @param int $testingid Testing ID.
     * @param int $testno 1-based test number.
     * @param int $limit Maximum bytes per blob.
     * @return array
     */
    public function get_testing_test(int $testingid, int $testno, int $limit = 16384): array {
        $path = '/api/v1/testings/' . $testingid . '/tests/' . $testno . '?limit=' . max(1, $limit);
        return $this->request_json('GET', $path, null, $this->timeout);
    }

    /**
     * Fetches a raw task-level or test-level artifact.
     *
     * @param int $testingid Testing ID.
     * @param string $kind Artifact kind.
     * @param int $testno 0 for task-level artifact, >0 for test-level artifact.
     * @param bool $download Whether to request attachment disposition.
     * @return array{body: string, content_type: string, filename: string, source: string, size: int}
     */
    public function get_testing_artifact(int $testingid, string $kind, int $testno = 0, bool $download = false): array {
        $encodedkind = rawurlencode($kind);
        $dl = $download ? '1' : '0';
        if ($testno > 0) {
            $path = "/api/v1/testings/{$testingid}/tests/{$testno}/artifacts/{$encodedkind}?download={$dl}";
        } else {
            $path = "/api/v1/testings/{$testingid}/artifacts/{$encodedkind}?download={$dl}";
        }
        return $this->request_raw('GET', $path, $this->timeout);
    }

    /**
     * Streams a testing ZIP archive directly to caller callbacks.
     *
     * @param int $testingid Testing ID.
     * @param callable $headerfn Called with (string $name, string $value) for safe headers on 2xx responses.
     * @param callable $writefn Called with (string $chunk) for response body bytes on 2xx responses.
     * @return int HTTP status code.
     */
    public function stream_testing_archive(int $testingid, callable $headerfn, callable $writefn): int {
        $url = $this->httpbase . '/api/v1/testings/' . $testingid . '/archive';
        $ch = $this->init_curl($url, max(120, $this->timeout));

        $status = 0;
        $bufferedheaders = [];
        $headersflushed = false;
        $errorbody = '';

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($handle, string $line) use (&$status, &$bufferedheaders): int {
            $len = strlen($line);
            $trimmed = trim($line);
            if ($trimmed === '') {
                return $len;
            }
            if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $trimmed, $matches)) {
                $status = (int)$matches[1];
                $bufferedheaders = [];
                return $len;
            }
            $pos = strpos($trimmed, ':');
            if ($pos !== false) {
                $name = trim(substr($trimmed, 0, $pos));
                $value = trim(substr($trimmed, $pos + 1));
                $bufferedheaders[] = [$name, $value];
            }
            return $len;
        });

        curl_setopt($ch, CURLOPT_WRITEFUNCTION, static function ($handle, string $chunk) use (
            &$status,
            &$bufferedheaders,
            &$headersflushed,
            &$errorbody,
            $headerfn,
            $writefn
        ): int {
            if ($status >= 400) {
                if (strlen($errorbody) < 65536) {
                    $errorbody .= substr($chunk, 0, 65536 - strlen($errorbody));
                }
                return strlen($chunk);
            }
            if (!$headersflushed) {
                foreach ($bufferedheaders as [$name, $value]) {
                    $headerfn($name, $value);
                }
                $headersflushed = true;
            }
            $writefn($chunk);
            return strlen($chunk);
        });

        $ok = curl_exec($ch);
        if ($ok === false) {
            $err = curl_error($ch);
            $errno = curl_errno($ch);
            throw new bridge_exception('bridge archive request failed: ' . $err, 0, null, $errno);
        }
        $httpcode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($httpcode >= 400) {
            throw $this->error_from_response($httpcode, $errorbody);
        }
        return $httpcode;
    }

    /**
     * Uploads a Polygon ZIP or direct bundle archive to director via bridge-moodle.
     *
     * @param string $slug Problem slug.
     * @param string $format Either 'polygon_zip' or 'direct_bundle'.
     * @param string $filepath Local readable file path.
     * @param string $filename Filename sent in multipart form.
     * @param string|null $specjson Optional JSON spec (required for direct_bundle).
     * @return array Decoded protojson ProblemSummary.
     */
    public function upload_problem(
        string $slug,
        string $format,
        string $filepath,
        string $filename,
        ?string $specjson = null
    ): array {
        $fields = [
            'slug' => $slug,
            'format' => $format,
            'file' => new \CURLFile($filepath, 'application/octet-stream', $filename),
        ];
        if ($specjson !== null && $specjson !== '') {
            $fields['spec'] = $specjson;
        }

        $url = $this->httpbase . '/api/v1/problems/upload';
        $ch = $this->init_curl($url, max(120, $this->timeout));
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $body = curl_exec($ch);
        if ($body === false) {
            $err = curl_error($ch);
            $errno = curl_errno($ch);
            throw new bridge_exception('bridge problem upload failed: ' . $err, 0, null, $errno);
        }
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($status < 200 || $status >= 300) {
            throw $this->error_from_response($status, (string)$body);
        }
        return $this->decode_json((string)$body, $status);
    }

    /**
     * Syncs a problem's metadata, statement, assets, and samples via bridge-moodle.
     *
     * @param string $problemurl Director problem URL (e.g. polygon://...).
     * @param int $revision Optional revision (0 for latest).
     * @param string $language Preferred statement language.
     * @param string $format Preferred statement format.
     * @return array Decoded sync payload.
     */
    public function sync_problem(
        string $problemurl,
        int $revision = 0,
        string $language = 'russian',
        string $format = 'html'
    ): array {
        $payload = [
            'problem_url' => $problemurl,
            'language' => $language,
            'format' => $format,
        ];
        if ($revision > 0) {
            $payload['revision'] = $revision;
        }
        return $this->request_json('POST', '/api/v1/problems/sync', $payload, max(120, $this->timeout));
    }

    /**
     * Initializes a cURL handle with common auth, socket, and timeout options.
     *
     * @param string $url Full request URL.
     * @param int $timeout Timeout in seconds.
     * @param array $extraheaders Additional HTTP header strings.
     * @return \CurlHandle
     */
    private function init_curl(string $url, int $timeout, array $extraheaders = []): \CurlHandle {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new bridge_exception('failed to initialize cURL handle', 0);
        }

        $headers = $extraheaders;
        if ($this->token !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }

        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(10, $timeout));
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        if ($this->socketpath !== null) {
            curl_setopt($ch, CURLOPT_UNIX_SOCKET_PATH, $this->socketpath);
        }
        return $ch;
    }

    /**
     * Sends a JSON request and decodes the JSON response.
     *
     * @param string $method HTTP method.
     * @param string $path Request path starting with '/'.
     * @param array|null $payload JSON body payload (encoded when not null).
     * @param int $timeout Timeout in seconds.
     * @return array
     */
    private function request_json(string $method, string $path, ?array $payload, int $timeout): array {
        $headers = ['Accept: application/json'];
        $url = $this->httpbase . $path;
        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
        }

        $ch = $this->init_curl($url, $timeout, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        if ($payload !== null) {
            try {
                $encoded = json_encode($payload, JSON_THROW_ON_ERROR);
            } catch (\JsonException $e) {
                throw new bridge_exception('failed to encode bridge request JSON: ' . $e->getMessage(), 0, $e);
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $encoded);
        }

        $body = curl_exec($ch);
        if ($body === false) {
            $err = curl_error($ch);
            $errno = curl_errno($ch);
            throw new bridge_exception('bridge request failed: ' . $err, 0, null, $errno);
        }
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($status < 200 || $status >= 300) {
            throw $this->error_from_response($status, (string)$body);
        }
        return $this->decode_json((string)$body, $status);
    }

    /**
     * Sends a request expecting a raw byte response with metadata headers.
     *
     * @param string $method HTTP method.
     * @param string $path Request path starting with '/'.
     * @param int $timeout Timeout in seconds.
     * @return array{body: string, content_type: string, filename: string, source: string, size: int}
     */
    private function request_raw(string $method, string $path, int $timeout): array {
        $url = $this->httpbase . $path;
        $ch = $this->init_curl($url, $timeout);
        $headers = [];

        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($handle, string $line) use (&$headers): int {
            $len = strlen($line);
            $pos = strpos($line, ':');
            if ($pos !== false) {
                $name = strtolower(trim(substr($line, 0, $pos)));
                $value = trim(substr($line, $pos + 1));
                $headers[$name] = $value;
            }
            return $len;
        });

        $body = curl_exec($ch);
        if ($body === false) {
            $err = curl_error($ch);
            $errno = curl_errno($ch);
            throw new bridge_exception('bridge artifact request failed: ' . $err, 0, null, $errno);
        }
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $rawbody = (string)$body;
        if ($status < 200 || $status >= 300) {
            throw $this->error_from_response($status, $rawbody);
        }

        $filename = '';
        if (!empty($headers['content-disposition'])) {
            $filename = self::parse_content_disposition_filename($headers['content-disposition']);
        }

        return [
            'body' => $rawbody,
            'content_type' => $headers['content-type'] ?? 'application/octet-stream',
            'filename' => $filename,
            'source' => $headers['x-bridge-artifact-source'] ?? '',
            'size' => strlen($rawbody),
        ];
    }

    /**
     * Decodes a strict JSON response object/array.
     *
     * @param string $body Raw response body.
     * @param int $status HTTP status code.
     * @return array
     */
    private function decode_json(string $body, int $status): array {
        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new bridge_exception('invalid JSON from bridge: ' . $e->getMessage(), $status, $e);
        }
        if (!is_array($decoded)) {
            throw new bridge_exception('expected JSON object or array from bridge', $status);
        }
        return $decoded;
    }

    /**
     * Constructs a bridge_exception from an HTTP error response body.
     *
     * @param int $status HTTP status code.
     * @param string $body Response body.
     * @return bridge_exception
     */
    private function error_from_response(int $status, string $body): bridge_exception {
        $msg = trim($body);
        $fromjson = false;
        if ($msg !== '') {
            $decoded = json_decode($msg, true);
            if (is_array($decoded) && isset($decoded['error']) && is_string($decoded['error'])) {
                $msg = $decoded['error'];
                $fromjson = true;
            }
        }
        if (!$fromjson && $msg !== '' && str_starts_with(ltrim($msg), '<')) {
            $msg = 'bridge returned HTTP ' . $status . ' (non-JSON HTML response)';
        }
        if ($msg === '') {
            $msg = 'bridge returned HTTP ' . $status;
        }
        return new bridge_exception($msg, $status);
    }

    /**
     * Extracts the filename parameter from a Content-Disposition header.
     *
     * @param string $header Header value.
     * @return string
     */
    private static function parse_content_disposition_filename(string $header): string {
        if (preg_match('/filename\*=UTF-8\'\'([^;\s]+)/i', $header, $matches)) {
            return basename(rawurldecode($matches[1]));
        }
        if (preg_match('/filename="([^"]+)"/i', $header, $matches)) {
            return basename($matches[1]);
        }
        if (preg_match('/filename=([^;\s]+)/i', $header, $matches)) {
            return basename(trim($matches[1], '"'));
        }
        return '';
    }
}
