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

namespace local_displayoptions\local;

use core\hook\output\before_footer_html_generation;
use core\hook\output\before_html_attributes;
use core\hook\output\before_http_headers;
use core\hook\output\before_standard_head_html_generation;
use local_accessibility\colour\scheme;
use local_accessibility\feature\base;
use local_accessibility\feature\registry;
use local_accessibility\hook_callbacks;
use local_accessibility\preferences;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Holds the installed engine to what the adapter takes from it.
 *
 * A failure here is a change in the engine, not in this plugin: the message names the member, and {@see engine} is
 * the only class to adapt.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(engine::class)]
final class engine_contract_test extends \advanced_testcase {
    /** @var array Each member the adapter calls: whether it is static, its parameter types and its return type. */
    private const MEMBERS = [
        preferences::class . '::custom_scheme' => [true, [], '?' . scheme::class],
        preferences::class . '::enabled_ids' => [true, [], 'array'],
        preferences::class . '::get' => [true, ['string'], 'string'],
        preferences::class . '::is_locked' => [true, ['string'], 'bool'],
        preferences::class . '::reset' => [true, [], 'void'],
        preferences::class . '::set' => [true, ['string', 'string'], 'void'],
        preferences::class . '::set_custom_scheme' => [true, [scheme::class], 'void'],
        preferences::class . '::site_default' => [true, ['string'], 'string'],
        registry::class . '::get' => [true, ['string'], '?' . base::class],
        registry::class . '::tiles' => [true, ['array'], 'array'],
        base::class . '::label' => [false, [], 'string'],
        base::class . '::validate' => [false, ['string'], 'bool'],
        base::class . '::value_label' => [false, ['string'], 'string'],
        scheme::class . '::from_json' => [true, ['string'], '?self'],
        scheme::class . '::to_json' => [false, [], 'string'],
        hook_callbacks::class . '::before_http_headers' => [true, [before_http_headers::class], 'void'],
        hook_callbacks::class . '::footer' => [true, [before_footer_html_generation::class], 'void'],
        hook_callbacks::class . '::head' => [true, [before_standard_head_html_generation::class], 'void'],
        hook_callbacks::class . '::html_attributes' => [true, [before_html_attributes::class], 'void'],
        hook_callbacks::class . '::is_suppressed' => [true, [\moodle_page::class], 'bool'],
    ];

    /** @var array The engine's strings the adapter prints. */
    private const STRINGS = ['feature_spacing', 'spacing_letter', 'spacing_line', 'spacing_word'];

    /**
     * What every failure says before the detail.
     *
     * @param string $what The member, name or file that changed.
     * @return string The message.
     */
    private static function changed(string $what): string {
        $version = get_config('local_accessibility', 'version');
        return "The engine (version $version) changed $what; adapt local_displayoptions\\local\\engine.";
    }

    /**
     * A file of the installed engine.
     *
     * @param string $path The path below its root.
     * @return string Its contents.
     */
    private function engine_file(string $path): string {
        $file = \core_component::get_component_directory('local_accessibility') . '/' . $path;
        $this->assertFileIsReadable($file, self::changed($path));
        return file_get_contents($file);
    }

    /**
     * The members, one case each.
     *
     * @return array List of [class and method, static, parameter types, return type].
     */
    public static function members(): array {
        $cases = [];
        foreach (self::MEMBERS as $name => $shape) {
            $cases[$name] = [$name, ...$shape];
        }
        return $cases;
    }

    /**
     * Each member the adapter calls has the shape it is called with.
     *
     * @param string $name The class and method.
     * @param bool $static Whether it is static.
     * @param array $parameters The types of its required parameters.
     * @param string $returns Its return type.
     */
    #[DataProvider('members')]
    public function test_a_member_keeps_its_shape(string $name, bool $static, array $parameters, string $returns): void {
        [$class, $method] = explode('::', $name);
        $this->assertTrue(method_exists($class, $method), self::changed("$name(): it is gone"));
        $reflection = new \ReflectionMethod($class, $method);
        $this->assertTrue($reflection->isPublic(), self::changed("$name(): it is not public"));
        $this->assertSame($static, $reflection->isStatic(), self::changed("$name(): static or not"));
        $required = array_filter($reflection->getParameters(), fn($parameter) => !$parameter->isOptional());
        $types = array_map(fn($parameter) => (string) $parameter->getType(), $required);
        $this->assertSame($parameters, $types, self::changed("$name(): its parameters"));
        $this->assertSame($returns, (string) $reflection->getReturnType(), self::changed("$name(): its return type"));
    }

