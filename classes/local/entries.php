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

use auth_loginsteps\hook\band_link;
use theme_dimensions\hook\display_row;

/**
 * Where a page has a way into the options, for people the user menu does not serve.
 *
 * Each entry is a link to the panel, which has to be on the same page. A page has one: in the band of a screen of
 * auth_loginsteps, at the start of the login page, or in the navbar for somebody who is not logged in. On a page that got
 * one, the engine's floating button is hidden (styles.css); on any other it stays, since it is the only way in.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class entries {
    /** @var string The band of a screen of auth_loginsteps. */
    private const BAND = 'band';

    /** @var string The login page of core or of a theme. */
    private const LOGIN = 'login';

    /** @var string The navbar of a page seen without logging in. */
    private const NAVBAR = 'navbar';

    /** @var \WeakMap|null The pages that have an entry: page => one of the constants above. */
    private static ?\WeakMap $pages = null;

    /**
     * Whether a page has an entry.
     *
     * @param \moodle_page $page The page.
     * @return bool
     */
    public static function has(\moodle_page $page): bool {
        return isset(self::$pages[$page]);
    }

    /**
     * Whether a place may have the entry of a page: no other place has it, and the panel is on the page.
     *
     * The answer is the same each time a place asks: a theme may print a part of the page twice, or once to see whether
     * there is anything in it.
     *
     * @param \moodle_page $page The page.
     * @param string $place One of the constants above.
     * @return bool
     */
    private static function is_free(\moodle_page $page, string $place): bool {
        return engine::is_on_page($page) && (self::$pages[$page] ?? $place) === $place;
    }

    /**
     * Notes that the entry of a page is in a place.
     *
     * @param \moodle_page $page The page.
     * @param string $place One of the constants above.
     */
    private static function note(\moodle_page $page, string $place): void {
        self::$pages ??= new \WeakMap();
        self::$pages[$page] = $place;
    }

    /**
     * Gives a place the entry of a page, if it may have it.
     *
     * @param \moodle_page $page The page.
     * @param string $place One of the constants above.
     * @return bool Whether the entry goes there.
     */
    private static function take(\moodle_page $page, string $place): bool {
        if (!self::is_free($page, $place)) {
            return false;
        }
        self::note($page, $place);
        return true;
    }

    /**
     * Whether the login page gets the entry. It does not where the band of auth_loginsteps has it: a theme may draw that
     * band on core's login page.
     *
     * @param \moodle_page $page The page.
     * @return bool
     */
    public static function take_login(\moodle_page $page): bool {
        return $page->pagelayout === 'login' && self::take($page, self::LOGIN);
    }

    /**
     * Whether the navbar gets the entry: for somebody who is not logged in, and for the guest. An account has the user
     * menu there.
     *
     * @param \moodle_page $page The page.
     * @return bool
     */
    public static function take_navbar(\moodle_page $page): bool {
        return (!isloggedin() || isguestuser()) && self::take($page, self::NAVBAR);
    }

    /**
     * Gives the band of a screen of auth_loginsteps its link.
     *
     * @param band_link $hook The question.
     */
    public static function answer_band(band_link $hook): void {
        global $PAGE;
        if (!self::is_free($PAGE, self::BAND)) {
            return;
        }
        $hook->set_link(engine::PANEL_ID, get_string('entry', 'local_displayoptions'));
        // The band refuses words that are too long, which the site's own translation may be.
        if (($hook->get_link()['target'] ?? '') === engine::PANEL_ID) {
            self::note($PAGE, self::BAND);
        }
    }

    /**
     * Gives the profile layer of theme_dimensions its row, with how many options are on.
     *
     * @param display_row $hook The question.
     */
    public static function answer_row(display_row $hook): void {
        global $PAGE;
        if (!engine::is_on_page($PAGE)) {
            return;
        }
        $count = engine::count_on();
        $hook->set_row(engine::PANEL_ID, get_string('preferencespage', 'local_displayoptions'), match ($count) {
            0 => '',
            1 => get_string('rowone', 'local_displayoptions'),
            default => get_string('rowmany', 'local_displayoptions', $count),
        });
    }
}
