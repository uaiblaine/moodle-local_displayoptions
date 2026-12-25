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
 * Who may see and change display options on the page in Preferences: the person they belong to.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /**
     * Whether this session may manage the options of its own account.
     *
     * An account is needed, so not a visitor nor the guest. The right to edit one's profile is not asked for: a site
     * that takes it away keeps names and addresses in order, and how a page is shown is neither.
     *
     * In a session opened with "Log in as", the answer is the one core's preference pages give: yes when it covers
     * the whole site, no when it is confined to a course, where has_capability() is false for anything outside.
     *
     * @return bool
     */
    public static function is_allowed(): bool {
        global $USER;
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        return empty($USER->loginascontext)
            || $USER->loginascontext->is_parent_of(\context_system::instance(), true);
    }

    /**
     * Whether what this browser keeps may be read and changed in the name of the session's account.
     *
     * A session opened with "Log in as", of any kind, belongs to somebody whose device this is not.
     *
     * @return bool
     */
    public static function is_own_device(): bool {
        return self::is_allowed() && !\core\session\manager::is_loggedinas();
    }

    /**
     * Stops a request that may not manage display options.
     *
     * @throws \moodle_exception When {@see self::is_allowed()} says no.
     */
    public static function require_allowed(): void {
        if (self::is_allowed()) {
            return;
        }
        if (isguestuser()) {
            throw new \moodle_exception('guestsarenotallowed');
        }
        throw new \moodle_exception('nopermissions', '', '', get_string('preferencespage', 'local_displayoptions'));
    }

    /**
     * Stops a request that may not change what this device keeps.
     *
     * @throws \moodle_exception When {@see self::is_own_device()} says no.
     */
    public static function require_own_device(): void {
        self::require_allowed();
        if (!self::is_own_device()) {
            throw new \moodle_exception('nopermissions', '', '', get_string('preferencespage', 'local_displayoptions'));
        }
    }
}
