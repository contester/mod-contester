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
 * CLI script to migrate legacy img_task URLs and optionally mirror external images.
 *
 * @package    mod_contester
 * @copyright  2026 SGU Contester
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognized] = cli_get_params(
    [
        'help' => false,
        'mirror-external' => false,
        'problem-id' => 0,
    ],
    [
        'h' => 'help',
    ]
);

if ($unrecognized) {
    $unrecognized = implode("\n  ", $unrecognized);
    cli_error(get_string('cliunknowoption', 'admin', $unrecognized));
}

if ($options['help']) {
    $help = <<<EOT
Migrate legacy img_task problem statement assets into Moodle File API.

Options:
  --mirror-external   Also download and mirror external http(s) <img> tags.
  --problem-id=N      Restrict migration to a single contester_problems.id.
  -h, --help          Print out this help.
EOT;
    cli_writeln($help);
    exit(0);
}

$problemid = (int)$options['problem-id'];

$res = \mod_contester\local\statement_assets::migrate_legacy_img_task($problemid);
cli_writeln(sprintf(
    'img_task migration: problems_updated=%d files_migrated=%d files_missing=%d',
    $res['problems_updated'],
    $res['files_migrated'],
    count($res['files_missing'])
));
foreach ($res['files_missing'] as $missing) {
    cli_writeln('  MISSING: ' . $missing);
}

if (!empty($options['mirror-external'])) {
    $ext = \mod_contester\local\statement_assets::mirror_external_images($problemid);
    cli_writeln(sprintf(
        'external mirror: problems_updated=%d files_mirrored=%d errors=%d',
        $ext['problems_updated'],
        $ext['files_mirrored'],
        count($ext['errors'])
    ));
    foreach ($ext['errors'] as $error) {
        cli_writeln('  ERROR: ' . $error);
    }
}
