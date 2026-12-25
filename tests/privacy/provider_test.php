<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_displayoptions\privacy;

use core_privacy\local\metadata\null_provider;
use core_privacy\manager;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The plugin stores nothing of its own, says so, and does store nothing.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(provider::class)]
final class provider_test extends \advanced_testcase {
    /**
     * Core finds the plugin compliant, with a reason a person can read.
     */
    public function test_the_plugin_is_compliant(): void {
        $this->assertTrue((new manager())->component_is_compliant('local_displayoptions'));
        $this->assertInstanceOf(null_provider::class, new provider());
        $this->assertTrue(get_string_manager()->string_exists(provider::get_reason(), 'local_displayoptions'));
    }

    /**
     * The statement stays true: no table, and no preference, cookie, session value or file written by the code.
     */
    public function test_the_plugin_stores_nothing_of_its_own(): void {
        $root = dirname(__DIR__, 2);
        $this->assertFileDoesNotExist($root . '/db/install.xml');
        $files = array_merge(glob($root . '/*.php'), glob($root . '/classes/*/*.php'));
        $this->assertGreaterThan(4, count($files));
        $writes = '/\b(set_user_preferences?|setcookie|set_config|create_file_from_\w+|insert_records?|update_record)\s*\('
            . '|\$SESSION->\w+\s*=[^=]/';
        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression($writes, php_strip_whitespace($file), basename($file));
        }
    }
}
