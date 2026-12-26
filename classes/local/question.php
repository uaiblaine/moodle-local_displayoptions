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
use core\clock;
use core\di;

/**
 * The question about how the pages should look, asked once: on a page of its own right after auth_loginsteps creates an
 * account, or as a notice on the first page of a visit for everybody that page does not reach.
 *
 * Nobody has to answer. A box the person changes becomes an option of the account, as if it had been chosen in the panel,
 * and nothing says that it came from here. The one thing written besides is that the question was shown, before any answer:
 * skipping, continuing with nothing ticked and closing the page leave the same, and so does the notice.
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

    /** @var string The setting: those, and on the first page the accounts created since it was chosen. */
    public const NEW_ACCOUNTS = 'newaccounts';

    /** @var string The setting: those, and on the first page everybody. */
    public const EVERYBODY = 'everybody';

    /**
     * @var string The setting that keeps when {@see self::NEW_ACCOUNTS} was chosen. Without it nobody counts as new.
     */
    private const SINCE = 'questionsince';

    /** @var array The types of the pages where a visit starts, besides the main page of a course. */
    private const FIRST_PAGES = ['my-index', 'site-index', 'course-index-category'];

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
     * again. Before that, somebody who chose something in the panel of the registration is not asked.
     *
     * @return array As {@see engine::boxes()}; empty when there is nothing to ask this person.
     */
    public static function open(): array {
        $boxes = self::boxes();
        if (!$boxes || self::was_shown()) {
            return $boxes;
        }
        if (self::has_found_the_options()) {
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
     * Whether a page shows the question as a notice to the current account.
     *
     * The page's script writes {@see self::PREFERENCE} once the notice has been there for a moment: somebody who leaves
     * before that has not seen it, and gets it on the next page. The news that a login copied some options goes first.
     *
     * @param \moodle_page $page The page.
     * @return bool
     */
    public static function is_due_on(\moodle_page $page): bool {
        global $SESSION;
        return self::is_a_first_page($page)
            && device::has_account()
            && !self::was_shown()
            && self::is_for_this_account()
            && !\core_useragent::is_moodle_app()
            && empty($SESSION->local_displayoptions_tell)
            && self::boxes()
            && !self::has_found_the_options();
    }

    /**
     * Whether a visit starts on a page: the Dashboard, My courses, the home page, a category or the main page of a course.
     *
     * @param \moodle_page $page The page.
     * @return bool
     */
    private static function is_a_first_page(\moodle_page $page): bool {
        $type = $page->pagetype;
        return in_array($type, self::FIRST_PAGES, true)
            || (str_starts_with($type, 'course-view-') && !str_starts_with($type, 'course-view-section-'));
    }

    /**
     * Whether the site asks the current account on its first page.
     *
     * @return bool
     */
    private static function is_for_this_account(): bool {
        global $USER;
        $since = (int) get_config('local_displayoptions', self::SINCE);
        return match (get_config('local_displayoptions', 'question')) {
            self::EVERYBODY => true,
            self::NEW_ACCOUNTS => $since > 0 && $USER->timecreated >= $since,
            default => false,
        };
    }

    /**
     * Notes the moment from which accounts are new, when the administrator chooses that value, and forgets it with any
     * other: an old one would make new the accounts of a time when nobody was to be asked.
     */
    public static function setting_changed(): void {
        if (get_config('local_displayoptions', 'question') === self::NEW_ACCOUNTS) {
            set_config(self::SINCE, di::get(clock::class)->time(), 'local_displayoptions');
        } else {
            unset_config(self::SINCE, 'local_displayoptions');
        }
    }

    /**
     * Whether the current account has found the options by itself: it opened the panel, or has something of its own from
     * before this plugin. What the engine took from the device by itself is not that.
     *
     * @return bool
     */
    private static function has_found_the_options(): bool {
        return tab::get() !== null || engine::has_own_choice();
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
        $on = [self::AFTER_REGISTRATION, self::NEW_ACCOUNTS, self::EVERYBODY];
        return in_array(get_config('local_displayoptions', 'question'), $on, true) ? engine::boxes() : [];
    }
}
