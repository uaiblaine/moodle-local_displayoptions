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

namespace local_displayoptions\external;

use core_external\external_api;
use local_accessibility\preferences;
use local_displayoptions\local\engine;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * "Turn all off" in the menu of the button on the edge of the page.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(turn_all_off::class)]
final class turn_all_off_test extends \advanced_testcase {
    /**
     * Calls the service as a page does.
     *
     * @return array Core's answer.
     */
    private function turn_all_off(): array {
        $_POST['sesskey'] = sesskey();
        return external_api::call_external_function('local_displayoptions_turn_all_off', []);
    }

    /**
     * Everything is off, and the next page says so.
     */
    public function test_everything_is_off(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        preferences::set('size', '150');
        preferences::set('align', 'left');
        $this->assertSame(['turnedoff' => true], $this->turn_all_off()['data']);
        $this->assertSame([], engine::choice_in_account());
        $notices = \core\notification::fetch();
        $this->assertCount(1, $notices);
        $this->assertSame(
            'All options were turned off',
            $notices[0]->export_for_template(new \core_renderer(new \moodle_page(), RENDERER_TARGET_GENERAL))['message']
        );
    }

    /**
     * A borrowed session, the guest and a visitor turn nothing off; the account itself does.
     */
    public function test_only_the_account_itself(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        preferences::set('size', '150');
        $this->setAdminUser();
        \core\session\manager::loginas($user->id, \context_system::instance());
        $this->assertSame('nopermissions', $this->turn_all_off()['exception']->errorcode);
        $this->setGuestUser();
        $this->assertSame('guestsarenotallowed', $this->turn_all_off()['exception']->errorcode);
        $this->setUser(null);
        $this->assertTrue($this->turn_all_off()['error']);
        $this->assertSame('150', get_user_preferences('local_accessibility_size', null, $user->id));

        $this->setUser($user);
        $this->assertSame(['turnedoff' => true], $this->turn_all_off()['data']);
        $this->assertNull(get_user_preferences('local_accessibility_size', null, $user->id));
    }
}
