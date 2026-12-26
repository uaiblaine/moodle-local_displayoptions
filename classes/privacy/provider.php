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
use core_privacy\local\request\writer;
use local_displayoptions\local\question;
use local_displayoptions\local\tab;

/**
 * What the plugin keeps about a person: on the server, where the button on the edge of the page is; in their browser,
 * cookies.
 *
 * The options themselves belong to the plugin that provides them, which declares and exports them.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describes the preferences and the cookies.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(tab::PREFERENCE, 'privacy:metadata:preference:tab');
        $collection->add_user_preference(question::PREFERENCE, 'privacy:metadata:preference:asked');
        // Core has no type for a cookie; a place outside the site's own storage is the closest.
        return $collection->add_external_location_link('browser', [
            'kept' => 'privacy:metadata:cookie:kept',
            'options' => 'privacy:metadata:cookie:options',
            'visit' => 'privacy:metadata:cookie:visit',
        ], 'privacy:metadata:cookie');
    }

    /**
     * Exports the preferences. Core deletes them with the account.
     *
     * @param int $userid The person.
     */
    public static function export_user_preferences(int $userid): void {
        $descriptions = [
            tab::PREFERENCE => get_string('privacy:metadata:preference:tab', 'local_displayoptions'),
            question::PREFERENCE => get_string('privacy:metadata:preference:asked', 'local_displayoptions'),
        ];
        foreach ($descriptions as $name => $description) {
            $value = get_user_preferences($name, null, $userid);
            if ($value !== null) {
                writer::export_user_preference('local_displayoptions', $name, $value, $description);
            }
        }
    }
}
