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

use local_accessibility\feature\base;
use local_accessibility\feature\registry;
use local_accessibility\preferences;

/**
 * The adapter to the plugin that draws and stores the options, local_accessibility ("the engine").
 *
 * No other class names the engine. What is taken from it is listed in {@see self::CONTRACT} and held by
 * tests/local/engine_contract_test.php against the installed version.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class engine {
    /** @var string The id of the engine's panel: a link to it on the same page opens the panel. */
    public const PANEL_ID = 'local-accessibility-panel';

    /** @var string The event the panel sends on the document when it opens. */
    public const EVENT_OPEN = 'local_accessibility:open';

    /**
     * @var string The event the panel sends on the document when an option changes. A ready-made colour scheme, a
     *     profile and "Reset all" reload the page instead of sending it.
     */
    public const EVENT_CHANGED = 'local_accessibility:changed';

    /** @var string The engine's component. */
    private const COMPONENT = 'local_accessibility';

    /** @var array The members of the engine this class calls, by class. */
    private const CONTRACT = [
        preferences::class => ['enabled_ids', 'get', 'reset', 'site_default'],
        registry::class => ['get', 'tiles'],
        base::class => ['label', 'value_label'],
    ];

    /**
     * The members in a contract that the code on this site does not have.
     *
     * @param array $contract Class name => method names.
     * @return array The missing ones, as class::method().
     */
    public static function missing_members(array $contract = self::CONTRACT): array {
        $missing = [];
        foreach ($contract as $class => $methods) {
            foreach ($methods as $method) {
                if (!method_exists($class, $method)) {
                    $missing[] = "$class::$method()";
                }
            }
        }
        return $missing;
    }

    /**
     * Whether there is an engine here: installed, known to this class, not switched off, with something to offer.
     *
     * The first conditions are the engine's own for doing nothing on any page.
     *
     * @param array $contract What the engine must have; only tests pass another one.
     * @return bool
     */
    public static function is_available(array $contract = self::CONTRACT): bool {
        global $CFG;
        if (!empty($CFG->local_accessibility_disabled) || !empty($CFG->upgraderunning) || during_initial_install()) {
            return false;
        }
        return get_config(self::COMPONENT, 'version')
            && !self::missing_members($contract)
            && preferences::enabled_ids();
    }

    /**
     * The options that are on for the current user, in the order the site shows them.
     *
     * An option is on when its value is not the site's default, which is nobody's choice. One the administrator locked
     * is never on: the engine answers the site's default for it, whatever the person had chosen.
     *
     * One tile of the panel is one option. Spacing is three features on one tile, with one lock: whoever opens it and
     * widens the lines and the words did one thing, and a count that said two would not match what they see there. Its
     * value names each one that is on.
     *
     * @return array List of ['id' => string, 'label' => string, 'value' => string], texts plain; empty without an engine.
     */
    public static function options_on(): array {
        if (!self::is_available()) {
            return [];
        }
        $on = array_filter(
            preferences::enabled_ids(),
            fn($id) => preferences::get($id) !== preferences::site_default($id)
        );
        $options = [];
        foreach (registry::tiles($on) as $tile => $features) {
            $isspacing = $tile === 'spacing';
            $options[] = [
                'id' => $tile,
                'label' => $isspacing ? get_string('feature_spacing', self::COMPONENT) : registry::get($features[0])->label(),
                'value' => $isspacing ? self::spacing_value($features) : self::value($features[0]),
            ];
        }
        return $options;
    }

    /**
     * How many options are on for the current user, as {@see self::options_on()} counts them.
     *
     * @return int
     */
    public static function count_on(): int {
        return count(self::options_on());
    }

    /**
     * Turns off every option of the current user, with the engine's own reset.
     *
     * The colours a person made go too, and so do choices the site has since locked or disabled.
     *
     * @return bool False, with nothing changed, without an engine or without an account.
     */
    public static function turn_all_off(): bool {
        // The engine's reset returns in silence for a visitor, whose choices are in a cookie.
        if (!isloggedin() || isguestuser() || !self::is_available()) {
            return false;
        }
        preferences::reset();
        return true;
    }

    /**
     * The current user's value of a feature, in the engine's words.
     *
     * @param string $feature The feature's id.
     * @return string
     */
    private static function value(string $feature): string {
        return registry::get($feature)->value_label(preferences::get($feature));
    }

    /**
     * The value of the Spacing option, spelled as the engine's tile spells it: "Line 1.8 · Word 0.16".
     *
     * @param array $features The spacing features that are on.
     * @return string
     */
    private static function spacing_value(array $features): string {
        $parts = array_map(fn($feature) => match ($feature) {
            'lineheight' => get_string('spacing_line', self::COMPONENT, self::value($feature)),
            'letterspacing' => get_string('spacing_letter', self::COMPONENT, self::value($feature)),
            'wordspacing' => get_string('spacing_word', self::COMPONENT, self::value($feature)),
            default => self::value($feature),
        }, $features);
        return implode(' · ', $parts);
    }
}
