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

use auth_loginsteps\hook\new_account_step;

/**
 * The question about how the pages should look, on a page of its own right after auth_loginsteps creates an account.
 *
 * Nobody has to answer. A box the person changes becomes an option of the account, as if it had been chosen in the panel,
 * and nothing says that it came from here. The one thing written besides is that the question was shown, before any answer:
 * skipping, continuing with nothing ticked and closing the page leave the same.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class question {
    /** @var string The address of the page. */
    public const PAGE = '/local/displayoptions/question.php';

    /** @var string The type core gives the page, from its address. */
    public const PAGE_TYPE = 'local-displayoptions-question';

    /** @var string The preference that says the question was shown. It has one value, and says nothing about the answer. */
    public const PREFERENCE = 'local_displayoptions_asked';

    /** @var string The setting: nobody is asked. */
    public const OFF = 'off';

    /** @var string The setting: whoever creates an account in auth_loginsteps is asked. */
    public const AFTER_REGISTRATION = 'registration';

    /**
     * Gives auth_loginsteps the page to show a new account, and notes in the session where the person goes from there.
     *
     * It asks each time its own invitation is drawn, so it gets no answer once the question was shown.
     *
     * @param new_account_step $hook The question of auth_loginsteps.
     */
    public static function answer_step(new_account_step $hook): void {
        global $SESSION;
        // A login page takes the page before it for where the person was going. This page would lead back to itself for ever.
        if (str_starts_with((string) ($SESSION->wantsurl ?? ''), (new \moodle_url(self::PAGE))->out(false))) {
            unset($SESSION->wantsurl);
        }
        if (self::was_shown() || !self::boxes()) {
            return;
        }
        $hook->set_step(new \moodle_url(self::PAGE));
        $SESSION->local_displayoptions_next = $hook->get_next_url()->out(false);
    }

    /**
     * Where this session goes after the page.
     *
     * @return \moodle_url|null Null when the page is not for this session: auth_loginsteps did not ask for it here.
     */
    public static function next(): ?\moodle_url {
        global $SESSION;
        $next = $SESSION->local_displayoptions_next ?? null;
        return $next === null ? null : new \moodle_url($next);
    }

    /**
     * The boxes to draw, for a page that is about to be shown: from here on the question counts as shown.
     *
     * Drawn once, the page is drawn again in the same session, since a colour or a profile chosen in the panel loads it
     * again. Before that, somebody who chose something in the panel of the registration is not asked. What the engine took
     * from the device by itself is not such a choice.
     *
     * @return array As {@see engine::boxes()}; empty when there is nothing to ask this person.
     */
    public static function open(): array {
        $boxes = self::boxes();
        if (!$boxes || self::was_shown()) {
            return $boxes;
        }
        if (tab::get() !== null) {
            return [];
        }
        set_user_preference(self::PREFERENCE, 1);
        return $boxes;
    }

    /**
     * Saves the boxes the person changed.
     *
     * @param array $was What the page said each option was: the box's name => the value.
     * @param array $ticked The names of the boxes that are ticked now.
     */
    public static function save(array $was, array $ticked): void {
        if (engine::answer_boxes($was, $ticked)) {
            tab::note_choice();
        }
    }

    /**
     * Whether the current account was shown the question.
     *
     * @return bool
     */
    public static function was_shown(): bool {
        return get_user_preferences(self::PREFERENCE) !== null;
    }

    /**
     * What there is to ask on this site.
     *
     * @return array As {@see engine::boxes()}; empty when the question is off.
     */
    private static function boxes(): array {
        // Any other value is off: the site has to have turned it on.
        return get_config('local_displayoptions', 'question') === self::AFTER_REGISTRATION ? engine::boxes() : [];
    }
}
