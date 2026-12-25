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

namespace local_displayoptions\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

/**
 * The plugin keeps nothing about a person on the server: what it keeps is in cookies of that person's browser.
 *
 * The options themselves belong to the plugin that provides them, which declares and exports them.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describes the cookies.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        // Core has no type for a cookie; a place outside the site's own storage is the closest.
        return $collection->add_external_location_link('browser', [
            'kept' => 'privacy:metadata:cookie:kept',
            'options' => 'privacy:metadata:cookie:options',
            'visit' => 'privacy:metadata:cookie:visit',
        ], 'privacy:metadata:cookie');
    }

    /**
     * No context holds data of a person.
     *
     * @param int $userid The person.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        return new contextlist();
    }

    /**
     * No context holds data of a person.
     *
     * @param userlist $userlist The list to add to.
     */
    public static function get_users_in_context(userlist $userlist): void {
    }

    /**
     * Nothing to export.
     *
     * @param approved_contextlist $contextlist The contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
    }

    /**
     * Nothing to delete.
     *
     * @param \context $context The context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
    }

    /**
     * Nothing to delete.
     *
     * @param approved_contextlist $contextlist The contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
    }

    /**
     * Nothing to delete.
     *
     * @param approved_userlist $userlist The people.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
    }
}
