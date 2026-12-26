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

    /** @var string The cookie where the engine keeps the options of somebody who is not logged in. */
    public const COOKIE = 'local_accessibility';

    /**
     * @var array What the panel's script chooses by itself on a first visit, when the device asks for less motion or
     *     more contrast: feature => value.
     */
    public const ADOPTS = ['motion' => 'on', 'colour' => 'highcontrast'];

    /**
     * @var array What the question after a registration offers, one option each: the box's name => the feature and the
     *     value it stands for.
     */
    public const BOXES = [
        'largertext' => ['size', '130'],
        'highcontrast' => ['colour', 'highcontrast'],
        'clearerletters' => ['font', 'readable'],
        'lessmovement' => ['motion', 'on'],
    ];

    /** @var string The engine's component. */
    private const COMPONENT = 'local_accessibility';

    /** @var array The members of the engine this class calls, by class. */
    private const CONTRACT = [
        preferences::class => [
            'custom_scheme', 'enabled_ids', 'get', 'is_locked', 'reset', 'set', 'set_custom_scheme', 'site_default',
        ],
        registry::class => ['get', 'tiles'],
        base::class => ['label', 'validate', 'value_label'],
        scheme::class => ['from_json', 'to_json'],
        hook_callbacks::class => ['before_http_headers', 'footer', 'head', 'html_attributes', 'is_suppressed'],
    ];

    /** @var int The longest cookie the engine reads, in characters; it takes a longer one for none. */
    private const COOKIE_MAX = 2000;

    /** @var string The preference where the engine keeps the colours a person made. */
    private const OWN_COLOURS = 'local_accessibility_colourcustom';

    /** @var string The preference of core's own Light and Dark, which the engine clears when a colour is chosen. */
    private const COLOUR_MODE = 'theme_boost_colourmode';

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
     * Whether the engine's panel is on a page: drawn by the engine itself, or by {@see login_screens}.
     *
     * @param \moodle_page $page The page.
     * @return bool
     */
    public static function is_on_page(\moodle_page $page): bool {
        return self::is_available() && (!hook_callbacks::is_suppressed($page) || login_screens::has($page));
    }

    /**
     * Has the engine do its part of a page that it leaves alone because of its layout.
     *
     * The engine's own callback runs with another layout on the page, for that moment. What it draws is then what it
     * draws everywhere, and nothing of it is repeated here.
     *
     * @param \moodle_page $page The page.
     * @param object $hook One of the hooks the engine listens to; it does nothing for another one.
     */
    public static function draw(\moodle_page $page, object $hook): void {
        // On a page the engine serves by itself this would draw everything twice.
        if (!self::is_available() || !hook_callbacks::is_suppressed($page)) {
            return;
        }
        $layout = $page->pagelayout;
        $page->set_pagelayout('login');
        try {
            match (true) {
                $hook instanceof before_html_attributes => hook_callbacks::html_attributes($hook),
                $hook instanceof before_http_headers => hook_callbacks::before_http_headers($hook),
                $hook instanceof before_standard_head_html_generation => hook_callbacks::head($hook),
                $hook instanceof before_footer_html_generation => hook_callbacks::footer($hook),
                default => null,
            };
        } finally {
            $page->set_pagelayout($layout);
        }
    }

    /**
     * The options a person may change on this site, each with its value for somebody who chose nothing.
     *
     * @return array Feature id => the site's default. A feature that is switched off or locked is not there.
     */
    public static function changeable(): array {
        $defaults = [];
        foreach (preferences::enabled_ids() as $id) {
            if (!preferences::is_locked($id)) {
                $defaults[$id] = preferences::site_default($id);
            }
        }
        return $defaults;
    }

    /**
     * The boxes this site can offer the current user, each with what its option is now.
     *
     * One is left out when the person may not change its option, when the site does not have the value, and when the site's
     * default does what the box says already.
     *
     * @return array The box's name => 'value', the option's, and 'isticked'; empty without an engine.
     */
    public static function boxes(): array {
        $boxes = [];
        $defaults = self::is_available() ? self::changeable() : [];
        foreach (self::BOXES as $name => [$id, $value]) {
            if (
                isset($defaults[$id])
                && registry::get($id)->validate($value)
                && !self::is_box_on($name, $defaults[$id])
            ) {
                $now = preferences::get($id);
                $boxes[$name] = ['value' => $now, 'isticked' => self::is_box_on($name, $now)];
            }
        }
        return $boxes;
    }

    /**
     * Whether a value of an option is what a box stands for. Text that is larger still counts as larger text.
     *
     * @param string $name The box's name.
     * @param string $value The option's value.
     * @return bool
     */
    private static function is_box_on(string $name, string $value): bool {
        [$id, $wanted] = self::BOXES[$name];
        return $id === 'size' ? (int) $value >= (int) $wanted : $value === $wanted;
    }

    /**
     * Writes into the current account the boxes that a person changed.
     *
     * A box is changed when it is not as the page drew it. An option that is no longer what the page said was changed
     * meanwhile in the panel, and stays.
     *
     * @param array $was What the page said each option was: the box's name => the value.
     * @param array $ticked The names of the boxes that are ticked now.
     * @return bool Whether anything was written.
     */
    public static function answer_boxes(array $was, array $ticked): bool {
        $choice = [];
        foreach (self::boxes() as $name => $box) {
            $isticked = in_array($name, $ticked, true);
            if (($was[$name] ?? null) !== $box['value'] || $isticked === $box['isticked']) {
                continue;
            }
            [$id, $value] = self::BOXES[$name];
            $choice[$id] = $isticked ? $value : preferences::site_default($id);
        }
        return $choice && self::save_choice($choice)['choice'];
    }

    /**
     * Which option each feature is part of, as {@see self::options_on()} counts them.
     *
     * @return array Feature id => option id, for the features of {@see self::changeable()}.
     */
    public static function option_of_each(): array {
        $options = [];
        foreach (registry::tiles(array_keys(self::changeable())) as $tile => $features) {
            $options += array_fill_keys($features, $tile);
        }
        return $options;
    }

    /**
     * The options in the engine's cookie, as far as they can be believed.
     *
     * The cookie is written by whoever holds the device. Only a feature a person may change here is taken, with one
     * value the engine accepts for it; the rest is left out in silence. A value that is the site's default is nobody's
     * choice, so it is left out too.
     *
     * @param string|null $cookie The cookie, decoded once; null when there is none.
     * @return array|null A choice: feature id => value, and 'custom' => the colours a person made when 'colour' is
     *     'custom'. Null when there is no cookie the engine would read.
     */
    public static function choice_in_cookie(?string $cookie): ?array {
        $data = $cookie !== null && strlen($cookie) <= self::COOKIE_MAX ? json_decode($cookie, true) : null;
        if (!is_array($data)) {
            return null;
        }
        $choice = [];
        foreach (self::changeable() as $id => $default) {
            $value = $data[$id] ?? null;
            if (is_string($value) && $value !== $default && registry::get($id)->validate($value)) {
                $choice[$id] = $value;
            }
        }
        return self::with_colours($choice, is_array($data['custom'] ?? null) ? self::scheme($data['custom']) : null);
    }

    /**
     * The colours a person made that are in the engine's cookie, in use or not.
     *
     * @param string|null $cookie The cookie, as in {@see self::choice_in_cookie()}.
     * @return array 'custom' => the colours; empty when there are none.
     */
    public static function colours_in_cookie(?string $cookie): array {
        $data = $cookie !== null && strlen($cookie) <= self::COOKIE_MAX ? json_decode($cookie, true) : null;
        $scheme = is_array($data) && is_array($data['custom'] ?? null) ? self::scheme($data['custom']) : null;
        return array_diff_key(self::with_colours(['colour' => 'custom'], $scheme), ['colour' => true]);
    }

    /**
     * The options that are on in the current account, in the form of {@see self::choice_in_cookie()}.
     *
     * @return array
     */
    public static function choice_in_account(): array {
        $choice = [];
        foreach (self::changeable() as $id => $default) {
            $value = preferences::get($id);
            if ($value !== $default) {
                $choice[$id] = $value;
            }
        }
        return self::with_colours($choice, preferences::custom_scheme());
    }

    /**
     * Whether the current account has options of its own: one that is on, or colours the person made.
     *
     * @return bool
     */
    public static function account_has_options(): bool {
        return self::count_on() > 0 || preferences::custom_scheme() !== null;
    }

    /**
     * Whether the current account has something the engine did not take from the device by itself: another option, or
     * colours the person made, in use or not.
     *
     * @return bool
     */
    public static function has_own_choice(): bool {
        if (preferences::custom_scheme() !== null) {
            return true;
        }
        return (bool) array_diff_assoc(self::choice_in_account(), self::ADOPTS);
    }

    /**
     * Writes a choice into the current account, through the engine and its refusals.
     *
     * @param array $choice A choice in the form of {@see self::choice_in_cookie()}; a site's default turns an option off.
     * @return array What was written: 'choice', and 'mode', the Light or Dark of core that a colour replaced.
     */
    public static function save_choice(array $choice): array {
        $mode = get_user_preferences(self::COLOUR_MODE);
        foreach ($choice as $id => $value) {
            if ($id === 'custom') {
                continue;
            }
            try {
                if ($id === 'colour' && $value === 'custom') {
                    preferences::set_custom_scheme(self::scheme($choice['custom']));
                } else {
                    preferences::set($id, $value);
                }
            } catch (\moodle_exception) {
                // The administrator locked it after the cookie was read: one refused option does not stop the others.
                unset($choice[$id]);
            }
        }
        return ['choice' => self::with_colours($choice, preferences::custom_scheme()), 'mode' => $mode];
    }

    /**
     * Takes out of the current account what {@see self::save_choice()} wrote, except what was changed since.
     *
     * @param array $saved What that method returned.
     */
    public static function take_back(array $saved): void {
        $now = self::choice_in_account();
        foreach ($saved['choice'] as $id => $value) {
            if ($id === 'custom' || ($now[$id] ?? null) !== $value) {
                continue;
            }
            if ($id !== 'colour') {
                preferences::set($id, preferences::site_default($id));
                continue;
            }
            if ($value === 'custom') {
                if ($now['custom'] !== $saved['choice']['custom']) {
                    continue;
                }
                // The engine removes these colours only in a reset, which would take the other options too.
                unset_user_preference(self::OWN_COLOURS);
            }
            preferences::set($id, preferences::site_default($id));
            if ($saved['mode'] !== null) {
                set_user_preference(self::COLOUR_MODE, $saved['mode']);
            }
        }
    }

    /**
     * A choice with the colours a person made beside 'custom', or without 'custom' when there are none.
     *
     * @param array $choice Feature id => value.
     * @param scheme|null $scheme The colours.
     * @return array
     */
    private static function with_colours(array $choice, ?scheme $scheme): array {
        unset($choice['custom']);
        if (($choice['colour'] ?? null) !== 'custom') {
            return $choice;
        }
        if ($scheme === null) {
            unset($choice['colour']);
            return $choice;
        }
        $colours = json_decode($scheme->to_json(), true);
        unset($colours['v']);
        return $choice + ['custom' => $colours];
    }

    /**
     * The colours a person made, read as the engine reads them from its cookie.
     *
     * @param array $colours The page, the text and the link, and whether they are exact.
     * @return scheme|null Null when the engine refuses them.
     */
    private static function scheme(array $colours): ?scheme {
        return scheme::from_json((string) json_encode(['v' => 1] + $colours));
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
