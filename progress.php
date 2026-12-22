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
 * Performs a progress bar test
 *
 * @package    tool_heartbeat
 * @copyright  2017 Brendan Heywood <brendan@catalyst-au.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_OUTPUT_BUFFERING', true); // Progress bar is used here.

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState
// Ignore expected config.php inclusion for $argv as CLI_SCRIPT must be defined first.
if (isset($argv)) {
    define('CLI_SCRIPT', true);
}
// Ignore expected login check.
require(__DIR__ . '/../../../config.php');
// phpcs:enable moodle.Files.MoodleInternal.MoodleInternalGlobalState

tool_heartbeat\lib::validate_ip_against_config();

$syscontext = context_system::instance();
$PAGE->set_url('/admin/tool/heartbeat/progress.php');
$PAGE->set_context($syscontext);
$PAGE->set_cacheable(false);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('progress', 'tool_heartbeat'));
echo html_writer::tag('p', get_string('progresshelp', 'tool_heartbeat'));
// The help text has no trailing newline, so start the bar on its own line.
echo "\n";
echo $OUTPUT->footer();
// A second bar which should run for 10 seconds but fails after 3.
if (!CLI_SCRIPT) {
    // The page has already been closed, so write the second bar back into the main region.
    echo $OUTPUT->select_element_for_append();
}

$progressbar = new progress_bar();
$progressbar->create();

// Total should be 10 seconds. This has been tuned a few times and the
// story here is there is an intermittent slowness somewhere in the stack
// which means that a small percentage of checks have a long TTFB and
// so icinga / gocd checks fail. This is likely to be an issue in the
// stack and not the test, so we have just added more margin here.
$total = 10;
$progressbar->update_full(0, '0%');
for ($c = 1; $c <= 100; $c += .3) {
    usleep($total * 1000);
    $progressbar->update_full(sprintf('%.1f', $c), sprintf("You are up to %.1f out of 100", $c));
}
$progressbar->update_full($c, sprintf("You are up to %.1f out of 100", $c));

$errorbar = new progress_bar();
$errorbar->create();
$errorbar->update_full(0, 'Starting');
for ($i = 1; $i <= 100; $i++) {
    usleep(100000);
    $errorbar->update_full($i, sprintf("Running %d out of 100", $i));
    if ($i == 30) {
        $errorbar->error('Something went wrong after 3 seconds');
        break;
    }
}

// A third bar which stops part way, without erroring, after 3 seconds.
$stopbar = new progress_bar();
if (method_exists($stopbar, 'stop')) {
    $stopbar->create();
    $stopbar->update_full(0, 'Starting');
    for ($i = 1; $i <= 100; $i++) {
        usleep(100000);
        $stopbar->update_full($i, sprintf("Running %d out of 100", $i));
        if ($i == 30) {
            $stopbar->stop('Stopped early after 3 seconds');
            break;
        }
    }
}
