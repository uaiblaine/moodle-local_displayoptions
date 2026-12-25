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

namespace local_displayoptions;

use core\event\user_loggedin;
use core\event\user_loggedout;
use local_displayoptions\local\device;
use local_displayoptions\local\login;

/**
 * The login and the logout.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Somebody logged in: the next page completes it.
     *
     * @param user_loggedin $event The event.
     */
    public static function user_loggedin(user_loggedin $event): void {
        login::finished();
    }

    /**
     * Somebody is logging out. Core sends the event while the session is still theirs.
     *
     * @param user_loggedout $event The event.
     */
    public static function user_loggedout(user_loggedout $event): void {
        device::on_logout();
    }
}
