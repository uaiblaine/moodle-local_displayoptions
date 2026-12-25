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
use local_displayoptions\local\device;
use local_displayoptions\tests\browser;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * "Keep", answered by somebody who is logged in.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(keep_on_device::class)]
final class keep_on_device_test extends \advanced_testcase {
    /** @var array Core's cookies before the test. */
    private array $before;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->before = $_COOKIE;
    }

    #[\Override]
    protected function tearDown(): void {
        $_COOKIE = $this->before;
        parent::tearDown();
    }

    /**
     * Calls the service as a page does.
     *
     * @return array Core's answer.
     */
    private function keep(): array {
        $_POST['sesskey'] = sesskey();
        return external_api::call_external_function('local_displayoptions_keep_on_device', []);
    }

    /**
     * What the account has is what the device keeps, whatever a page thinks it is.
     */
    public function test_the_device_gets_what_the_account_has(): void {
        $browser = browser::open();
        $this->setUser($this->getDataGenerator()->create_user());
        preferences::set('size', '150');
        $browser->script('local_accessibility', ['size' => '200', 'align' => 'left']);
        $answer = $this->keep();
        $this->assertFalse($answer['error']);
        $this->assertSame(['kept' => true], $answer['data']);
        $this->assertSame(['size' => '150'], $browser->options());
        $this->assertTrue(device::is_kept_for_account());
        $this->assertSame(60 * DAYSECS, $browser->sent['local_accessibility']);
    }

    /**
     * A borrowed session, the guest and a visitor keep nothing; the account itself does.
     */
    public function test_only_the_account_itself(): void {
        global $CFG;
        $browser = browser::open();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        preferences::set('size', '150');
        $this->setAdminUser();
        \core\session\manager::loginas($user->id, \context_system::instance());
        $this->assertSame('nopermissions', $this->keep()['exception']->errorcode);
        $this->setGuestUser();
        $this->assertSame('guestsarenotallowed', $this->keep()['exception']->errorcode);
        $this->setUser(null);
        $this->assertTrue($this->keep()['error']);
        $this->setUser($user);
        $CFG->local_accessibility_disabled = true;
        $this->assertSame(['kept' => false], $this->keep()['data']);
        $this->assertSame([], $browser->sent);

        unset($CFG->local_accessibility_disabled);
        $this->assertSame(['kept' => true], $this->keep()['data']);
    }
}
