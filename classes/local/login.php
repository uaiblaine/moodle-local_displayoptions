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
 * Carries the options chosen before a login into the account that logged in, once, and takes them back.
 *
 * The login only marks the session. The rest waits for the first page after it, because the request that ends a login
 * may come from another site, without our cookies, and because tool_mfa may still ask for a second factor.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class login {
    /**
     * Notes that somebody has just logged in with this browser.
     *
     * The app opens a page with a key instead of a login, and that carries nothing. A web service has no such event.
     */
    public static function finished(): void {
        global $SCRIPT, $SESSION;
        $isapp = $SCRIPT === '/admin/tool/mobile/autologin.php' || \core_useragent::is_moodle_app();
        if (!isguestuser() && !$isapp) {
            $SESSION->local_displayoptions_login = true;
        }
    }

    /**
     * Whether a login finished and no page has been shown since. Answers yes once.
     *
     * @return bool
     */
    public static function take_finished(): bool {
        global $SESSION;
        $finished = !empty($SESSION->local_displayoptions_login);
        unset($SESSION->local_displayoptions_login);
        return $finished;
    }

    /**
     * Copies a choice into the account, unless it has options: then those win and nothing is written.
     *
     * @param array $choice What was changed in this visit, from {@see engine::choice_in_cookie()}.
     * @param bool $ischosen Whether the person changed any of it in the panel; the engine adopts some by itself.
     */
    public static function copy(array $choice, bool $ischosen): void {
        global $SESSION;
        if (!$choice || engine::account_has_options()) {
            return;
        }
        $saved = engine::save_choice($choice);
        if ($saved['choice']) {
            $SESSION->local_displayoptions_copied = $saved;
            $SESSION->local_displayoptions_tell = true;
            if ($ischosen) {
                tab::note_choice();
            }
        }
    }

    /**
     * Whether the person still has to be told about the copy. Answers yes once.
     *
     * @return bool
     */
    public static function take_notice(): bool {
        global $SESSION;
        $tell = !empty($SESSION->local_displayoptions_tell);
        unset($SESSION->local_displayoptions_tell);
        return $tell;
    }

    /**
     * Takes the copy out of the account, except what was changed since.
     *
     * @return bool Whether there was a copy to take back in this session.
     */
    public static function undo(): bool {
        global $SESSION;
        $saved = $SESSION->local_displayoptions_copied ?? null;
        unset($SESSION->local_displayoptions_copied);
        if (!$saved || !engine::is_available()) {
            return false;
        }
        engine::take_back($saved);
        return true;
    }
}
