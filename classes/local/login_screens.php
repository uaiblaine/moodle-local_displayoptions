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

/**
 * The panel on the screens of auth_loginsteps, and on this plugin's own page in the same frame, where the engine does
 * nothing by itself.
 *
 * Those screens have the layout "embedded", which the engine leaves alone because activities are framed on it. Until it
 * lets a page ask for its panel, this class has it drawn there. On that day tests/local/engine_contract_test.php fails,
 * and this class goes, with {@see engine::draw()} and the callbacks that lead here.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class login_screens {
    /** @var string The layout the engine leaves alone, and these screens have. */
    private const LAYOUT = 'embedded';

    /** @var string How the page type of each of these screens starts: core makes it from the address. */
    private const PAGES = 'auth-loginsteps-';

    /**
     * Whether a page is one of these screens.
     *
     * @param \moodle_page $page The page.
     * @return bool
     */
    public static function has(\moodle_page $page): bool {
        global $SESSION;
        return $page->pagelayout === self::LAYOUT
            && (str_starts_with($page->pagetype, self::PAGES) || $page->pagetype === question::PAGE_TYPE)
            // A course opened inside another system: the session gives every page this layout, and engine::draw() could
            // not lend it another one.
            && empty($SESSION->forcepagelayout);
    }

    /**
     * Has the engine do its part of a page, on one of these screens.
     *
     * @param object $hook A hook of the page that the engine listens to.
     */
    public static function draw(object $hook): void {
        $page = $hook->renderer->get_page();
        if (self::has($page)) {
            engine::draw($page, $hook);
        }
    }
}
