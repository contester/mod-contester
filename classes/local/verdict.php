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
 * Verdict constants and presentation helpers for mod_contester.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class verdict {
    public const QUEUED = 0;
    public const COMPILE_OK = 1;
    public const COMPILE_ERROR = 2;

    public const ACCEPTED = 10;
    public const TIME_LIMIT = 11;
    public const RUNTIME_ERROR = 12;
    public const WRONG_ANSWER = 13;
    public const PRESENTATION_ERROR = 14;
    public const MEMORY_LIMIT = 15;
    public const TESTING_ERROR = 16;
    public const PARTIAL = 17;
    public const REJECTED = 21;

    public const PROCESSED_TESTING = 1;
    public const PROCESSED_FAILED = 254;
    public const PROCESSED_DONE = 255;

    /**
     * Returns a localized label for a verdict code (with pure-PHP fallback).
     *
     * @param int $code Numeric verdict code.
     * @return string
     */
    public static function label(int $code): string {
        if (defined('MOODLE_INTERNAL') && function_exists('get_string')) {
            $key = 'status.' . $code;
            $str = get_string($key, 'mod_contester');
            if ($str !== '' && $str !== "[[{$key}]]") {
                return $str;
            }
        }
        return match ($code) {
            self::QUEUED => 'Queued',
            self::COMPILE_OK => 'Testing',
            self::COMPILE_ERROR => 'Compilation error',
            self::ACCEPTED => 'Accepted',
            self::TIME_LIMIT => 'Time limit exceeded',
            self::RUNTIME_ERROR => 'Runtime error',
            self::WRONG_ANSWER => 'Wrong answer',
            self::PRESENTATION_ERROR => 'Presentation error',
            self::MEMORY_LIMIT => 'Memory limit exceeded',
            self::TESTING_ERROR => 'Testing error',
            self::PARTIAL => 'Partial',
            self::REJECTED => 'Rejected',
            default => 'Unknown (' . $code . ')',
        };
    }

    /**
     * Returns Bootstrap 5 badge classes for a verdict code.
     *
     * @param int $code Numeric verdict code.
     * @return string
     */
    public static function badge_class(int $code): string {
        return match ($code) {
            self::ACCEPTED => 'badge bg-success text-white',
            self::COMPILE_OK => 'badge bg-info text-dark',
            self::QUEUED => 'badge bg-secondary text-white',
            self::PARTIAL => 'badge bg-warning text-dark',
            self::COMPILE_ERROR,
            self::WRONG_ANSWER,
            self::TIME_LIMIT,
            self::RUNTIME_ERROR,
            self::PRESENTATION_ERROR,
            self::MEMORY_LIMIT,
            self::REJECTED => 'badge bg-danger text-white',
            self::TESTING_ERROR => 'badge bg-dark text-white',
            default => 'badge bg-secondary text-white',
        };
    }

    /**
     * Formats execution time in milliseconds.
     *
     * @param int|null $ms Milliseconds.
     * @return string
     */
    public static function format_time_ms(?int $ms): string {
        if ($ms === null || $ms < 0) {
            return '—';
        }
        return $ms . ' ms';
    }

    /**
     * Formats memory usage in bytes.
     *
     * @param int|null $bytes Bytes.
     * @return string
     */
    public static function format_memory_bytes(?int $bytes): string {
        if ($bytes === null || $bytes < 0) {
            return '—';
        }
        if ($bytes >= 1048576) {
            return sprintf('%.2f MiB', $bytes / 1048576);
        }
        return sprintf('%.1f KiB', $bytes / 1024);
    }

    /**
     * Computes normalized verdict summary for a submit and its latest testing row.
     *
     * Fixes the legacy bug where an uncompiled finished submit displayed status.1
     * ("Compilation OK") instead of status.2 ("Compilation error").
     *
     * @param object $submit Row from contester_submits.
     * @param object|null $testing Row from contester_testings (or null if none yet).
     * @return array{code: int, label: string, badge: string, finished: bool, compiled: bool, passed: int, taken: int, pending: bool}
     */
    public static function submit_summary(object $submit, ?object $testing): array {
        $processed = isset($submit->processed) && $submit->processed !== null ? (int)$submit->processed : 0;
        $compiled = $testing !== null && !empty($testing->compiled);
        $passed = $testing !== null && isset($testing->passed) ? (int)$testing->passed : 0;
        $taken = $testing !== null && isset($testing->taken) ? (int)$testing->taken : 0;

        if ($processed === self::PROCESSED_FAILED) {
            $code = self::TESTING_ERROR;
            $finished = true;
            $pending = false;
        } else if ($processed === self::PROCESSED_DONE) {
            if (!$compiled) {
                $code = self::COMPILE_ERROR;
            } else if ($taken > 0 && $passed >= $taken) {
                $code = self::ACCEPTED;
            } else if ($taken > 0) {
                $code = self::PARTIAL;
            } else {
                $code = self::TESTING_ERROR;
            }
            $finished = true;
            $pending = false;
        } else if ($processed === self::PROCESSED_TESTING) {
            $code = $compiled ? self::COMPILE_OK : self::QUEUED;
            $finished = false;
            $pending = true;
        } else {
            $code = self::QUEUED;
            $finished = false;
            $pending = true;
        }

        return [
            'code' => $code,
            'label' => self::label($code),
            'badge' => self::badge_class($code),
            'finished' => $finished,
            'compiled' => $compiled,
            'passed' => $passed,
            'taken' => $taken,
            'pending' => $pending,
        ];
    }
}
