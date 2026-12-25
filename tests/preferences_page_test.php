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

namespace local_displayoptions;

use core\session\manager;
use local_accessibility\preferences;
use local_displayoptions\local\device;
use local_displayoptions\local\tab;
use local_displayoptions\tests\browser;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/displayoptions/lib.php');

/**
 * The page in Preferences and its entry, each entered as a request would enter it.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(local\access::class)]
#[CoversClass(output\preferences_page::class)]
#[CoversFunction('local_displayoptions_extend_navigation_user_settings')]
final class preferences_page_test extends \advanced_testcase {
    /** @var string The address of the page, below the site's own. */
    private const URL = '/local/displayoptions/preferences.php';

    /** @var array Core's cookies before the test. */
    private array $cookies;

    /**
     * Every test changes the session's user, and some the browser's cookies.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->cookies = $_COOKIE;
    }

    #[\Override]
    protected function tearDown(): void {
        $_COOKIE = $this->cookies;
        parent::tearDown();
    }

    /**
     * Runs preferences.php as a request by the current user would, and returns what it printed.
     *
     * The page finds config.php relative to the working directory, which PHPUnit has already loaded, so the
     * require does nothing. PHP warnings are collected and fail the test.
     *
     * @param array $get The parameters in the address.
     * @param array $post The parameters in the body.
     * @return string What the page printed.
     */
    private function visit(array $get = [], array $post = []): string {
        // The page runs in this method's scope and reads these as its globals.
        global $CFG, $DB, $OUTPUT, $PAGE, $USER, $SITE;

        $PAGE = new \moodle_page();
        $OUTPUT = new \bootstrap_renderer();
        $_GET = $get;
        $_POST = $post;
        $cwd = getcwd();
        $warnings = [];
        set_error_handler(function (int $number, string $message) use (&$warnings): bool {
            $warnings[] = $message;
            return true;
        }, E_WARNING | E_NOTICE);
        chdir($CFG->dirroot . '/local/displayoptions');
        ob_start();
        try {
            require($CFG->dirroot . self::URL);
        } finally {
            $output = ob_get_clean();
            restore_error_handler();
            chdir($cwd);
            $_GET = [];
            $_POST = [];
        }
        $this->assertSame([], $warnings);
        return (string) $output;
    }

    /**
     * What plugins add to the end of the page that was just visited.
     *
     * The renderer core uses on the command line prints no header and no footer, so the footer's hook is asked here.
     *
     * @return string The markup.
     */
    private function footer(): string {
        global $PAGE;
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $hook = new \core\hook\output\before_footer_html_generation($renderer);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_output();
    }

    /**
     * The error code a request to the page ends with.
     *
     * A redirect is the code 'redirecterrordetected': core refuses to redirect a script run from the command line.
     *
     * @param array $get The parameters in the address.
     * @param array $post The parameters in the body.
     * @return string The error code; empty when the page was drawn.
     */
    private function refusal(array $get = [], array $post = []): string {
        try {
            $this->visit($get, $post);
        } catch (\moodle_exception $e) {
            return $e->errorcode;
        }
        return '';
    }

    /**
     * What a press of a button of the page sends.
     *
     * @param string $action The button's action.
     * @return array The body of the request.
     */
    private function press(string $action): array {
        return ['action' => $action, 'sesskey' => sesskey()];
    }

    /**
     * What a press of "Turn all off" sends.
     *
     * @return array The body of the request.
     */
    private function press_turn_all_off(): array {
        return $this->press('turnalloff');
    }

    /**
     * The entry of the page in the settings navigation of a page, found by core's own building of it.
     *
     * @param \stdClass|null $viewed Another account whose preferences the page shows.
     * @return array The addresses of the entries of this plugin.
     */
    private function entries(?\stdClass $viewed = null): array {
        global $PAGE;
        // Other plugins' callbacks read the global page.
        $PAGE = $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/user/preferences.php');
        if ($viewed) {
            $page->navigation->extend_for_user($viewed);
        }
        $found = [];
        foreach ($page->settingsnav->find_all_of_type(\navigation_node::TYPE_SETTING) as $node) {
            if ($node->key === 'local_displayoptions') {
                $this->assertSame('useraccount', $node->parent->key);
                $found[] = $node->action->out_as_local_url(false);
            }
        }
        return $found;
    }

    /**
     * An account with two options on, as the session's user.
     *
     * @return \stdClass The account.
     */
    private function user_with_options(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        preferences::set('align', 'left');
        preferences::set('links', 'underline');
        return $user;
    }

    /**
     * The value the database holds for one option of an account.
     *
     * @param \stdClass $user The account.
     * @param string $feature The feature.
     * @return string|false The value; false when none is stored.
     */
    private function stored(\stdClass $user, string $feature) {
        global $DB;
        return $DB->get_field('user_preferences', 'value', [
            'userid' => $user->id,
            'name' => 'local_accessibility_' . $feature,
        ]);
    }

    /**
     * A visitor is sent to the login page, with and without the site logging visitors in as the guest, and the
     * guest is refused; an account sees the page.
     */
    public function test_visitors_and_the_guest_are_refused(): void {
        foreach ([0, 1] as $autologinguests) {
            set_config('autologinguests', $autologinguests);
            $this->setUser(null);
            $this->assertSame('redirecterrordetected', $this->refusal());
            $this->assertFalse(isloggedin());
            $this->assertFalse(local\access::is_allowed());
        }
        $this->setGuestUser();
        $this->assertSame('guestsarenotallowed', $this->refusal());
        $this->assertSame('guestsarenotallowed', $this->refusal([], $this->press_turn_all_off()));

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertTrue(local\access::is_allowed());
        $this->assertSame('', $this->refusal());
    }

    /**
     * A "log in as" confined to a course neither reads nor writes the account's options, as core's own preference
     * pages refuse it; one opened from the whole site does, as there.
     */
    public function test_a_course_log_in_as_is_refused(): void {
        $student = $this->user_with_options();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $this->setAdminUser();
        manager::loginas($student->id, \context_course::instance($course->id));
        // Core's own measure of the same session, which this rule repeats.
        $this->assertFalse(has_capability('moodle/user:editownprofile', \context_system::instance()));
        $this->assertSame('nopermissions', $this->refusal());
        $this->assertSame('nopermissions', $this->refusal([], $this->press_turn_all_off()));
        $this->assertSame([], $this->entries());
        $this->assertSame('left', $this->stored($student, 'align'));

        $this->setAdminUser();
        manager::loginas($student->id, \context_system::instance());
        $this->assertTrue(has_capability('moodle/user:editownprofile', \context_system::instance()));
        $this->assertStringContainsString('2 options are on', $this->visit());
        $this->assertSame([self::URL], $this->entries());
        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press_turn_all_off()));
        $this->assertFalse($this->stored($student, 'align'));
    }

    /**
     * The entry is under "User account" of a person's own preferences, and not among the ones an administrator sees
     * for somebody else.
     */
    public function test_the_entry_is_in_ones_own_preferences_only(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertSame([self::URL], $this->entries());

        // The administrator's own entry stays the only one while somebody else's preferences are on the page.
        $this->setAdminUser();
        $this->assertSame([self::URL], $this->entries($user));

        $this->setGuestUser();
        $this->assertSame([], $this->entries());
        $this->setUser(null);
        $this->assertSame([], $this->entries());
    }

    /**
     * Core calls the function for somebody else's preferences too: it adds nothing there.
     */
    public function test_nothing_is_added_to_somebody_elses_preferences(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        $admin = get_admin();
        foreach ([[$user, 0], [$admin, 1]] as [$subject, $expected]) {
            $settings = \navigation_node::create('Preferences', null, \navigation_node::TYPE_CONTAINER);
            $account = $settings->add('User account', null, \navigation_node::TYPE_CONTAINER, null, 'useraccount');
            local_displayoptions_extend_navigation_user_settings(
                $settings,
                $subject,
                \context_user::instance($subject->id),
                get_site(),
                \context_course::instance(SITEID)
            );
            $this->assertCount($expected, $account->children);
        }
    }

    /**
     * Someone a site forbids to edit their profile still manages how pages are shown to them.
     */
    public function test_the_page_does_not_need_the_right_to_edit_the_profile(): void {
        global $CFG;
        $this->setUser($this->getDataGenerator()->create_user());
        assign_capability(
            'moodle/user:editownprofile',
            CAP_PROHIBIT,
            $CFG->defaultuserroleid,
            \context_system::instance()->id,
            true
        );
        $this->assertFalse(has_capability('moodle/user:editownprofile', \context_system::instance()));
        $this->assertSame('', $this->refusal());
        $this->assertSame([self::URL], $this->entries());
    }

    /**
     * The page names what is on, links to the panel that is on the same page, and offers to turn all off.
     */
    public function test_the_page_shows_what_is_on(): void {
        $this->user_with_options();
        $html = $this->visit();
        $this->assertStringContainsString('2 options are on', $html);
        $this->assertMatchesRegularExpression('/<li>\s*Alignment: Left\s*<\/li>/', $html);
        $this->assertMatchesRegularExpression('/<li>\s*Links: Underlined\s*<\/li>/', $html);
        $this->assertMatchesRegularExpression(
            '/<a [^>]*href="#local-accessibility-panel"[^>]*>\s*Change the options\s*<\/a>/',
            $html
        );
        $this->assertSame(1, substr_count($this->footer(), 'id="local-accessibility-panel"'));
        $this->assertStringContainsString('What is kept', $html);
        $this->assertStringContainsString(get_string('keptinaccount', 'local_displayoptions'), $html);
        $this->assertStringContainsString(get_string('keptuntiloff', 'local_displayoptions'), $html);

        // One form, which posts to the page and carries the key in its body.
        $this->assertSame(1, preg_match('/<form[^>]*>(?:(?!<\/form>).)*Turn all off.*?<\/form>/s', $html, $form));
        $this->assertStringContainsString('method="post"', $form[0]);
        $this->assertStringContainsString(self::URL . '"', $form[0]);
        $this->assertStringNotContainsString('sesskey=', $form[0]);
        $this->assertStringContainsString('name="sesskey" value="' . sesskey() . '"', $form[0]);
        $this->assertStringContainsString('name="action" value="turnalloff"', $form[0]);
    }

    /**
     * One option on is written in the singular.
     */
    public function test_one_option_is_singular(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        preferences::set('align', 'left');
        $html = $this->visit();
        $this->assertStringContainsString('One option is on', $html);
        $this->assertStringNotContainsString('options are on', $html);
    }

    /**
     * With nothing on, the page says so and has nothing to turn off, and the panel is still one press away.
     */
    public function test_nothing_on(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $html = $this->visit();
        $this->assertStringContainsString('No options are on', $html);
        $this->assertStringContainsString('Change the options', $html);
        $this->assertStringNotContainsString('value="turnalloff"', $html);
        // The page does not name a button it does not show.
        $this->assertStringContainsString(get_string('keptinaccount', 'local_displayoptions'), $html);
        $this->assertStringNotContainsString(get_string('keptuntiloff', 'local_displayoptions'), $html);
    }

    /**
     * A name an administrator wrote is escaped once.
     */
    public function test_a_written_name_is_escaped_once(): void {
        $scheme = ['name' => 'Q&A "calm"', 'bg' => '#ffffff', 'text' => '#000000', 'link' => '#0000ee'];
        set_config('sitepresets', json_encode([$scheme]), 'local_accessibility');
        $this->setUser($this->getDataGenerator()->create_user());
        preferences::set('colour', 'site_0');
        $this->assertMatchesRegularExpression(
            '/<li>\s*Colours: Q&amp;A &quot;calm&quot;\s*<\/li>/',
            $this->visit()
        );
    }

    /**
     * "Turn all off" clears the account's options, says so and goes back to the page.
     */
    public function test_turn_all_off(): void {
        $user = $this->user_with_options();
        $this->assertSame('left', $this->stored($user, 'align'));

        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press_turn_all_off()));
        $this->assertFalse($this->stored($user, 'align'));
        $this->assertFalse($this->stored($user, 'links'));
        $notices = \core\notification::fetch();
        $this->assertCount(1, $notices);
        $notice = $notices[0]->export_for_template(new \core_renderer(new \moodle_page(), RENDERER_TARGET_GENERAL));
        $this->assertSame('All options were turned off', $notice['message']);
        $this->assertTrue($notice['issuccess']);
        $this->assertStringContainsString('No options are on', $this->visit());
    }

    /**
     * The options survive a request without the key, with a wrong one, and one that only follows a link.
     */
    public function test_turn_all_off_needs_a_post_with_the_key(): void {
        $user = $this->user_with_options();
        $this->assertSame('missingparam', $this->refusal([], ['action' => 'turnalloff']));
        $this->assertSame('invalidsesskey', $this->refusal([], ['action' => 'turnalloff', 'sesskey' => 'wrong']));
        $this->assertSame('', $this->refusal($this->press_turn_all_off()));
        $this->assertSame('left', $this->stored($user, 'align'));
        $this->assertSame([], \core\notification::fetch());

        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press_turn_all_off()));
        $this->assertFalse($this->stored($user, 'align'));
    }

    /**
     * "Keep on this device" and its way back: the page says which one is true and offers the other.
     */
    public function test_keep_and_stop_keeping_on_this_device(): void {
        $browser = browser::open();
        $this->user_with_options();
        $html = $this->visit();
        $this->assertStringContainsString(get_string('devicenotkept', 'local_displayoptions'), $html);
        $this->assertStringContainsString('value="keep"', $html);
        $this->assertStringNotContainsString('value="forget"', $html);

        // Without the key, or by a link, nothing is kept.
        $this->assertSame('missingparam', $this->refusal([], ['action' => 'keep']));
        $this->assertSame('', $this->refusal($this->press('keep')));
        $this->assertNull($browser->get(device::KEPT));

        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press('keep')));
        $this->assertSame(['align' => 'left', 'links' => 'underline'], $this->in_order($browser->options()));
        $html = $this->visit();
        $this->assertStringContainsString(get_string('devicekept', 'local_displayoptions', 60), $html);
        $this->assertStringContainsString('value="forget"', $html);
        $this->assertStringNotContainsString('value="keep"', $html);

        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press('forget')));
        $this->assertNull($browser->options());
        $this->assertNull($browser->get(device::KEPT));
        $this->assertStringContainsString('2 options are on', $this->visit());
    }

    /**
     * "Delete everything" takes the options out of the account and off the device, and is not offered with nothing
     * to delete.
     */
    public function test_delete_everything(): void {
        $browser = browser::open();
        $user = $this->user_with_options();
        device::keep();
        $this->assertStringContainsString('value="deleteall"', $this->visit());
        $this->assertSame('invalidsesskey', $this->refusal([], ['action' => 'deleteall', 'sesskey' => 'wrong']));
        $this->assertSame('left', $this->stored($user, 'align'));

        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press('deleteall')));
        $this->assertFalse($this->stored($user, 'align'));
        $this->assertNull($browser->options());
        $this->assertNull($browser->get(device::KEPT));
        $this->assertStringNotContainsString('value="deleteall"', $this->visit());

        // Colours a person made are kept with no option on, and so is an answer with nothing on.
        $scheme = \local_accessibility\colour\scheme::custom('#ffffff', '#000000', '#0000ee', true);
        preferences::set_custom_scheme($scheme);
        preferences::set('colour', 'default');
        $this->assertStringContainsString('value="deleteall"', $this->visit());
        preferences::reset();
        device::keep();
        $this->assertStringContainsString('value="deleteall"', $this->visit());
    }

    /**
     * In a "Log in as" of the whole site the account's options may be cleared, as before, and the device, which is
     * the administrator's, is neither shown nor changed.
     */
    public function test_the_device_is_not_the_borrowed_accounts(): void {
        $browser = browser::open();
        $student = $this->user_with_options();
        $this->setAdminUser();
        device::keep();
        $mark = $browser->get(device::KEPT);
        manager::loginas($student->id, \context_system::instance());
        $html = $this->visit();
        foreach (['devicenotkept', 'keepondevice', 'stopkeeping'] as $string) {
            $this->assertStringNotContainsString(get_string($string, 'local_displayoptions'), $html);
        }
        foreach (['keep', 'forget'] as $action) {
            $this->assertSame('nopermissions', $this->refusal([], $this->press($action)));
        }
        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press('deleteall')));
        $this->assertFalse($this->stored($student, 'align'));
        $this->assertSame($mark, $browser->get(device::KEPT));

        $this->setUser($student);
        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press('keep')));
    }

    /**
     * A hidden button comes back from here, by its person or by an administrator who helps them; with nothing hidden
     * there is nothing to press. "Delete everything" forgets the place.
     */
    public function test_the_button_comes_back_from_here(): void {
        browser::open();
        $user = $this->user_with_options();
        $this->assertStringNotContainsString('value="showtab"', $this->visit());
        set_user_preference(tab::PREFERENCE, 'start-60-hidden');
        $html = $this->visit();
        $this->assertStringContainsString(get_string('tabishidden', 'local_displayoptions'), $html);
        $this->assertStringContainsString('value="showtab"', $html);
        $this->assertSame('missingparam', $this->refusal([], ['action' => 'showtab']));
        $this->assertSame('start-60-hidden', get_user_preferences(tab::PREFERENCE));
        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press('showtab')));
        $this->assertSame('start-60', get_user_preferences(tab::PREFERENCE));
        $this->assertStringNotContainsString('value="showtab"', $this->visit());

        set_user_preference(tab::PREFERENCE, 'start-60-hidden');
        $this->setAdminUser();
        manager::loginas($user->id, \context_system::instance());
        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press('showtab')));
        $this->assertSame('start-60', get_user_preferences(tab::PREFERENCE, null, $user->id));

        $this->setUser($user);
        preferences::reset();
        $this->assertStringContainsString('value="deleteall"', $this->visit());
        $this->assertSame('redirecterrordetected', $this->refusal([], $this->press('deleteall')));
        $this->assertNull(get_user_preferences(tab::PREFERENCE));
        $this->assertStringNotContainsString('value="deleteall"', $this->visit());
    }

    /**
     * An action the page does not know changes nothing.
     */
    public function test_an_unknown_action_is_only_the_page(): void {
        $user = $this->user_with_options();
        $this->assertSame('', $this->refusal([], $this->press('nothing')));
        $this->assertSame('left', $this->stored($user, 'align'));
    }

    /**
     * An array in the order of its keys.
     *
     * @param array $values The array.
     * @return array
     */
    private function in_order(array $values): array {
        ksort($values);
        return $values;
    }

    /**
     * No parameter names another account: the page reads and clears the session's own.
     */
    public function test_another_account_cannot_be_named(): void {
        $other = $this->user_with_options();
        $admin = get_admin();
        $this->setAdminUser();
        preferences::set('align', 'right');
        $names = ['userid' => $other->id, 'id' => $other->id, 'user' => $other->id];

        $html = $this->visit($names);
        $this->assertStringContainsString('Alignment: Right', $html);
        $this->assertStringNotContainsString('Alignment: Left', $html);

        $this->assertSame('redirecterrordetected', $this->refusal($names, $names + $this->press_turn_all_off()));
        $this->assertFalse($this->stored($admin, 'align'));
        $this->assertSame('left', $this->stored($other, 'align'));
    }

    /**
     * Without an engine the page is one sentence, with nothing to press, and a press sent anyway changes nothing.
     */
    public function test_without_an_engine(): void {
        global $CFG;
        $user = $this->user_with_options();
        $sentence = get_string('engineunavailable', 'local_displayoptions');
        $this->assertStringNotContainsString($sentence, $this->visit());

        $CFG->local_accessibility_disabled = true;
        $html = $this->visit();
        $this->assertStringContainsString($sentence, $html);
        $this->assertStringNotContainsString('Change the options', $html);
        $this->assertStringNotContainsString('value="turnalloff"', $html);
        $this->assertStringNotContainsString('What is kept', $html);
        $this->assertSame([self::URL], $this->entries());

        $this->assertStringContainsString($sentence, $this->visit([], $this->press_turn_all_off()));
        $this->assertSame([], \core\notification::fetch());
        $this->assertSame('left', $this->stored($user, 'align'));
    }
}