    /**
     * The members above are the ones the adapter looks for at run time and the ones its code calls, so a call added
     * to the adapter is added to the contract.
     */
    public function test_the_contract_covers_every_call_of_the_adapter(): void {
        $constant = (new \ReflectionClass(engine::class))->getConstant('CONTRACT');
        $lookedfor = [];
        foreach ($constant as $class => $methods) {
            foreach ($methods as $method) {
                $lookedfor[] = "$class::$method";
            }
        }
        $expected = array_keys(self::MEMBERS);
        sort($expected);
        sort($lookedfor);
        $this->assertSame($expected, $lookedfor);

        $code = php_strip_whitespace(dirname(__DIR__, 2) . '/classes/local/engine.php');
        $classes = [
            'hook_callbacks' => hook_callbacks::class,
            'preferences' => preferences::class,
            'registry' => registry::class,
            'scheme' => scheme::class,
        ];
        preg_match_all('/(?<![\w:>])(' . implode('|', array_keys($classes)) . ')::(\w+)\(/', $code, $static, PREG_SET_ORDER);
        preg_match_all('/(\$\w+)?->(\w+)\(/', $code, $instance, PREG_SET_ORDER);
        $called = array_map(fn($match) => $classes[$match[1]] . '::' . $match[2], $static);
        $called = array_merge($called, array_map(
            fn($match) => ($match[1] === '$scheme' ? scheme::class : base::class) . '::' . $match[2],
            array_filter($instance, fn($match) => $match[1] !== '$page')
        ));
        $called = array_values(array_unique($called));
        sort($called);
        $this->assertSame($expected, $called);

        preg_match_all('/get_string\(\'(\w+)\', self::COMPONENT/', $code, $strings);
        $asked = array_values(array_unique($strings[1]));
        sort($asked);
        $this->assertSame(self::STRINGS, $asked);
        $this->assertSame(substr_count($code, 'get_string('), count($strings[1]));
    }

    /**
     * The strings the adapter prints exist, and the three of spacing take the value.
     */
    public function test_the_strings_exist(): void {
        foreach (self::STRINGS as $id) {
            $this->assertTrue(
                get_string_manager()->string_exists($id, 'local_accessibility'),
                self::changed("the string $id: it is gone")
            );
            if ($id !== 'feature_spacing') {
                $this->assertStringContainsString(
                    '1.8',
                    get_string($id, 'local_accessibility', '1.8'),
                    self::changed("the string $id: it no longer takes the value")
                );
            }
        }
    }

    /**
     * The values mean what the adapter takes them for: chosen, default, locked and cleared.
     */
    public function test_the_values_keep_their_meaning(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $enabled = preferences::enabled_ids();
        $this->assertContains('align', $enabled, self::changed('preferences::enabled_ids(): the ids'));
        $this->assertSame(
            'default',
            preferences::site_default('align'),
            self::changed('preferences::site_default(): the default')
        );
        preferences::set('align', 'left');
        $this->assertSame('left', preferences::get('align'), self::changed('preferences::get(): the choice'));
        set_config('lock_align', 1, 'local_accessibility');
        $this->assertSame(
            'default',
            preferences::get('align'),
            self::changed('preferences::get(): a locked feature no longer answers the default of the site')
        );
        unset_config('lock_align', 'local_accessibility');

        $feature = registry::get('align');
        $this->assertSame('Alignment', $feature->label(), self::changed('feature\base::label(): the name'));
        $this->assertSame('Left', $feature->value_label('left'), self::changed('feature\base::value_label(): the name'));

        preferences::set_custom_scheme(scheme::custom('#ffffff', '#000000', '#0000ee', true));
        preferences::reset();
        $this->assertSame('default', preferences::get('align'), self::changed('preferences::reset(): the choice stays'));
        $this->assertNull(preferences::custom_scheme(), self::changed('preferences::reset(): the own colours stay'));
    }

    /**
     * Spacing is the only tile several features share, and these are its three.
     */
    public function test_spacing_is_the_only_shared_tile(): void {
        $tiles = registry::tiles(array_keys(registry::all()));
        $shared = array_filter($tiles, fn($members, $tile) => $members !== [$tile], ARRAY_FILTER_USE_BOTH);
        $this->assertSame(
            ['spacing' => ['lineheight', 'letterspacing', 'wordspacing']],
            $shared,
            self::changed('feature\registry::tiles(): the tiles several features share')
        );
    }

