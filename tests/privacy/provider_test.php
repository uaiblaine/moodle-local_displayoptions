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

use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\types\external_location;
use core_privacy\manager;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The plugin keeps nothing about a person on the server, and describes what it keeps in their browser.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(provider::class)]
final class provider_test extends \advanced_testcase {
    /**
     * Core finds the plugin compliant.
     */
    public function test_the_plugin_is_compliant(): void {
        $this->assertTrue((new manager())->component_is_compliant('local_displayoptions'));
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->assertCount(0, provider::get_contexts_for_userid($user->id));
    }

    /**
     * Each cookie the code names is described, in words that exist.
     */
    public function test_every_cookie_is_described(): void {
        $items = provider::get_metadata(new collection('local_displayoptions'))->get_collection();
        $this->assertCount(1, $items);
        $this->assertInstanceOf(external_location::class, $items[0]);
        // The engine's cookie, and one field for each cookie of this plugin.
        $names = array_filter(
            (new \ReflectionClass(\local_displayoptions\local\device::class))->getConstants(),
            fn($value) => is_string($value) && str_starts_with($value, 'local_displayoptions_')
        );
        $described = array_map(fn($name) => substr($name, strlen('local_displayoptions_')), array_values($names));
        $described[] = 'options';
        $this->assertEqualsCanonicalizing($described, array_keys($items[0]->get_privacy_fields()));
        foreach ([$items[0]->get_summary(), ...array_values($items[0]->get_privacy_fields())] as $string) {
            $this->assertTrue(get_string_manager()->string_exists($string, 'local_displayoptions'), $string);
        }
    }

    /**
     * The statement stays true: no table, and no preference, setting or file about a person written by the code. The
     * one preference is core's Light or Dark, put back by "Undo", and the one setting is the secret of the site.
     */
    public function test_the_server_keeps_nothing_about_a_person(): void {
        $root = dirname(__DIR__, 2);
        $this->assertFileDoesNotExist($root . '/db/install.xml');
        $files = array_merge(glob($root . '/*.php'), glob($root . '/classes/*.php'), glob($root . '/classes/*/*.php'));
        $this->assertGreaterThan(9, count($files));
        $writes = '/\b(set_user_preferences?|set_config|create_file_from_\w+|insert_records?|update_record)\s*\([^)]*/';
        $found = [];
        foreach ($files as $file) {
            preg_match_all($writes, php_strip_whitespace($file), $matches);
            array_push($found, ...$matches[0]);
        }
        $this->assertSame(["set_user_preference(self::COLOUR_MODE, \$saved['mode']"], $found);
    }
}
