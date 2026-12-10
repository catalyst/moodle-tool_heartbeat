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

namespace tool_heartbeat;

use Throwable;

/**
 * General functions for use with heartbeat.
 *
 * @package   tool_heartbeat
 * @author    Jason den Dulk <jasondendulk@catalyst-au.net>
 * @copyright 2022, Catalyst IT
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lib {
    /**
     * Return the list of allowed IPs, by combining the UI editable IP list with the
     * config defined IP list.
     *
     * @return string
     */
    public static function get_allowed_ips() {
        return trim(
            get_config('tool_heartbeat', 'allowedips') .
            PHP_EOL .
            get_config('tool_heartbeat', 'allowedips_forced')
        );
    }

    /**
     * Validates any remote IP connected against the IP list stored as config.
     *
     * @return null Returns to calling class if remote IP is in safe list, or safe list is empty
     *
     */
    public static function validate_ip_against_config() {
        $iplist = self::get_allowed_ips();
        // Require library for nagios responses.
        require_once(__DIR__ . '/../nagios.php');
        // Validate remote IP against safe list.
        if (remoteip_in_list($iplist)) {
            return;
        } else if (trim($iplist) == '') {
            return;
        } else {
            $msg = 'Failed IP check from ' . getremoteaddr();
            $settingsurl = new \moodle_url('/admin/settings.php', ['section' => 'tool_heartbeat']);
            send_unknown($msg, $settingsurl->out(false) . "\n");
        }
    }

    /**
     * Records that the cache was pinged. This is useful for cache debugging.
     * @param int $previousincache
     * @param int $previousindb
     * @param int $newvalueset the value that the cache was set to
     * @param int $readbackvalue the value read back from the cache immediately after it was set.
     * @param string $where cron or web
     */
    public static function record_cache_pinged(
        int $previousincache,
        int $previousindb,
        int $newvalueset,
        int $readbackvalue,
        string $where
    ) {
        $details = [
                'previousvalueindb' => $previousindb,
                'previousvalueincache' => $previousincache,
                'newvalueincache' => $newvalueset,
                'cachedvalueimmediatelyafterwrite' => $readbackvalue,
                'where' => $where,
        ];
        // phpcs:disable moodle.PHP.ForbiddenFunctions.FoundWithAlternative
        error_log("Heartbeat cache was updated/pinged: " . json_encode($details));
        // phpcs:enable moodle.PHP.ForbiddenFunctions.FoundWithAlternative
    }

    /**
     * Records that the cache was checked. This is used for debugging cache mismatches
     * @param int $valueincache
     * @param int $valueindb
     * @param string $where web or cron
     */
    public static function record_cache_checked(int $valueincache, int $valueindb, string $where) {
        $details = [
                'valueindb' => $valueindb,
                'valueincache' => $valueincache,
                'where' => $where,
        ];
        // phpcs:disable moodle.PHP.ForbiddenFunctions.FoundWithAlternative
        error_log("Heartbeat cache was checked: " . json_encode($details));
        // phpcs:enable moodle.PHP.ForbiddenFunctions.FoundWithAlternative
    }

    /**
     * Handles error logging pinging. This happens on a regular schedule e.g. every 30 mins.
     * This is used in conjunction with external monitoring services to monitor if the error log is fresh
     * (or alternatively if it is stale, because the logs are not coming through anymore).
     * @param int|null $time if null uses current time, else you can pass in a time here (usually for unit tests)
     */
    public static function process_error_log_ping(?int $time = null) {
        if (is_null($time)) {
            $time = time();
        }

        $lastpinged = get_config('tool_heartbeat', 'errorloglastpinged') ?: 0;
        $errorperiod = get_config('tool_heartbeat', 'errorlog');

        // If zero/null - disabled - don't do anything.
        if (empty($errorperiod)) {
            return;
        }

        if (empty($lastpinged) || ($lastpinged + $errorperiod) < $time) {
            // Update the last pinged time.
            set_config('errorloglastpinged', $time, 'tool_heartbeat');

            // Log to error_log.
            $now = userdate($time);
            $period = format_time($errorperiod);

            // Don't error log during unit tests.
            if (!PHPUNIT_TEST) {
                // phpcs:disable moodle.PHP.ForbiddenFunctions.FoundWithAlternative
                error_log("Heartbeat error log test $now, next test expected in $period");
                // phpcs:enable moodle.PHP.ForbiddenFunctions.FoundWithAlternative
            }
        }
    }
}
