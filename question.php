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
 * The question about how the pages should look, which auth_loginsteps shows once to somebody who has just created an
 * account.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use auth_loginsteps\output\core_page_shell;
use local_displayoptions\local\access;
use local_displayoptions\local\device;
use local_displayoptions\local\question;
use local_displayoptions\output\question_page;

require_once('../../config.php');

// Not a destination: the one auth_loginsteps keeps for this session stays.
require_login(null, false, null, false);
access::require_own_device();

$next = question::next();
if ($next === null) {
    redirect(new moodle_url('/local/displayoptions/preferences.php'));
}

$url = new moodle_url(question::PAGE);
$title = get_string('questiontitle', 'local_displayoptions');

$PAGE->set_context(context_system::instance());
$PAGE->set_url($url);
$PAGE->set_pagelayout('embedded');
$PAGE->set_cacheable(false);
$PAGE->set_title($title);

if (data_submitted()) {
    require_sesskey();
    // Both buttons send the form, so the log of the web server does not tell one from the other.
    if (!optional_param('skip', false, PARAM_BOOL)) {
        question::save(optional_param_array('was', [], PARAM_ALPHANUMEXT), optional_param_array('on', [], PARAM_ALPHA));
    }
    redirect($next);
}

// This may be the first page after the login, and what was chosen on the form enters the account there. Core's header does
// it too late: the question depends on it.
device::on_page();
$boxes = question::open();
if (!$boxes) {
    redirect($next);
}

// Taken before the header, which would print them above the whole frame.
$notices = \core\notification::fetch();

echo $OUTPUT->header();
$content = $OUTPUT->render(new question_page($boxes, $notices, $url));
$subtitle = get_string('questionsubtitle', 'local_displayoptions');
$frame = (new core_page_shell('displayoptions', $title, $subtitle, 'i/checked', $content))->export_for_template($OUTPUT);
// The green circle of that plugin's own "done" screens.
$frame['shell']['iconok'] = true;
echo $OUTPUT->render_from_template('auth_loginsteps/shell/corepage', $frame);
echo $OUTPUT->footer();
