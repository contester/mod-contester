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
     *   assets: array<int, array{name: string, content_type: string, content: string}>
     * }
     */
    public static function extract_sync_data(array $syncresp): array {
        $summary = is_array($syncresp['summary'] ?? null) ? $syncresp['summary'] : [];
        $statement = is_array($syncresp['statement'] ?? null) ? $syncresp['statement'] : [];
        $rawsamples = is_array($syncresp['samples'] ?? null) ? $syncresp['samples'] : [];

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

        $fmtstr = strtolower(trim((string)($statement['format'] ?? 'html')));
        $stmtformat = match ($fmtstr) {
            'latex', 'tex', 'plain' => defined('FORMAT_PLAIN') ? FORMAT_PLAIN : 2,
            'markdown', 'md' => defined('FORMAT_MARKDOWN') ? FORMAT_MARKDOWN : 4,
            default => defined('FORMAT_HTML') ? FORMAT_HTML : 1,
        };

        $rawhtml = self::decode_base64((string)($statement['content'] ?? ''));
        $rawhtml = statement_assets::rewrite_relative_asset_urls($rawhtml, $assetnames);

        $description = '';
        $inputformat = '';
        $outputformat = '';
        $htmlfmt = defined('FORMAT_HTML') ? FORMAT_HTML : 1;
        if ($rawhtml !== '') {
            if ($stmtformat === $htmlfmt) {
                [$description, $inputformat, $outputformat] = self::split_polygon_html($rawhtml);
            } else {
                $description = $rawhtml;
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
        ];
    }

    /**
     * Persists synced problem data, samples, and assets into Moodle database and File API.
     *
     * @param array $syncresp Decoded response from bridge_client::sync_problem().
     * @param int|null $existingproblemid Optional existing contester_problems.id.
     * @param int|null $forcedbid Optional explicit dbid when creating or updating.
     * @return \stdClass Saved contester_problems record.
     */
    public static function apply_sync_to_problem(
        array $syncresp,
        ?int $existingproblemid = null,
        ?int $forcedbid = null
    ): \stdClass {
        global $DB;

        $data = self::extract_sync_data($syncresp);

        $existing = null;
        if ($existingproblemid !== null && $existingproblemid > 0) {
            $existing = $DB->get_record('contester_problems', ['id' => $existingproblemid], '*', MUST_EXIST);
        } else if ($forcedbid !== null && $forcedbid > 0) {
            $existing = $DB->get_record('contester_problems', ['dbid' => $forcedbid]);
        }
        if (!$existing && $data['backend_ref'] !== '') {
            $existing = $DB->get_record('contester_problems', ['backend_ref' => $data['backend_ref']]);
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
        $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>';
        $loaded = $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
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
        $input = $extract('input-specification', true);
        $output = $extract('output-specification', true);
        $notes = $extract('notes', false);

        if ($legend === '' && $input === '' && $output === '') {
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

        if ($notes !== '') {
            $output = trim($output . "\n" . $notes);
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