    /**
     * The engine still stops for the switch in config.php and before it is installed, as the adapter answers.
     */
    public function test_the_engine_stops_where_the_adapter_says(): void {
        global $CFG;
        $this->resetAfterTest();
        $page = new \moodle_page();
        $page->set_pagelayout('admin');
        $this->assertFalse(
            hook_callbacks::is_suppressed($page),
            self::changed('the layouts it draws on: the Preferences page has no panel')
        );
        $CFG->local_accessibility_disabled = true;
        $this->assertTrue(
            hook_callbacks::is_suppressed($page),
            self::changed('$CFG->local_accessibility_disabled: it no longer stops for it')
        );
        unset($CFG->local_accessibility_disabled);
        unset_config('version', 'local_accessibility');
        $this->assertTrue(hook_callbacks::is_suppressed($page), self::changed('how it knows it is not installed'));
    }

    /**
     * A visitor's options are read from the cookie of this name, one JSON object of feature and value.
     */
    public function test_the_visitors_cookie_keeps_its_name_and_format(): void {
        $this->resetAfterTest();
        $this->setUser(null);
        $this->assertSame('local_accessibility', preferences::COOKIE, self::changed('preferences::COOKIE'));
        $before = $_COOKIE;
        try {
            $this->assertSame(0, engine::count_on());
            $_COOKIE['local_accessibility'] = json_encode(['align' => 'left']);
            $this->assertSame(['align'], array_column(engine::options_on(), 'id'), self::changed('the cookie\'s format'));
        } finally {
            $_COOKIE = $before;
        }
    }

    /**
     * The engine reads a cookie as long as the adapter says, and none that is longer.
     */
    public function test_the_visitors_cookie_keeps_its_limit(): void {
        $limit = (new \ReflectionClassConstant(engine::class, 'COOKIE_MAX'))->getValue();
        $theirs = (new \ReflectionClassConstant(preferences::class, 'COOKIE_MAX'))->getValue();
        $this->assertSame($limit, $theirs, self::changed('preferences::COOKIE_MAX'));
    }

    /**
     * A person's own colours are the same after they were read and written again, so a cookie that is sent on every
     * page does not drift, and the panel's script writes them with these names.
     */
    public function test_own_colours_survive_being_written_again(): void {
        $this->assertSame(engine::COOKIE, preferences::COOKIE);
        foreach (['#ffffff', '#000000', '#808080', '#fbf3df', '#123456'] as $page) {
            foreach (['#777777', '#ff0000', '#ffff00'] as $text) {
                foreach ([false, true] as $exact) {
                    $colours = ['bg' => $page, 'text' => $text, 'link' => '#0b5fff', 'exact' => $exact];
                    $once = engine::choice_in_cookie(json_encode(['colour' => 'custom', 'custom' => $colours]));
                    $this->assertSame($once, engine::choice_in_cookie(json_encode($once)), self::changed('its own colours'));
                    if ($once) {
                        $this->assertSame(['bg', 'text', 'link', 'exact'], array_keys($once['custom']));
                    }
                }
            }
        }
        $this->assertStringContainsString('data.custom = scheme', $this->engine_file('amd/src/store.js'));
        $this->assertStringContainsString("data.colour = 'custom'", $this->engine_file('amd/src/store.js'));
    }

    /**
     * On a first visit the panel's script adopts these settings of the device, and no other, when it has no cookie.
     */
    public function test_the_script_adopts_the_same_settings(): void {
        $script = $this->engine_file('amd/src/panel.js');
        preg_match_all('/\bwants\.(\w+) = \'(\w+)\';/', $script, $found);
        $adopts = array_combine($found[1], $found[2]);
        $this->assertSame(engine::ADOPTS, $adopts, self::changed('what its script adopts from the device'));
        // Only without a cookie: never over options that somebody kept.
        $this->assertStringContainsString("!document.cookie.includes(config.cookie + '=')", $script);
    }

