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
 * Exception raised on bridge-moodle transport, HTTP, or decoding errors.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bridge_exception extends \RuntimeException {
    /** @var int HTTP status code returned by bridge-moodle (0 for transport errors). */
    private int $httpstatus;

    /** @var int cURL error number (0 when not a cURL transport error). */
    private int $curlerrno;

    /**
     * Constructs a bridge_exception.
     *
     * @param string $message Error description.
     * @param int $httpstatus HTTP status code or 0 for transport/config error.
     * @param \Throwable|null $previous Previous exception.
     * @param int $curlerrno Optional cURL error number from curl_errno().
     */
    public function __construct(string $message, int $httpstatus = 0, ?\Throwable $previous = null, int $curlerrno = 0) {
        parent::__construct($message, $httpstatus, $previous);
        $this->httpstatus = $httpstatus;
        $this->curlerrno = $curlerrno;
    }

    /**
     * Returns the HTTP status code associated with this error (0 if none).
     *
     * @return int
     */
    public function get_http_status(): int {
        return $this->httpstatus;
    }

    /**
     * Returns the cURL error number associated with this error (0 if none).
     *
     * @return int
     */
    public function get_curl_errno(): int {
        return $this->curlerrno;
    }
}
