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
use local_displayoptions\tests\browser;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * "Undo" after a login copied options into the account.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(undo_login_copy::class)]
final class undo_login_copy_test extends \advanced_testcase {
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
    private function undo(): array {
        $_POST['sesskey'] = sesskey();
        return external_api::call_external_function('local_displayoptions_undo_login_copy', []);
    }

    /**
     * Logs in a new account that chose a size before, and opens the page after it.
     *
     * @return \stdClass The account.
     */
    private function log_in_with_a_choice(): \stdClass {
        $browser = browser::open();
        $this->setUser(null);
        $browser->choose(['size' => '150'], ['size']);
        $user = $this->getDataGenerator()->create_user();
        @complete_user_login(get_complete_user_data('id', $user->id));
        $browser->page();
        return $user;
    }

    /**
     * The copy goes, once; what the person chose afterwards stays.
     */
    public function test_the_copy_is_taken_back(): void {
        $this->log_in_with_a_choice();
        preferences::set('align', 'left');
        $this->assertSame(2, engine::count_on());
        $answer = $this->undo();
        $this->assertFalse($answer['error']);
        $this->assertSame(['undone' => true], $answer['data']);
        $this->assertSame(['align' => 'left'], engine::choice_in_account());

        preferences::set('size', '150');
        $this->assertSame(['undone' => false], $this->undo()['data']);
        $this->assertSame(2, engine::count_on());
    }

    /**
     * A session that is not the account's own takes nothing back; the account's own does.
     */
    public function test_only_the_account_itself(): void {
        global $SESSION;
        $user = $this->log_in_with_a_choice();
        $copied = $SESSION->local_displayoptions_copied;

        $this->setAdminUser();
        \core\session\manager::loginas($user->id, \context_system::instance());
        $SESSION->local_displayoptions_copied = $copied;
        $this->assertSame('nopermissions', $this->undo()['exception']->errorcode);
        $this->assertSame('150', get_user_preferences('local_accessibility_size', null, $user->id));

        $this->setGuestUser();
        $SESSION->local_displayoptions_copied = $copied;
        $this->assertSame('guestsarenotallowed', $this->undo()['exception']->errorcode);
        $this->setUser(null);
        $this->assertTrue($this->undo()['error']);

        $this->setUser($user);
        $SESSION->local_displayoptions_copied = $copied;
        $this->assertSame(['undone' => true], $this->undo()['data']);
        $this->assertNull(get_user_preferences('local_accessibility_size', null, $user->id));
    }
}
