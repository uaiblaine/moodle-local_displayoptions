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
 * Upgrades.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrades the plugin.
 *
 * @param int $oldversion The version it comes from.
 * @return bool
 */
function xmldb_local_displayoptions_upgrade(int $oldversion): bool {
    if ($oldversion < 2026122500) {
        if (!get_config('local_displayoptions', 'secret')) {
            set_config('secret', bin2hex(random_bytes(32)), 'local_displayoptions');
        }
        upgrade_plugin_savepoint(true, 2026122500, 'local', 'displayoptions');
    }
    return true;
}
