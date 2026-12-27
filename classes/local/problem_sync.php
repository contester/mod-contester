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
 * Normalizes and persists bridge-moodle /api/v1/problems/sync payloads.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class problem_sync {
    /**
     * Extracts normalized problem fields, statement sections, assets, and samples
     * from a bridge-moodle /api/v1/problems/sync protojson response.
     *
     * Pure helper safe to invoke without Moodle bootstrap.
     *
     * @param array $syncresp Decoded JSON response from bridge_client::sync_problem().
     * @return array{
     *   backend_ref: string,
     *   backend_revision: int,
     *   name: string,
     *   timelimit_ms: int,
     *   memorylimit_bytes: int,
     *   statement_format: int,
     *   description: string,
     *   input_format: string,
     *   output_format: string,
     *   samples: array<int, array{orderno: int, input: string, output: string}>,
     *   assets: array<int, array{name: string, content_type: string, content: string}>,
     *   warnings: array<int, array{code: string, detail: string}>
     * }
     */
    public static function extract_sync_data(array $syncresp): array {
        $summary = is_array($syncresp['summary'] ?? null) ? $syncresp['summary'] : [];
        $statement = is_array($syncresp['statement'] ?? null) ? $syncresp['statement'] : [];
        $rawsamples = is_array($syncresp['samples'] ?? null) ? $syncresp['samples'] : [];

        $warnings = [];
        $hasstmtwarning = false;
        if (is_array($syncresp['warnings'] ?? null)) {
            foreach ($syncresp['warnings'] as $w) {
                if (is_string($w) && trim($w) !== '') {
                    $trimmedw = trim($w);
                    $warnings[] = ['code' => 'bridge_warning', 'detail' => $trimmedw];
                    if (stripos($trimmedw, 'statement') !== false) {
                        $hasstmtwarning = true;
                    }
                }
            }
        }

        $names = is_array($summary['names'] ?? null) ? $summary['names'] : [];
        $name = '';
        if (!empty($names['russian'])) {
            $name = (string)$names['russian'];
        } else if (!empty($names['english'])) {
            $name = (string)$names['english'];
        } else if (!empty($names)) {
            $first = reset($names);
            $name = is_string($first) ? $first : '';
        }

        $timelimitmicros = (int)($summary['timeLimitMicros'] ?? 0);
        $timelimitms = $timelimitmicros > 0 ? (int)round($timelimitmicros / 1000) : 0;
        $memorylimit = max(0, (int)($summary['memoryLimit'] ?? 0));

        $assets = [];
        $assetnames = [];
        if (is_array($statement['assets'] ?? null)) {
            foreach ($statement['assets'] as $rawasset) {
                if (!is_array($rawasset) || empty($rawasset['name'])) {
                    continue;
                }
                $aname = (string)$rawasset['name'];
                $decoded = self::decode_base64((string)($rawasset['content'] ?? ''));
                $assets[] = [
                    'name' => $aname,
                    'content_type' => (string)($rawasset['contentType'] ?? 'application/octet-stream'),
                    'content' => $decoded,
                ];
                $assetnames[] = $aname;
            }
        }

        $htmlfmt = defined('FORMAT_HTML') ? FORMAT_HTML : 1;
        $plainfmt = defined('FORMAT_PLAIN') ? FORMAT_PLAIN : 2;
        $mdfmt = defined('FORMAT_MARKDOWN') ? FORMAT_MARKDOWN : 4;

        $fmtstr = strtolower(trim(explode(';', (string)($statement['format'] ?? ''), 2)[0]));
        $rawcontent = self::decode_base64((string)($statement['content'] ?? ''));

        $stmtformat = $htmlfmt;
        $description = '';
        $inputformat = '';
        $outputformat = '';

        if ($rawcontent === '') {
            if (!$hasstmtwarning) {
                $warnings[] = ['code' => 'statement_missing', 'detail' => ''];
            }
        } else if ($fmtstr === 'application/pdf' || $fmtstr === 'pdf' || str_starts_with($rawcontent, '%PDF-')) {
            $safelang = strtolower(preg_replace('/[^a-z0-9_-]/i', '', (string)($statement['language'] ?? '')) ?? '');
            $pdffile = 'statement' . ($safelang !== '' ? '-' . $safelang : '') . '.pdf';
            $assets[] = [
                'name' => $pdffile,
                'content_type' => 'application/pdf',
                'content' => $rawcontent,
            ];
            $stmtformat = $htmlfmt;
            $description = '<p><a href="@@PLUGINFILE@@/' . rawurlencode($pdffile)
                . '" target="_blank" rel="noopener noreferrer">'
                . htmlspecialchars($pdffile, ENT_QUOTES, 'UTF-8') . ' (PDF)</a></p>';
            $warnings[] = ['code' => 'statement_pdf_fallback', 'detail' => $pdffile];
        } else if ($fmtstr === 'application/octet-stream' || str_contains($rawcontent, "\0")) {
            $binfile = 'statement.bin';
            $assets[] = [
                'name' => $binfile,
                'content_type' => 'application/octet-stream',
                'content' => $rawcontent,
            ];
            $stmtformat = $htmlfmt;
            $description = '<p><a href="@@PLUGINFILE@@/' . rawurlencode($binfile)
                . '" target="_blank" rel="noopener noreferrer">'
                . htmlspecialchars($binfile, ENT_QUOTES, 'UTF-8') . '</a></p>';
            $warnings[] = ['code' => 'statement_binary_fallback', 'detail' => $binfile];
        } else {
            $stmtformat = match ($fmtstr) {
                'text/html', 'html', '' => $htmlfmt,
                'text/markdown', 'markdown', 'md' => $mdfmt,
                'application/x-tex', 'text/x-tex', 'text/plain', 'latex', 'tex', 'plain' => $plainfmt,
                default => $htmlfmt,
            };

            if ($stmtformat === $htmlfmt || $stmtformat === $mdfmt) {
                $processed = statement_assets::rewrite_relative_asset_urls($rawcontent, $assetnames);
                $processed = self::normalize_polygon_math($processed);
                if ($stmtformat === $htmlfmt) {
                    [$description, $inputformat, $outputformat] = self::split_polygon_html($processed);
                } else {
                    $description = $processed;
                }
            } else {
                $description = $rawcontent;
            }
        }

        $samples = [];
        foreach ($rawsamples as $idx => $sample) {
            if (!is_array($sample)) {
                continue;
            }
            $orderno = isset($sample['testId']) ? (int)$sample['testId'] : ($idx + 1);
            $samples[] = [
                'orderno' => $orderno,
                'input' => self::decode_base64((string)($sample['input'] ?? '')),
                'output' => self::decode_base64((string)($sample['answer'] ?? '')),
            ];
        }

        return [
            'backend_ref' => (string)($summary['problemUrl'] ?? ''),
            'backend_revision' => (int)($summary['revision'] ?? 0),
            'name' => $name,
            'timelimit_ms' => $timelimitms,
            'memorylimit_bytes' => $memorylimit,
            'statement_format' => $stmtformat,
            'description' => $description,
            'input_format' => $inputformat,
            'output_format' => $outputformat,
            'samples' => $samples,
            'assets' => $assets,
            'warnings' => $warnings,
        ];
    }

    /**
     * Converts Polygon $$$...$$$ / $$$$$$...$$$$$$ math delimiters to MathJax \(...\) / \[...\],
     * leaving <pre> and <code> blocks untouched.
     *
     * @param string $text HTML or Markdown statement text.
     * @return string
     */
    public static function normalize_polygon_math(string $text): string {
        if ($text === '' || !str_contains($text, '$$$')) {
            return $text;
        }
        $preparts = preg_split('/(<pre\b[^>]*>.*?<\/pre>)/is', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($preparts === false) {
            return $text;
        }
        foreach ($preparts as $i => $prepart) {
            if ($i % 2 === 1) {
                continue;
            }
            $codeparts = preg_split('/(<code\b[^>]*>.*?<\/code>)/is', $prepart, -1, PREG_SPLIT_DELIM_CAPTURE);
            if ($codeparts === false) {
                continue;
            }
            foreach ($codeparts as $j => $codepart) {
                if ($j % 2 === 1) {
                    continue;
                }
                $codepart = preg_replace_callback(
                    '/(?<!\$)\${6}(?!\$)(.+?)(?<!\$)\${6}(?!\$)/s',
                    static fn(array $m): string => '\[' . $m[1] . '\]',
                    $codepart
                ) ?? $codepart;
                $codepart = preg_replace_callback(
                    '/(?<!\$)\${3}(?!\$)(.+?)(?<!\$)\${3}(?!\$)/s',
                    static fn(array $m): string => '\(' . $m[1] . '\)',
                    $codepart
                ) ?? $codepart;
                $codeparts[$j] = $codepart;
            }
            $preparts[$i] = implode('', $codeparts);
        }
        return implode('', $preparts);
    }

    /**
     * Formats structured warnings returned by extract_sync_data() / apply_sync_to_problem() into localized strings.
     *
     * @param array<int, array{code?: string, detail?: string}> $warnings Structured warnings.
     * @return array<int, string>
     */
    public static function format_warnings(array $warnings): array {
        $messages = [];
        foreach ($warnings as $w) {
            if (!is_array($w)) {
                continue;
            }
            $code = (string)($w['code'] ?? '');
            $detail = (string)($w['detail'] ?? '');
            if ($code === 'statement_missing') {
                $messages[] = get_string('warn_sync_statement_missing', 'mod_contester');
            } else if ($code === 'statement_pdf_fallback') {
                $messages[] = get_string('warn_sync_statement_pdf_fallback', 'mod_contester', $detail);
            } else if ($code === 'statement_binary_fallback') {
                $messages[] = get_string('warn_sync_statement_binary_fallback', 'mod_contester', $detail);
            } else if ($code === 'bridge_warning' && $detail !== '') {
                $messages[] = get_string('warn_sync_bridge_warning', 'mod_contester', $detail);
            } else if ($detail !== '') {
                $messages[] = $detail;
            }
        }
        return $messages;
    }

    /**
     * Persists synced problem data, samples, and assets into Moodle database and File API.
     *
     * @param array $syncresp Decoded response from bridge_client::sync_problem().
     * @param int|null $existingproblemid Optional existing contester_problems.id.
     * @param int|null $forcedbid Optional explicit dbid when creating or updating.
     * @param array $warnings Output parameter populated with structured sync warnings.
     * @return \stdClass Saved contester_problems record.
     */
    public static function apply_sync_to_problem(
        array $syncresp,
        ?int $existingproblemid = null,
        ?int $forcedbid = null,
        array &$warnings = []
    ): \stdClass {
        global $DB;

        $data = self::extract_sync_data($syncresp);
        $warnings = $data['warnings'];

        $existing = null;
        if ($existingproblemid !== null && $existingproblemid > 0) {
            $existing = $DB->get_record('contester_problems', ['id' => $existingproblemid], '*', MUST_EXIST);
        } else if ($forcedbid !== null && $forcedbid > 0) {
            $existing = $DB->get_record('contester_problems', ['dbid' => $forcedbid]);
        }
        if (!$existing && $data['backend_ref'] !== '') {
            $matches = $DB->get_records('contester_problems', ['backend_ref' => $data['backend_ref']], 'id ASC', '*', 0, 1);
            $existing = $matches ? reset($matches) : null;
        }

        $tx = $DB->start_delegated_transaction();

        if ($existing) {
            if ($data['name'] !== '') {
                $existing->name = $data['name'];
            }
            if ($data['backend_ref'] !== '') {
                $existing->backend_ref = $data['backend_ref'];
            }
            $existing->backend_revision = $data['backend_revision'];
            if ($data['timelimit_ms'] > 0) {
                $existing->timelimit_ms = $data['timelimit_ms'];
            }
            if ($data['memorylimit_bytes'] > 0) {
                $existing->memorylimit_bytes = $data['memorylimit_bytes'];
            }
            if ($data['description'] !== '' || $data['input_format'] !== '' || $data['output_format'] !== '') {
                $existing->statement_format = $data['statement_format'];
                $existing->description = $data['description'];
                $existing->input_format = $data['input_format'];
                $existing->output_format = $data['output_format'];
            }
            $DB->update_record('contester_problems', $existing);
            $record = $existing;
        } else {
            $dbid = ($forcedbid !== null && $forcedbid > 0)
                ? $forcedbid
                : ((int)$DB->get_field_sql('SELECT COALESCE(MAX(dbid), 0) FROM {contester_problems}') + 1);
            $record = (object)[
                'name' => $data['name'] !== '' ? $data['name'] : ('Problem ' . $dbid),
                'dbid' => $dbid,
                'description' => $data['description'],
                'input_format' => $data['input_format'],
                'output_format' => $data['output_format'],
                'backend_ref' => $data['backend_ref'],
                'backend_revision' => $data['backend_revision'],
                'timelimit_ms' => $data['timelimit_ms'],
                'memorylimit_bytes' => $data['memorylimit_bytes'],
                'statement_format' => $data['statement_format'],
            ];
            $record->id = (int)$DB->insert_record('contester_problems', $record);
        }

        if (!empty($data['samples'])) {
            $DB->delete_records('contester_samples', ['problem_id' => $record->id]);
            foreach ($data['samples'] as $sample) {
                $DB->insert_record('contester_samples', (object)[
                    'problem_id' => $record->id,
                    'orderno' => $sample['orderno'],
                    'input' => $sample['input'],
                    'output' => $sample['output'],
                ]);
            }
        }

        $tx->allow_commit();

        if (!empty($data['assets'])) {
            statement_assets::store_problem_assets((int)$record->id, $data['assets']);
        }

        return $record;
    }

    /**
     * Splits Polygon-style HTML into legend, input specification, and output specification.
     *
     * @param string $html Statement HTML.
     * @return array{0: string, 1: string, 2: string}
     */
    private static function split_polygon_html(string $html): array {
        if (!class_exists(\DOMDocument::class)) {
            return [$html, '', ''];
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $wrapped = '<?xml encoding="utf-8" ?>' . "\n"
            . '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'
            . $html
            . '</body></html>';
        $loaded = $doc->loadHTML($wrapped, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$loaded) {
            return [$html, '', ''];
        }

        $xpath = new \DOMXPath($doc);
        $extract = static function (string $class, bool $stripheading = true) use ($xpath, $doc): string {
            $nodes = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' {$class} ')]");
            if (!$nodes || $nodes->length === 0) {
                return '';
            }
            $parts = [];
            foreach ($nodes as $node) {
                if (!$node instanceof \DOMElement) {
                    continue;
                }
                if ($stripheading) {
                    $titles = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' section-title ')]", $node);
                    if ($titles) {
                        foreach (iterator_to_array($titles) as $title) {
                            $title->parentNode?->removeChild($title);
                        }
                    }
                }
                $inner = '';
                foreach ($node->childNodes as $child) {
                    $inner .= $doc->saveHTML($child);
                }
                $inner = trim($inner);
                if ($inner !== '') {
                    $parts[] = $inner;
                }
            }
            return implode("\n", $parts);
        };

        $legend = $extract('legend', false);
        $interaction = $extract('interaction', false);
        $input = $extract('input-specification', true);
        $output = $extract('output-specification', true);
        $scoring = $extract('scoring', false);
        $notes = $extract('notes', false);

        if ($legend === '' && $interaction === '' && $input === '' && $output === '' && $scoring === '') {
            $body = $doc->getElementsByTagName('body')->item(0);
            if ($body) {
                $inner = '';
                foreach ($body->childNodes as $child) {
                    $inner .= $doc->saveHTML($child);
                }
                return [trim($inner), '', ''];
            }
            return [$html, '', ''];
        }

        $extras = array_filter([$interaction, $scoring, $notes], static fn(string $s): bool => $s !== '');
        if (!empty($extras)) {
            $output = trim($output . ($output !== '' ? "\n" : '') . implode("\n", $extras));
        }

        return [$legend, $input, $output];
    }

    /**
     * Strictly decodes base64 content, returning empty string for empty input.
     *
     * @param string $value Base64 string.
     * @return string
     */
    private static function decode_base64(string $value): string {
        if ($value === '') {
            return '';
        }
        $decoded = base64_decode($value, true);
        return $decoded === false ? '' : $decoded;
    }
}
