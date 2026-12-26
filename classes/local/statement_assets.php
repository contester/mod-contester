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
 * Problem statement asset migration, storage, URL rewriting, and rendering helpers.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class statement_assets {
    /**
     * Rewrites legacy school.sgu.ru/file.php/1/img_task/* URLs to @@PLUGINFILE@@/<filename>.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param string $html Input HTML fragment.
     * @return array{html: string, files: array<int, string>}
     */
    public static function rewrite_img_task_urls(string $html): array {
        $files = [];
        $pattern = '#https?://(?:www\.)?school\.sgu\.ru/file\.php/1/img_task/([^"\'\s<>)]+)#i';
        $rewritten = preg_replace_callback($pattern, static function (array $matches) use (&$files): string {
            $rawrel = preg_replace('/[?#].*$/', '', $matches[1]);
            $decoded = rawurldecode((string)$rawrel);
            $decoded = str_replace('\\', '/', $decoded);
            if ($decoded === '' || str_contains($decoded, '..')) {
                return $matches[0];
            }
            $decoded = ltrim($decoded, '/');
            $filename = basename($decoded);
            if ($filename === '' || $filename === '.' || $filename === '..') {
                return $matches[0];
            }
            $files[$decoded] = $decoded;
            return '@@PLUGINFILE@@/' . rawurlencode($filename);
        }, $html);

        return [
            'html' => $rewritten ?? $html,
            'files' => array_values($files),
        ];
    }

    /**
     * Rewrites relative asset URLs matching known asset names to @@PLUGINFILE@@/<filename>.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param string $html Input HTML fragment.
     * @param array<int, string> $assetnames Asset names/paths.
     * @return string
     */
    public static function rewrite_relative_asset_urls(string $html, array $assetnames): string {
        if ($html === '' || empty($assetnames)) {
            return $html;
        }

        $lookup = [];
        foreach ($assetnames as $name) {
            $clean = ltrim(str_replace('\\', '/', trim($name)), '/');
            if ($clean === '' || str_contains($clean, '..')) {
                continue;
            }
            $base = basename($clean);
            $lookup[$clean] = $base;
            $lookup[$base] = $base;
        }
        if (empty($lookup)) {
            return $html;
        }

        $resolve = static function (string $url) use ($lookup): ?string {
            $trimmed = trim($url);
            if (
                $trimmed === ''
                || str_starts_with($trimmed, '@@PLUGINFILE@@/')
                || str_starts_with($trimmed, '/')
                || str_starts_with($trimmed, '//')
                || str_starts_with($trimmed, '#')
                || preg_match('#^[a-z][a-z0-9+.-]*:#i', $trimmed)
            ) {
                return null;
            }
            $clean = preg_replace('/[?#].*$/', '', $trimmed);
            $clean = ltrim(str_replace('\\', '/', rawurldecode((string)$clean)), './');
            if ($clean === '' || str_contains($clean, '..')) {
                return null;
            }
            if (isset($lookup[$clean])) {
                return '@@PLUGINFILE@@/' . rawurlencode($lookup[$clean]);
            }
            $base = basename($clean);
            if (isset($lookup[$base])) {
                return '@@PLUGINFILE@@/' . rawurlencode($lookup[$base]);
            }
            return null;
        };

        $html = preg_replace_callback(
            '/(<(?:img|source|link)\b[^>]*?\b(?:src|href)\s*=\s*)(["\'])([^"\']+)\2/i',
            static function (array $m) use ($resolve): string {
                $replacement = $resolve($m[3]);
                if ($replacement === null) {
                    return $m[0];
                }
                return $m[1] . $m[2] . $replacement . $m[2];
            },
            $html
        ) ?? $html;

        $html = preg_replace_callback(
            '/(url\(\s*)(["\']?)([^"\')]+)\2(\s*\))/i',
            static function (array $m) use ($resolve): string {
                $replacement = $resolve($m[3]);
                if ($replacement === null) {
                    return $m[0];
                }
                return $m[1] . $m[2] . $replacement . $m[2] . $m[4];
            },
            $html
        ) ?? $html;

        return $html;
    }

    /**
     * Stores problem statement asset bytes into Moodle File API under CONTEXT_SYSTEM / mod_contester / problem.
     *
     * @param int $problemid contester_problems.id.
     * @param array<int, array{name: string, content: string, content_type?: string}> $assets Assets to store.
     * @return void
     */
    public static function store_problem_assets(int $problemid, array $assets): void {
        if ($problemid <= 0 || empty($assets)) {
            return;
        }
        $fs = get_file_storage();
        $sysctx = \context_system::instance();

        foreach ($assets as $asset) {
            $rawname = str_replace('\\', '/', trim((string)($asset['name'] ?? '')));
            if ($rawname === '' || str_contains($rawname, '..')) {
                continue;
            }
            $filename = basename($rawname);
            if ($filename === '' || $filename === '.' || $filename === '..') {
                continue;
            }
            $content = (string)($asset['content'] ?? '');
            $existing = $fs->get_file($sysctx->id, 'mod_contester', 'problem', $problemid, '/', $filename);
            if ($existing) {
                $existing->delete();
            }
            $filerecord = [
                'contextid' => $sysctx->id,
                'component' => 'mod_contester',
                'filearea' => 'problem',
                'itemid' => $problemid,
                'filepath' => '/',
                'filename' => $filename,
            ];
            $fs->create_file_from_string($filerecord, $content);
        }
    }

    /**
     * Migrates legacy school.sgu.ru/file.php/1/img_task/* assets into Moodle File API.
     *
     * @param int $problemid Optional problem ID filter (0 for all).
     * @return array{problems_updated: int, files_migrated: int, files_missing: array<int, string>}
     */
    public static function migrate_legacy_img_task(int $problemid = 0): array {
        global $CFG, $DB;

        $params = [];
        $select = '';
        if ($problemid > 0) {
            $select = 'id = :pid';
            $params['pid'] = $problemid;
        }
        $problems = $DB->get_records_select(
            'contester_problems',
            $select,
            $params,
            'id ASC',
            'id, description, input_format, output_format'
        );

        $fs = get_file_storage();
        $sysctx = \context_system::instance();
        $updated = 0;
        $migrated = 0;
        $missing = [];
        $fields = ['description', 'input_format', 'output_format'];

        foreach ($problems as $problem) {
            $changed = false;
            $problemfiles = [];
            foreach ($fields as $field) {
                $val = (string)($problem->$field ?? '');
                if ($val === '' || stripos($val, 'img_task/') === false) {
                    continue;
                }
                $res = self::rewrite_img_task_urls($val);
                if ($res['html'] !== $val) {
                    $problem->$field = $res['html'];
                    $changed = true;
                }
                foreach ($res['files'] as $rel) {
                    $problemfiles[$rel] = $rel;
                }
            }

            if (!$changed && empty($problemfiles)) {
                continue;
            }

            foreach ($problemfiles as $rel) {
                $filename = basename($rel);
                if ($fs->file_exists($sysctx->id, 'mod_contester', 'problem', (int)$problem->id, '/', $filename)) {
                    continue;
                }
                $content = self::read_legacy_img_task_bytes($CFG->dataroot, $rel);
                if ($content === null) {
                    $missing[] = "problem {$problem->id}: {$rel}";
                    continue;
                }
                self::store_problem_assets((int)$problem->id, [
                    ['name' => $filename, 'content' => $content],
                ]);
                $migrated++;
            }

            if ($changed) {
                $DB->update_record('contester_problems', $problem);
                $updated++;
            }
        }

        return [
            'problems_updated' => $updated,
            'files_migrated' => $migrated,
            'files_missing' => $missing,
        ];
    }

    /**
     * Mirrors external http(s) <img> references in problem statements into Moodle File API.
     *
     * @param int $problemid Optional problem ID filter (0 for all).
     * @return array{problems_updated: int, files_mirrored: int, errors: array<int, string>}
     */
    public static function mirror_external_images(int $problemid = 0): array {
        global $CFG, $DB;
        require_once($CFG->libdir . '/filelib.php');

        $params = [];
        $select = '';
        if ($problemid > 0) {
            $select = 'id = :pid';
            $params['pid'] = $problemid;
        }
        $problems = $DB->get_records_select(
            'contester_problems',
            $select,
            $params,
            'id ASC',
            'id, description, input_format, output_format'
        );

        $curl = new \curl();
        $updated = 0;
        $mirrored = 0;
        $errors = [];
        $fields = ['description', 'input_format', 'output_format'];

        foreach ($problems as $problem) {
            $changed = false;
            foreach ($fields as $field) {
                $html = (string)($problem->$field ?? '');
                if ($html === '' || stripos($html, '<img') === false) {
                    continue;
                }
                $newhtml = preg_replace_callback(
                    '/(<img\b[^>]*?\bsrc\s*=\s*)(["\'])(https?:\/\/[^"\']+)\2/i',
                    static function (array $m) use ($curl, $problem, &$mirrored, &$errors): string {
                        $url = $m[3];
                        if (preg_match('#^https?://(?:www\.)?school\.sgu\.ru/#i', $url)) {
                            return $m[0];
                        }
                        $path = parse_url($url, PHP_URL_PATH);
                        $base = is_string($path) ? basename(rawurldecode($path)) : '';
                        if ($base === '' || $base === '.' || $base === '..') {
                            $base = substr(sha1($url), 0, 16) . '.bin';
                        }
                        $data = $curl->get($url, [], ['CURLOPT_TIMEOUT' => 20, 'CURLOPT_FOLLOWLOCATION' => true]);
                        $info = $curl->get_info();
                        $code = (int)($info['http_code'] ?? 0);
                        if ($code < 200 || $code >= 300 || !is_string($data) || $data === '') {
                            $errors[] = "problem {$problem->id}: failed to fetch {$url} (HTTP {$code})";
                            return $m[0];
                        }
                        self::store_problem_assets((int)$problem->id, [
                            ['name' => $base, 'content' => $data],
                        ]);
                        $mirrored++;
                        return $m[1] . $m[2] . '@@PLUGINFILE@@/' . rawurlencode($base) . $m[2];
                    },
                    $html
                ) ?? $html;

                if ($newhtml !== $html) {
                    $problem->$field = $newhtml;
                    $changed = true;
                }
            }

            if ($changed) {
                $DB->update_record('contester_problems', $problem);
                $updated++;
            }
        }

        return [
            'problems_updated' => $updated,
            'files_mirrored' => $mirrored,
            'errors' => $errors,
        ];
    }

    /**
     * Renders a problem statement and samples safely with pluginfile URL rewriting and MathJax filters.
     *
     * @param \stdClass $problem Problem record.
     * @param array<int, \stdClass> $samples Ordered sample records.
     * @param \context $context Current page context.
     * @return string
     */
    public static function render_problem_html(\stdClass $problem, array $samples, \context $context): string {
        $sysctx = \context_system::instance();
        $options = [
            'context' => $context,
            'filter' => true,
            'noclean' => false,
            'overflowdiv' => true,
        ];
        $rawfmt = (int)($problem->statement_format ?? FORMAT_MOODLE);
        $format = match ($rawfmt) {
            FORMAT_HTML => FORMAT_HTML,
            FORMAT_PLAIN => FORMAT_PLAIN,
            FORMAT_MARKDOWN => FORMAT_MARKDOWN,
            default => FORMAT_MOODLE,
        };

        $rewrite = static function (string $text) use ($sysctx, $problem, $options, $format): string {
            if ($text === '') {
                return '';
            }
            $urlrewritten = file_rewrite_pluginfile_urls(
                $text,
                'pluginfile.php',
                $sysctx->id,
                'mod_contester',
                'problem',
                (int)$problem->id
            );
            return format_text($urlrewritten, $format, $options);
        };

        $out = \html_writer::tag('h2', s($problem->name), ['class' => 'contester-problem-title']);

        $meta = [];
        $tl = (int)($problem->timelimit_ms ?? 0);
        if ($tl > 0) {
            $meta[] = get_string('timelimit', 'mod_contester') . ': ' . ($tl / 1000) . ' s';
        }
        $ml = (int)($problem->memorylimit_bytes ?? 0);
        if ($ml > 0) {
            $meta[] = get_string('memorylimit', 'mod_contester') . ': ' . verdict::format_memory_bytes($ml);
        }
        if (!empty($meta)) {
            $out .= \html_writer::div(s(implode(' | ', $meta)), 'text-muted small mb-3');
        }

        $out .= \html_writer::div($rewrite((string)($problem->description ?? '')), 'contester-legend mb-3');

        if (!empty($problem->input_format)) {
            $out .= \html_writer::tag('h3', get_string('inputformat', 'mod_contester'), ['class' => 'h5 mt-3']);
            $out .= \html_writer::div($rewrite((string)$problem->input_format), 'contester-input-spec mb-3');
        }

        if (!empty($problem->output_format)) {
            $out .= \html_writer::tag('h3', get_string('outputformat', 'mod_contester'), ['class' => 'h5 mt-3']);
            $out .= \html_writer::div($rewrite((string)$problem->output_format), 'contester-output-spec mb-3');
        }

        if (!empty($samples)) {
            $out .= \html_writer::tag('h3', get_string('samples', 'mod_contester'), ['class' => 'h5 mt-3']);
            $rows = '';
            foreach ($samples as $sample) {
                $rows .= \html_writer::tag(
                    'tr',
                    \html_writer::tag('td', \html_writer::tag('pre', s((string)($sample->input ?? '')), ['class' => 'mb-0']))
                    . \html_writer::tag('td', \html_writer::tag('pre', s((string)($sample->output ?? '')), ['class' => 'mb-0']))
                );
            }
            $head = \html_writer::tag(
                'tr',
                \html_writer::tag('th', get_string('input', 'mod_contester'))
                . \html_writer::tag('th', get_string('output', 'mod_contester'))
            );
            $out .= \html_writer::tag(
                'table',
                \html_writer::tag('thead', $head) . \html_writer::tag('tbody', $rows),
                ['class' => 'table table-bordered table-sm contester-samples']
            );
        }

        return $out;
    }

    /**
     * Looks up legacy img_task file bytes from Moodle file storage or dataroot filesystem.
     *
     * @param string $dataroot Moodle $CFG->dataroot.
     * @param string $rel Relative path under img_task/.
     * @return string|null
     */
    private static function read_legacy_img_task_bytes(string $dataroot, string $rel): ?string {
        global $DB;

        $diskpath = rtrim($dataroot, '/') . '/1/img_task/' . $rel;
        if (is_file($diskpath) && is_readable($diskpath)) {
            $data = file_get_contents($diskpath);
            if ($data !== false) {
                return $data;
            }
        }

        $filename = basename($rel);
        $subdir = dirname($rel);
        $filepath = ($subdir === '.' || $subdir === '/') ? '/img_task/' : '/img_task/' . trim($subdir, '/') . '/';
        $fs = get_file_storage();
        $sitecontext = \context_course::instance(SITEID);
        $file = $fs->get_file($sitecontext->id, 'course', 'legacy', 0, $filepath, $filename);
        if ($file && !$file->is_directory()) {
            return $file->get_content();
        }

        $rec = $DB->get_record_sql(
            "SELECT id FROM {files} WHERE component = 'course' AND filearea = 'legacy' AND filename = :fn AND filepath LIKE :fp ORDER BY id ASC",
            ['fn' => $filename, 'fp' => '%img_task%'],
            IGNORE_MULTIPLE
        );
        if ($rec) {
            $stored = $fs->get_file_by_id((int)$rec->id);
            if ($stored && !$stored->is_directory()) {
                return $stored->get_content();
            }
        }

        return null;
    }
}
