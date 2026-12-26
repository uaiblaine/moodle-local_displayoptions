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

/**
 * Callbacks that core calls by name.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_displayoptions\hook_callbacks;
use local_displayoptions\local\access;
use local_displayoptions\local\question;
use local_displayoptions\local\tab;

/**
 * Adds the page to Preferences, under "User account".
 *
 * Core calls this for whoever's preferences are on the page, an administrator looking at somebody else's included.
 *
 * @param navigation_node $usersetting The "Preferences" node.
 * @param stdClass $user The account the preferences belong to.
 * @param context_user $usercontext The context of that account.
 * @param stdClass $course The current course.
 * @param context_course $coursecontext The context of the course.
 */
function local_displayoptions_extend_navigation_user_settings(
    navigation_node $usersetting,
    stdClass $user,
    context_user $usercontext,
    stdClass $course,
    context_course $coursecontext
): void {
    global $USER;

    if ((int) $user->id !== (int) $USER->id || !access::is_allowed()) {
        return;
    }
    $useraccount = $usersetting->get('useraccount');
    if ($useraccount) {
        $useraccount->add(
            get_string('preferencespage', 'local_displayoptions'),
            new moodle_url('/local/displayoptions/preferences.php'),
            navigation_node::TYPE_SETTING,
            null,
            'local_displayoptions'
        );
    }
}

/**
 * Adds the entry to the navbar, beside "Log in", for somebody who is not logged in.
 *
 * @param renderer_base $renderer The renderer of the page.
 * @return string HTML; empty for an account.
 */
function local_displayoptions_render_navbar_output(renderer_base $renderer): string {
    return hook_callbacks::navbar($renderer);
}

/**
 * The preferences a page may change through core's own service: where the tab is, and that the question was shown, each by
 * its own account only.
 *
 * @return array
 */
function local_displayoptions_user_preferences(): array {
    $isown = fn($user) => (int) $user->id === (int) $GLOBALS['USER']->id && access::is_own_device();
    return [
        tab::PREFERENCE => [
            'type' => PARAM_ALPHANUMEXT,
            'null' => NULL_NOT_ALLOWED,
            'default' => tab::FIRST_PLACE,
            'cleancallback' => fn($value) => tab::clean($value),
            'permissioncallback' => $isown,
        ],
        question::PREFERENCE => [
            'type' => PARAM_INT,
            'null' => NULL_NOT_ALLOWED,
            'default' => 1,
            // One value for everybody, whatever is sent.
            'cleancallback' => fn() => 1,
            'permissioncallback' => $isown,
        ],
    ];
}
