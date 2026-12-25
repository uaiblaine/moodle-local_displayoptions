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
 * The page under Preferences: which options are on, the way to change them, and what is kept.
 *
 * It is always about the session's own account, so it takes no user id.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_displayoptions\local\access;
use local_displayoptions\local\device;
use local_displayoptions\local\engine;
use local_displayoptions\local\tab;
use local_displayoptions\output\preferences_page;

require_once('../../config.php');

require_login(null, false);
access::require_allowed();

$url = new moodle_url('/local/displayoptions/preferences.php');
$title = get_string('preferencespage', 'local_displayoptions');

$PAGE->set_context(context_user::instance($USER->id));
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$PAGE->add_body_class('limitedwidth');
$PAGE->set_title($title);
$PAGE->set_heading(fullname($USER, true));
$PAGE->navbar->includesettingsbase = true;

$action = data_submitted() ? optional_param('action', '', PARAM_ALPHA) : '';
if ($action !== '') {
    require_sesskey();
    if (in_array($action, ['keep', 'forget'], true)) {
        access::require_own_device();
    }
    $done = match ($action) {
        'turnalloff' => engine::turn_all_off() ? get_string('turnedoff', 'local_displayoptions') : '',
        'keep' => device::keep() ? get_string('keptnow', 'local_displayoptions') : '',
        'forget' => device::forget() ? get_string('forgotten', 'local_displayoptions') : '',
        'showtab' => tab::show() ? get_string('tabshown', 'local_displayoptions') : '',
        'deleteall' => in_array(true, [engine::turn_all_off(), device::forget(), tab::forget()], true)
            ? get_string('deletedall', 'local_displayoptions') : '',
        default => '',
    };
    if ($done !== '') {
        \core\notification::success($done);
        redirect($url);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo $OUTPUT->render(new preferences_page($url));
echo $OUTPUT->footer();
