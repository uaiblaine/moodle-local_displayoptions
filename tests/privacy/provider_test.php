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
use core_privacy\local\metadata\types\user_preference;
use core_privacy\local\request\writer;
use core_privacy\manager;
use local_displayoptions\local\device;
use local_displayoptions\local\tab;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The plugin describes what it keeps about a person, and exports what is on the server.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Core finds the plugin compliant.
     */
    public function test_the_plugin_is_compliant(): void {
        $this->assertTrue((new manager())->component_is_compliant('local_displayoptions'));
    }

    /**
     * The preference and each cookie the code names are described, in words that exist.
     */
    public function test_everything_kept_is_described(): void {
        $items = provider::get_metadata(new collection('local_displayoptions'))->get_collection();
        $this->assertCount(2, $items);
        $this->assertInstanceOf(user_preference::class, $items[0]);
        $this->assertSame(tab::PREFERENCE, $items[0]->get_name());
        $this->assertInstanceOf(external_location::class, $items[1]);
        // The engine's cookie, and one field for each cookie of this plugin.
        $names = array_filter(
            (new \ReflectionClass(device::class))->getConstants(),
            fn($value) => is_string($value) && str_starts_with($value, 'local_displayoptions_')
        );
        $described = array_map(fn($name) => substr($name, strlen('local_displayoptions_')), array_values($names));
        $described[] = 'options';
        $this->assertEqualsCanonicalizing($described, array_keys($items[1]->get_privacy_fields()));
        $strings = [$items[0]->get_summary(), $items[1]->get_summary(), ...array_values($items[1]->get_privacy_fields())];
        foreach ($strings as $string) {
            $this->assertTrue(get_string_manager()->string_exists($string, 'local_displayoptions'), $string);
        }
    }

    /**
     * The place of the button is exported for the person it is of, whoever asks; one who has none exports nothing.
     */
    public function test_the_preference_is_exported(): void {
        $this->resetAfterTest();
        [$one, $two] = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];
        set_user_preference(tab::PREFERENCE, 'start-60-hidden', $one);
        $this->setUser($two);
        provider::export_user_preferences($two->id);
        $writer = writer::with_context(\context_system::instance());
        $this->assertFalse($writer->has_any_data());
        provider::export_user_preferences($one->id);
        $exported = $writer->get_user_preferences('local_displayoptions');
        $this->assertSame('start-60-hidden', $exported->{tab::PREFERENCE}->value);
    }

    /**
     * The description stays whole: the code writes no other preference, no setting about a person, no row and no file.
     * One more is core's Light or Dark, which "Undo" puts back.
     */
    public function test_the_server_keeps_nothing_else_about_a_person(): void {
        $root = dirname(__DIR__, 2);
        $this->assertFileDoesNotExist($root . '/db/install.xml');
        $files = array_merge(glob($root . '/*.php'), glob($root . '/classes/*.php'), glob($root . '/classes/*/*.php'));
        $this->assertGreaterThan(9, count($files));
        $writes = '/\b(set_user_preferences?|set_config|create_file_from_\w+|insert_records?|update_record)\s*\(([^,)]*)/';
        $found = [];
        foreach ($files as $file) {
            preg_match_all($writes, php_strip_whitespace($file), $matches, PREG_SET_ORDER);
            foreach ($matches as [, $function, $what]) {
                $found["$function $what"] = true;
            }
        }
        $expected = ['set_user_preference self::COLOUR_MODE', 'set_user_preference self::PREFERENCE'];
        $this->assertEqualsCanonicalizing($expected, array_keys($found));
    }
}