    /**
     * The engine still has no way for a page to ask for the panel, so login_screens is needed.
     *
     * When this fails, read what the new hook offers. If a page with the layout "embedded" can ask with it, subscribe to
     * it, require that version of the engine, and delete login_screens, engine::draw() and what leads to them.
     */
    public function test_the_engine_still_has_no_hook_to_ask_for_the_panel(): void {
        $page = new \moodle_page();
        $page->set_pagelayout('embedded');
        $this->assertTrue(hook_callbacks::is_suppressed($page), self::changed('the layouts it leaves alone'));
        $root = \core_component::get_component_directory('local_accessibility');
        $this->assertSame([], glob($root . '/classes/hook/*.php'), self::changed('what others can ask of it: it has a hook'));
    }

    /**
     * The floating button has the class that styles.css hides it by.
     */
    public function test_the_floating_button_keeps_its_class(): void {
        $class = 'local-accessibility-launcher';
        $this->assertStringContainsString(
            '<button type="button" class="' . $class . ' ',
            $this->engine_file('templates/panel.mustache'),
            self::changed("the class of its floating button, $class, in templates/panel.mustache")
        );
        $styles = file_get_contents(dirname(__DIR__, 2) . '/styles.css');
        $this->assertStringContainsString('.local_displayoptions-has-entry ~ .' . $class . ' {', $styles);
        $this->assertSame(1, substr_count($styles, 'local-accessibility'));
    }

    /**
     * Each box of the question stands for a value the engine has, is off as installed, and is what its words say.
     */
    public function test_the_boxes_are_what_they_say(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $words = ['size' => '130%', 'colour' => 'High contrast', 'font' => 'Atkinson Hyperlegible', 'motion' => 'Stopped'];
        $this->assertSame(array_keys($words), array_column(engine::BOXES, 0));
        foreach (engine::BOXES as [$id, $value]) {
            $this->assertContains($id, preferences::enabled_ids(), self::changed("the feature $id"));
            $this->assertTrue(registry::get($id)->validate($value), self::changed("the value $value of $id"));
            $this->assertNotSame($value, preferences::site_default($id), self::changed("the default of $id"));
            $this->assertSame($words[$id], registry::get($id)->value_label($value), self::changed("the value $value of $id"));
        }
        $scheme = json_decode(scheme::presets()['highcontrast']->to_json(), true);
        $this->assertSame(['#000000', '#ffffff'], [$scheme['bg'], $scheme['text']], self::changed('the colours of highcontrast'));
        // The sample beside the words is in that font.
        $font = 'local_accessibility_readable';
        $this->assertStringContainsString("font-family: $font;", $this->engine_file('styles.css'), self::changed("the font $font"));
        $styles = file_get_contents(dirname(__DIR__, 2) . '/styles.css');
        $this->assertStringContainsString("font-family: $font,", $styles);
    }

    /**
     * The panel has the id the entries link to, and its script opens it for such a link.
     */
    public function test_the_panel_keeps_its_id(): void {
        $id = engine::PANEL_ID;
        $this->assertSame('local-accessibility-panel', $id);
        $this->assertStringContainsString(
            '<div id="' . $id . '"',
            $this->engine_file('templates/panel.mustache'),
            self::changed("the panel's id, $id, in templates/panel.mustache")
        );
        foreach (['amd/src/panel.js', 'amd/build/panel.min.js'] as $path) {
            $script = $this->engine_file($path);
            $this->assertStringContainsString(
                'a[href$="#' . $id . '"]',
                $script,
                self::changed("how a link to #$id opens the panel, in $path")
            );
        }
    }

    /**
     * The events, one case each.
     *
     * @return array List of [the event's name].
     */
    public static function events(): array {
        return ['the panel opened' => [engine::EVENT_OPEN], 'an option changed' => [engine::EVENT_CHANGED]];
    }

    /**
     * The panel's script sends each event on the document, in the source and in the file the browser gets.
     *
     * @param string $event The event's name.
     */
    #[DataProvider('events')]
    public function test_the_script_sends_the_event(string $event): void {
        foreach (['amd/src/panel.js', 'amd/build/panel.min.js'] as $path) {
            $this->assertMatchesRegularExpression(
                '/document\.dispatchEvent\(new CustomEvent\([\'"]' . preg_quote($event, '/') . '[\'"]/',
                $this->engine_file($path),
                self::changed("the event $event, in $path")
            );
        }
    }

    /**
     * The names of the events are written here too, so that a change of the adapter's constant is seen.
     */
    public function test_the_adapter_keeps_the_names_of_the_events(): void {
        $this->assertSame('local_accessibility:open', engine::EVENT_OPEN);
        $this->assertSame('local_accessibility:changed', engine::EVENT_CHANGED);
    }
}
