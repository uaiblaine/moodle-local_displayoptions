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
 * The plugin's settings.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_displayoptions\local\question;

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_displayoptions', new lang_string('pluginname', 'local_displayoptions'));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        $setting = new admin_setting_configselect(
            'local_displayoptions/question',
            new lang_string('question', 'local_displayoptions'),
            new lang_string('question_desc', 'local_displayoptions'),
            question::OFF,
            [
                question::OFF => new lang_string('questionoff', 'local_displayoptions'),
                question::AFTER_REGISTRATION => new lang_string('questionafterregistration', 'local_displayoptions'),
                question::NEW_ACCOUNTS => new lang_string('questionnewaccounts', 'local_displayoptions'),
                question::EVERYBODY => new lang_string('questioneverybody', 'local_displayoptions'),
            ]
        );
        $setting->set_updatedcallback([question::class, 'setting_changed']);
        $settings->add($setting);
    }
}
