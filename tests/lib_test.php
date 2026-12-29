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

use PHPUnit\Framework\Attributes\CoversMethod;

// PHPUnit attributes are plain comments on PHP < 8.0, so the PHPCompatibility warning is safe to ignore.
// phpcs:disable PHPCompatibility.Attributes.NewAttributes

/**
 * Test class for tool_heartbeat\lib
 *
 * @package   tool_heartbeat
 * @author    Jason den Dulk <jasondendulk@catalyst-au.net>
 * @copyright 2022, Catalyst IT
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversMethod(lib::class, 'get_allowed_ips')]
#[CoversMethod(lib::class, 'process_error_log_ping')]
final class lib_test extends \advanced_testcase {
    /**
     * Test lib::test_get_allowed_ips()
     */
    public function test_get_allowed_ips(): void {
        $this->resetAfterTest();

        set_config('allowedips', '127.0.0.1', 'tool_heartbeat');
        set_config('allowedips_forced', '127.0.0.2', 'tool_heartbeat');
        $this->assertEquals('127.0.0.1' . PHP_EOL . '127.0.0.2', lib::get_allowed_ips());

        set_config('allowedips', '127.0.0.1', 'tool_heartbeat');
        set_config('allowedips_forced', '', 'tool_heartbeat');
        $this->assertEquals("127.0.0.1", lib::get_allowed_ips());

        set_config('allowedips', '', 'tool_heartbeat');
        set_config('allowedips_forced', '127.0.0.2', 'tool_heartbeat');
        $this->assertEquals("127.0.0.2", lib::get_allowed_ips());

        set_config('allowedips', '', 'tool_heartbeat');
        set_config('allowedips_forced', '', 'tool_heartbeat');
        $this->assertEquals('', lib::get_allowed_ips());
    }

    /**
     * Provides values to test error log ping.
     * @return array
     */
    public static function process_error_log_ping_provider(): array {
        return [
            'no period set - disabled' => [
                'errorloglastpinged' => null,
                'errorlog' => null,
                'expectedtime' => null,
                'testtime' => 1,
            ],
            'only period set' => [
                'errorloglastpinged' => null,
                'errorlog' => 1 * MINSECS,
                // No last ping, so should update to the current time.
                'expectedtime' => 1,
                'testtime' => 1,
            ],
            'period has passed, time should change' => [
                'errorloglastpinged' => 1,
                'errorlog' => 1 * MINSECS,
                // Test time is > last pinged + error log period,
                // so should set to the current time.
                'expectedtime' => 100,
                // 100 seconds is > 1 min.
                'testtime' => 100,
            ],
            'period not passed yet, time unchanged' => [
                'errorloglastpinged' => 1,
                'errorlog' => 1 * MINSECS,
                // Test time is < last linged + error log period,
                // so should leave it unchanged.
                'expectedtime' => 1,
                // 30 seconds is < 1 min.
                'testtime' => 30,
            ],
        ];
    }

    /**
     * Tests process_error_log_ping function
     *
     * The plugin supports Moodle versions that ignore PHPUnit attributes, so the
     * provider is iterated directly rather than via #[DataProvider].
     */
    public function test_process_error_log_ping(): void {
        $this->resetAfterTest(true);

        foreach (self::process_error_log_ping_provider() as $casename => $case) {
            set_config('errorloglastpinged', $case['errorloglastpinged'], 'tool_heartbeat');
            set_config('errorlog', $case['errorlog'], 'tool_heartbeat');
            lib::process_error_log_ping($case['testtime']);

            $valueafter = get_config('tool_heartbeat', 'errorloglastpinged');

            // Assert the time was not set at all.
            if (is_null($case['expectedtime'])) {
                $this->assertFalse($valueafter, 'Case ' . $casename);
            } else {
                $this->assertEquals($case['expectedtime'], $valueafter, 'Case ' . $casename);
            }
        }
    }
}
