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

namespace local_displayoptions\local;

use local_accessibility\preferences;
use local_displayoptions\hook_callbacks;
use local_displayoptions\observer;
use local_displayoptions\tests\browser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * How long a device keeps a choice, and what enters an account at login.
 *
 * Each rule is asked through its real door: a page's hook, a login and a logout of core.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(device::class)]
#[CoversClass(login::class)]
#[CoversClass(cookies::class)]
#[CoversClass(hook_callbacks::class)]
#[CoversClass(observer::class)]
final class device_test extends \advanced_testcase {
    /** @var int What "Keep" means. */
    private const KEPT_FOR = 60 * DAYSECS;

    /** @var array Core's cookies before the test. */
    private array $before;

    /** @var browser The browser. */
    private browser $browser;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->before = $_COOKIE;
        $this->browser = browser::open();
        $this->setUser(null);
    }

    #[\Override]
    protected function tearDown(): void {
        $_COOKIE = $this->before;
        parent::tearDown();
    }

    /**
     * Logs an account in as a login page does, and opens the page after it.
     *
     * @param \stdClass|null $user The account; a new one when null.
     * @return \stdClass The account.
     */
    private function log_in(?\stdClass $user = null): \stdClass {
        $user ??= $this->getDataGenerator()->create_user();
        // Core's session handler warns under PHPUnit, as in core's own tests of a login.
        @complete_user_login(get_complete_user_data('id', $user->id));
        $this->browser->page();
        return $user;
    }

    /**
     * An account with options chosen before.
     *
     * @param array $choice Feature => value.
     * @return \stdClass
     */
    private function account_with(array $choice): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        foreach ($choice as $id => $value) {
            preferences::set($id, $value);
        }
        $this->setUser(null);
        return $user;
    }

    /**
     * A visitor's choice, which the engine writes for a year, ends with the browser.
     */
    public function test_a_choice_ends_with_the_browser(): void {
        $this->browser->choose(['size' => '150'], ['size']);
        $sent = $this->browser->page();
        $this->assertSame(0, $sent['local_accessibility']);
        $this->assertArrayNotHasKey(device::KEPT, $sent);
        $this->assertSame(['size' => '150'], $this->browser->options());
        $this->browser->close();
        $this->assertNull($this->browser->options());
    }

    /**
     * "Keep" lasts sixty days, counted again from each visit.
     */
    public function test_keep_lasts_sixty_days_from_the_last_visit(): void {
        $this->browser->choose(['size' => '150'], ['size'], device::KEEP);
        $kept = ['local_accessibility' => self::KEPT_FOR, device::KEPT => self::KEPT_FOR];
        $this->assertSame($kept, $this->browser->page());
        $this->browser->close();
        $this->assertSame(['size' => '150'], $this->browser->options());
        $this->assertSame($kept, $this->browser->page());
    }

    /**
     * "Keep" answered about one choice is not an answer about what the next person chooses.
     */
    public function test_a_later_change_is_not_kept_without_an_answer(): void {
        $this->browser->choose(['size' => '150'], ['size'], device::KEEP);
        $this->browser->page();
        $this->browser->close();
        $this->browser->choose(['size' => '150', 'align' => 'left'], ['align']);
        $sent = $this->browser->page();
        $this->assertSame(0, $sent['local_accessibility']);
        $this->assertArrayNotHasKey(device::KEPT, $sent);
        $this->browser->close();
        $this->assertNull($this->browser->options());
        // The answer goes with the options it was about.
        $this->browser->script('local_accessibility', []);
        $this->browser->page();
        $this->assertNull($this->browser->get(device::KEPT));
    }

    /**
     * What was agreed to is what is kept: options that changed without a note of any script end with the browser, on a
     * device kept by a visitor and on one kept by an account, and do not enter the account of whoever logs in.
     */
    public function test_a_change_nobody_noted_is_not_kept(): void {
        $this->browser->choose(['size' => '150'], ['size'], device::KEEP);
        // The script's own answer, and the browser closed before another page.
        $this->browser->close();
        $this->assertSame(self::KEPT_FOR, $this->browser->page()['local_accessibility']);
        $this->browser->script('local_accessibility', ['size' => '150', 'align' => 'left']);
        $this->assertSame(0, $this->browser->page()['local_accessibility']);
        $this->browser->close();
        $this->assertNull($this->browser->options());

        $owner = $this->account_with(['size' => '150']);
        $this->setUser($owner);
        device::keep();
        $this->setUser(null);
        $this->assertSame(self::KEPT_FOR, $this->browser->page()['local_accessibility']);
        $this->browser->script('local_accessibility', ['size' => '200']);
        $this->assertSame(0, $this->browser->page()['local_accessibility']);
        $this->log_in();
        $this->assertSame([], engine::choice_in_account());
        $this->assertNull($this->browser->options());
        // The owner's own answer still stands.
        $this->log_in($owner);
        $this->assertSame(['size' => '150'], $this->browser->options());
    }

    /**
     * What the site no longer allows is taken out of a kept cookie, and the rest is still kept.
     */
    public function test_a_locked_option_leaves_the_rest_kept(): void {
        $this->browser->choose(['size' => '150', 'align' => 'left'], ['size', 'align'], device::KEEP);
        $this->browser->page();
        $this->browser->close();
        set_config('lock_align', 1, 'local_accessibility');
        foreach ([1, 2] as $visit) {
            $this->assertSame(self::KEPT_FOR, $this->browser->page()['local_accessibility'], "page $visit");
            $this->assertSame(['size' => '150'], $this->browser->options());
        }
    }

    /**
     * Somebody who kept their options and turned them off is asked again about the next ones, in the same visit.
     */
    public function test_turning_all_off_takes_the_answer_back(): void {
        $this->browser->choose(['size' => '150'], ['size'], device::KEEP);
        $this->browser->page();
        // The panel's "Reset all" leaves an empty object.
        $this->browser->script('local_accessibility', '{}');
        $sent = $this->browser->page();
        $this->assertSame(0, $sent['local_accessibility']);
        $this->assertSame(-DAYSECS, $sent[device::KEPT]);
        $this->assertSame(['changed' => ['size']], json_decode($this->browser->get(device::VISIT), true));
        $this->browser->script('local_accessibility', ['align' => 'left']);
        $this->assertSame(0, $this->browser->page()['local_accessibility']);
    }

    /**
     * Core's cookie for Light and Dark follows a colour of the engine, and only that.
     */
    public function test_the_colour_mode_follows_a_colour_only(): void {
        $this->browser->script(device::COLOUR_MODE, 'dark');
        $this->browser->choose(['size' => '150'], ['size'], device::KEEP);
        $this->assertArrayNotHasKey(device::COLOUR_MODE, $this->browser->page());

        $this->browser->close();
        $this->browser->choose(['colour' => 'cream'], ['colour']);
        $this->assertSame(0, $this->browser->page()[device::COLOUR_MODE]);
        $this->browser->choose(['colour' => 'cream'], ['colour'], device::KEEP);
        $this->assertSame(self::KEPT_FOR, $this->browser->page()[device::COLOUR_MODE]);
        // The panel wrote it, and no colour is on any more.
        $this->browser->choose(['size' => '150'], ['colour'], device::ONLY_NOW);
        $this->assertSame(0, $this->browser->page()[device::COLOUR_MODE]);
        // Another value is not one core writes.
        $this->browser->script(device::COLOUR_MODE, 'blue');
        $this->assertArrayNotHasKey(device::COLOUR_MODE, $this->browser->page());
    }

    /**
     * Values of the engine's cookie that are not believed, one case each.
     *
     * @return array List of [the cookie, what is left of it].
     */
    public static function cookies_not_believed(): array {
        return [
            'a feature that does not exist' => ['{"size":"150","nothing":"1"}', ['size' => '150']],
            'a value the engine refuses' => ['{"size":"150","align":"<b>"}', ['size' => '150']],
            'a list for a value' => ['{"size":"150","align":["left"]}', ['size' => '150']],
            'a number for a value' => ['{"size":150,"align":"left"}', ['align' => 'left']],
            'a locked feature' => ['{"size":"150","links":"outline"}', ['size' => '150']],
            'a feature that is switched off' => ['{"size":"150","motion":"on"}', ['size' => '150']],
            'own colours that are none' => ['{"size":"150","colour":"custom","custom":{"bg":"red"}}', ['size' => '150']],
            'own colours that are missing' => ['{"size":"150","colour":"custom"}', ['size' => '150']],
            'the default of the site' => ['{"size":"150","align":"default"}', ['size' => '150']],
            'nothing on' => ['{"size":"100"}', []],
            'no JSON' => ['size', null],
            'JSON that is no object' => ['"size"', null],
            'too long' => ['{"size":"150","x":"' . str_repeat('x', 2000) . '"}', null],
        ];
    }

    /**
     * The cookie is input: what the engine would not accept is left out, on the device and in the account.
     *
     * @param string $cookie The cookie.
     * @param array|null $left What is left of it; null for nothing at all.
     */
    #[DataProvider('cookies_not_believed')]
    public function test_the_cookie_is_not_believed(string $cookie, ?array $left): void {
        global $DB;
        set_config('lock_links', 1, 'local_accessibility');
        $DB->set_field('local_accessibility_widgets', 'enabled', 0, ['name' => 'motion']);
        \cache::make('local_accessibility', 'enabled')->purge();
        $changed = ['size', 'align', 'links', 'motion', 'colour', 'nothing', 5, ['size']];

        $this->browser->script('local_accessibility', $cookie);
        $this->browser->script(device::VISIT, ['changed' => $changed, 'panel' => true], true);
        $this->browser->page();
        $this->assertSame($left, $this->browser->options());

        $this->browser->script('local_accessibility', $cookie);
        $this->log_in();
        $this->assertSame($left ?? [], engine::choice_in_account());
        $stored = array_filter(
            array_keys(get_user_preferences()),
            fn($name) => str_starts_with($name, 'local_accessibility_') && $name !== 'local_accessibility_initialised'
        );
        $this->assertCount(count($left ?? []), $stored);
    }

    /**
     * Cookies sent as lists, or that are no JSON, are no cookies.
     */
    public function test_malformed_cookies_change_nothing(): void {
        $_COOKIE['local_accessibility'] = ['size' => '150'];
        $_COOKIE[device::KEPT] = ['visitor'];
        $_COOKIE[device::VISIT] = ['changed' => ['size']];
        $this->assertSame([], $this->browser->page());

        $this->browser->script('local_accessibility', ['size' => '150']);
        foreach (['', 'visitors', 'VISITOR', str_repeat('g', 32), str_repeat('a', 31), str_repeat('a', 33)] as $kept) {
            $this->browser->script(device::KEPT, $kept);
            $this->assertSame(0, $this->browser->page()['local_accessibility'], $kept);
        }
        $digest = '-' . substr(sha1('{"size":"150"}'), 0, 8);
        foreach ([$digest, "visitor$digest-", 'visitor-', 'visitor' . strtoupper($digest), str_repeat('a', 32)] as $kept) {
            $this->browser->script(device::KEPT, $kept);
            $this->assertSame(0, $this->browser->page()['local_accessibility'], $kept);
        }
        $this->browser->script(device::KEPT, str_repeat('a', 32) . $digest);
        $this->assertSame(self::KEPT_FOR, $this->browser->page()['local_accessibility']);

        $visits = ['no', '"changed"', '{"changed":"size"}', '{"answer":["keep"]}', '{"answer":"yes"}'];
        foreach ([...$visits, json_encode(['changed' => ['size'], 'x' => str_repeat('x', 1000)])] as $visit) {
            $this->browser->script(device::VISIT, $visit);
            $this->assertSame(self::KEPT_FOR, $this->browser->page()['local_accessibility'], $visit);
        }
    }

    /**
     * A choice made in this visit enters an account that has none, and the device forgets it.
     */
    public function test_a_choice_of_this_visit_enters_the_account(): void {
        $this->browser->choose(['size' => '150', 'align' => 'left'], ['size', 'align']);
        $this->browser->page();
        $this->log_in();
        $this->assertSame(['align' => 'left', 'size' => '150'], $this->sorted(engine::choice_in_account()));
        $this->assertNull($this->browser->options());
        $this->assertNull($this->browser->get(device::VISIT));
        $this->assertStringContainsString('data-notice="copied"', $this->browser->footer());
        // Told once.
        $this->assertStringNotContainsString('data-notice="copied"', $this->browser->footer());
    }

    /**
     * An account's own options win over what was chosen on the device, and nothing is written.
     */
    public function test_the_options_of_the_account_win(): void {
        $user = $this->account_with(['align' => 'right']);
        $this->browser->choose(['size' => '150', 'align' => 'left'], ['size', 'align']);
        $this->log_in($user);
        $this->assertSame(['align' => 'right'], engine::choice_in_account());
        $this->assertNull($this->browser->options());
        $this->assertStringNotContainsString('data-notice="copied"', $this->browser->footer());
    }

    /**
     * Colours a person made are options of the account too, even when they are not in use.
     */
    public function test_own_colours_not_in_use_are_not_written_over(): void {
        $user = $this->account_with([]);
        $this->setUser($user);
        $mine = ['bg' => '#ffffff', 'text' => '#000000', 'link' => '#0000ee', 'exact' => true];
        preferences::set_custom_scheme(\local_accessibility\colour\scheme::from_json(json_encode(['v' => 1] + $mine)));
        preferences::set('colour', 'default');
        $this->setUser(null);
        $theirs = ['bg' => '#fff8e1', 'text' => '#222222', 'link' => '#003366', 'exact' => false];
        $this->browser->choose(['colour' => 'custom', 'custom' => $theirs], ['colour']);
        $this->log_in($user);
        $this->assertSame([], engine::choice_in_account());
        $this->assertSame($mine['bg'], json_decode(preferences::custom_scheme()->to_json())->bg);
    }

    /**
     * What somebody else kept here never enters an account: only what was changed in this visit does.
     */
    public function test_what_somebody_else_kept_is_not_copied(): void {
        $this->browser->choose(['size' => '150', 'colour' => 'cream'], ['size', 'colour'], device::KEEP);
        $this->browser->page();
        $this->browser->close();
        $this->browser->page();
        $this->log_in();
        $this->assertSame([], engine::choice_in_account());
        // It is still theirs, for as long as before.
        $this->assertSame(['size' => '150', 'colour' => 'cream'], $this->browser->options());

        $this->setUser(null);
        $this->browser->choose(['size' => '150', 'colour' => 'cream', 'align' => 'left'], ['align']);
        $this->log_in();
        $this->assertSame(['align' => 'left'], engine::choice_in_account());
        $this->assertNull($this->browser->options());
    }

    /**
     * What the engine's script adopted from the device enters the account, though no script noted it, and only that:
     * another value nobody noted, and the same values in options that somebody kept, do not.
     */
    public function test_settings_of_the_device_enter_the_account(): void {
        $adopted = ['motion' => 'on', 'colour' => 'highcontrast'];
        $this->browser->script('local_accessibility', $adopted + ['align' => 'left']);
        $this->browser->page();
        $this->log_in();
        $this->assertSame($this->sorted($adopted), $this->sorted(engine::choice_in_account()));

        $this->setUser(null);
        $this->browser->script('local_accessibility', ['motion' => 'off', 'colour' => 'cream']);
        $this->log_in();
        $this->assertSame([], engine::choice_in_account());

        $this->setUser(null);
        $this->browser->script('local_accessibility', $adopted);
        $this->browser->script(device::KEPT, str_repeat('a', 32) . '-' . substr(sha1(json_encode($adopted)), 0, 8));
        $this->log_in();
        $this->assertSame([], engine::choice_in_account());
    }

    /**
     * Without a login that has just finished, a page writes nothing into the account.
     */
    public function test_only_a_login_copies(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $this->browser->choose(['size' => '150'], ['size']);
        $this->browser->page();
        $this->assertSame([], engine::choice_in_account());
        $this->assertNull($this->browser->options());

        // The second page after a login is no longer the first one.
        $this->setUser(null);
        $this->log_in();
        $this->browser->choose(['size' => '150'], ['size']);
        $this->browser->page();
        $this->assertSame([], engine::choice_in_account());
    }

    /**
     * The app opens a page with a key, not with a login, and that copies nothing. The same login in a browser does.
     */
    public function test_a_login_by_the_app_copies_nothing(): void {
        global $SCRIPT;
        $script = $SCRIPT;
        try {
            $SCRIPT = '/admin/tool/mobile/autologin.php';
            $this->browser->choose(['size' => '150'], ['size']);
            $this->log_in();
            $this->assertSame([], engine::choice_in_account());
        } finally {
            $SCRIPT = $script;
        }
        \core_useragent::instance(true, 'Mozilla/5.0 (Linux; Android 15) MoodleMobile 5.3.0');
        $this->setUser(null);
        $this->browser->choose(['size' => '150'], ['size']);
        $this->log_in();
        $this->assertSame([], engine::choice_in_account());

        \core_useragent::instance(true, 'Mozilla/5.0 (Macintosh) Safari/605.1.15');
        $this->setUser(null);
        $this->browser->choose(['size' => '150'], ['size']);
        $this->log_in();
        $this->assertSame(['size' => '150'], engine::choice_in_account());
    }

    /**
     * The guest has no account of their own, so their login changes nothing: they are a visitor.
     */
    public function test_the_guest_stays_a_visitor(): void {
        $this->browser->choose(['size' => '150'], ['size']);
        $this->log_in(guest_user());
        $this->assertSame(['size' => '150'], $this->browser->options());
        $this->assertNull(get_user_preferences('local_accessibility_size', null, guest_user()));
    }

    /**
     * With a second factor still to come, the account is not touched and neither is the device.
     */
    public function test_nothing_happens_before_the_second_factor(): void {
        global $SESSION;
        set_config('enabled', 1, 'tool_mfa');
        $this->browser->choose(['size' => '150'], ['size']);
        $this->log_in();
        $this->assertSame([], $this->browser->sent);
        $this->assertSame([], engine::choice_in_account());
        $this->assertSame(['size' => '150'], $this->browser->options());
        $this->assertStringNotContainsString('local_displayoptions-device', $this->browser->footer());

        $SESSION->tool_mfa_authenticated = true;
        $this->browser->page();
        $this->assertSame(['size' => '150'], engine::choice_in_account());
        $this->assertNull($this->browser->options());
    }

    /**
     * "Keep" answered by a visitor is about those options, for everybody who uses the browser. It says nothing about
     * the options of whoever logs in next, in the same visit or later: these stay off the device until they are asked.
     */
    public function test_a_visitors_keep_is_not_an_answer_for_an_account(): void {
        $user = $this->account_with(['align' => 'right']);
        foreach (['the same visit', 'a later visit'] as $when) {
            $this->setUser(null);
            $this->browser->choose(['size' => '150'], ['size'], device::KEEP);
            $this->browser->page();
            if ($when === 'a later visit') {
                $this->browser->close();
            }
            $this->log_in($user);
            $this->assertFalse(device::is_kept_for_account(), $when);
            $this->assertStringStartsWith('visitor-', $this->browser->get(device::KEPT), $when);
            $this->assertSame(['size' => '150'], $this->browser->options(), $when);
            // The account is asked for itself: nothing of the earlier answer is left to take for theirs.
            $this->assertNull($this->browser->get(device::VISIT), $when);
            preferences::set('size', '200');
            $this->browser->page();
            $this->assertSame(['size' => '150'], $this->browser->options(), $when);
            preferences::set('size', '100');
        }
    }

    /**
     * The device follows the account that kept it: what is changed anywhere is there on the next page, and nothing
     * is when nothing is on.
     */
    public function test_a_kept_device_follows_its_account(): void {
        $user = $this->account_with(['align' => 'right']);
        $this->log_in($user);
        $this->assertTrue(device::keep());
        $this->browser->close();
        $this->setUser(null);
        $this->browser->page();
        $this->assertSame(['align' => 'right'], $this->browser->options());
        $this->log_in($user);
        preferences::set('size', '125');
        $this->browser->page();
        $this->assertSame(['align' => 'right', 'size' => '125'], $this->sorted($this->browser->options()));
        $this->assertSame(self::KEPT_FOR, $this->browser->sent['local_accessibility']);
        preferences::reset();
        $this->browser->page();
        $this->assertNull($this->browser->options());
        $this->assertTrue(device::is_kept_for_account());
    }

    /**
     * An account's own answer lasts for its visit, and a login starts a new one.
     */
    public function test_an_answer_is_of_one_account(): void {
        $this->log_in();
        $this->browser->script(device::VISIT, ['changed' => [], 'answer' => device::ONLY_NOW], true);
        $this->browser->page();
        $this->assertNotNull($this->browser->get(device::VISIT));
        $this->log_in();
        $this->assertNull($this->browser->get(device::VISIT));
    }

    /**
     * Colours a visitor made are still in the cookie after another colour was chosen, and enter no account unused.
     */
    public function test_a_visitors_unused_colours_stay_on_the_device_only(): void {
        $mine = ['bg' => '#ffffff', 'text' => '#000000', 'link' => '#0000ee', 'exact' => true];
        $this->browser->choose(['colour' => 'cream', 'custom' => $mine], ['colour']);
        $this->browser->page();
        $this->assertSame(['colour' => 'cream', 'custom' => $mine], $this->browser->options());
        $this->log_in();
        $this->assertSame(['colour' => 'cream'], engine::choice_in_account());
        $this->assertNull(preferences::custom_scheme());
    }

    /**
     * The mark recognises one account on one site and does not say whose it is.
     */
    public function test_the_mark_is_of_one_account_and_says_nothing(): void {
        [$one, $two] = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];
        $this->setUser($one);
        $this->assertTrue(device::keep());
        $mark = $this->browser->get(device::KEPT);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}-[0-9a-f]{8}$/', $mark);
        $this->assertTrue(device::is_kept_for_account());
        $this->setUser($two);
        $this->assertFalse(device::is_kept_for_account());
        $this->assertFalse(device::forget());
        $this->assertSame($mark, $this->browser->get(device::KEPT));

        $this->setUser($one);
        foreach (["{$one->id}", "device-{$one->id}", $one->username] as $guess) {
            foreach (['md5', 'sha1', 'sha256'] as $algorithm) {
                $this->assertStringStartsNotWith(substr($mark, 0, 32), hash($algorithm, $guess));
            }
        }
        set_config('secret', str_repeat('0', 64), 'local_displayoptions');
        $this->assertFalse(device::is_kept_for_account());
        unset_config('secret', 'local_displayoptions');
        $this->assertFalse(device::keep());
        $this->assertFalse(device::can_keep());
    }

    /**
     * In a session opened with "Log in as" the device is somebody else's: nothing of it is read, written or offered.
     */
    public function test_a_borrowed_session_does_not_touch_the_device(): void {
        $user = $this->account_with(['align' => 'right']);
        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();
        device::keep();
        $mark = $this->browser->get(device::KEPT);
        foreach ([\context_system::instance(), \context_course::instance($course->id)] as $context) {
            $this->setAdminUser();
            $this->browser->script('local_accessibility', ['size' => '150']);
            \core\session\manager::loginas($user->id, $context, false);
            $this->assertSame([], $this->browser->page());
            $this->assertFalse(device::keep());
            $this->assertFalse(device::can_keep());
            $this->assertNull(device::for_script());
            device::on_logout();
            $this->assertSame([], $this->browser->sent);
            $this->assertSame(['size' => '150'], $this->browser->options());
            $this->assertSame($mark, $this->browser->get(device::KEPT));
        }
        $this->setUser($user);
        $this->assertNotNull(device::for_script());
        $this->assertTrue(device::keep());
    }

    /**
     * A logout leaves on the device what the account kept there, and otherwise nothing of its colours.
     */
    public function test_a_logout_leaves_only_what_was_kept(): void {
        $user = $this->account_with(['colour' => 'cream']);
        foreach ([false, true] as $iskept) {
            $this->setUser($user);
            preferences::set('colour', 'cream');
            if ($iskept) {
                device::keep();
            }
            // Core's script writes this on every page, from the colour the page has.
            $this->browser->script(device::COLOUR_MODE, 'light');
            $this->browser->script(device::VISIT, ['answer' => device::ONLY_NOW], true);
            // Changed on the last page, after it was sent.
            preferences::set('size', '150');
            $this->browser->sent = [];
            require_logout();
            $this->assertNull($this->browser->get(device::VISIT));
            $this->assertSame($iskept ? self::KEPT_FOR : -DAYSECS, $this->browser->sent[device::COLOUR_MODE]);
            $this->assertSame(
                $iskept ? ['colour' => 'cream', 'size' => '150'] : null,
                $iskept ? $this->sorted($this->browser->options()) : $this->browser->options()
            );
        }
        // A Light or Dark chosen in core's own control stays.
        $this->setUser($user);
        preferences::reset();
        $this->browser->script(device::COLOUR_MODE, 'dark');
        require_logout();
        $this->assertSame('dark', $this->browser->get(device::COLOUR_MODE));
    }

    /**
     * With the engine switched off, or nothing of it on the device, no cookie is set.
     */
    public function test_without_an_engine_or_a_cookie_nothing_is_set(): void {
        global $CFG;
        $this->assertSame([], $this->browser->page());
        $this->log_in();
        $this->assertSame([], $this->browser->sent);

        $this->setUser(null);
        $this->browser->choose(['size' => '150'], ['size']);
        $CFG->local_accessibility_disabled = true;
        $this->assertSame([], $this->browser->page());
        $this->log_in();
        $this->assertSame([], $this->browser->sent);
        $this->assertSame('', $this->browser->footer());
    }

    /**
     * The copy is in the account before the engine tells its script whether the account ever had an option, or the
     * script would lay the device's settings over it.
     */
    public function test_the_copy_comes_before_the_engines_own_callback(): void {
        $callbacks = \core\di::get(\core\hook\manager::class)
            ->get_callbacks_for_hook(\core\hook\output\before_http_headers::class);
        $order = array_column($callbacks, 'component');
        $this->assertContains('local_accessibility', $order);
        $this->assertLessThan(
            array_search('local_accessibility', $order, true),
            array_search('local_displayoptions', $order, true)
        );
    }

    /**
     * The script gets only what it reads, and a page with no panel gets no script.
     */
    public function test_what_the_script_is_told(): void {
        global $PAGE;
        $this->browser->choose(['size' => '150'], ['size']);
        $told = device::for_script();
        $keys = [
            'account', 'attributes', 'changed', 'choice', 'cookies', 'defaults', 'kept', 'lifetime', 'opened', 'optionof',
            'panel', 'tab',
        ];
        $this->assertSame($keys, array_keys($this->sorted($told)));
        $this->assertSame(0, $told['account']);
        $this->assertSame([], (array) $told['choice']);
        $user = $this->account_with(['align' => 'right']);
        $this->setUser($user);
        device::keep();
        $told = device::for_script();
        $this->assertSame((int) $user->id, $told['account']);
        $this->assertTrue($told['kept']);
        $this->assertSame(['align' => 'right'], (array) $told['choice']);
        $this->assertStringNotContainsString($this->browser->get(device::KEPT), json_encode($told));
        $this->setUser(null);
        $this->assertStringContainsString('data-notice="question"', $this->browser->footer());

        $PAGE->set_pagelayout('embedded');
        $this->assertStringNotContainsString('local_displayoptions-device', $this->browser->footer());
        // A quiz in a secure window has the panel, and nobody asks anything there.
        $PAGE->set_pagelayout('secure');
        $footer = $this->browser->footer();
        $this->assertStringContainsString('local_displayoptions-device', $footer);
        $this->assertStringNotContainsString('data-notice', $footer);
    }

    /**
     * A cookie of this site has the path, the domain and the safety of core's.
     */
    public function test_a_cookie_has_the_attributes_of_cores(): void {
        global $CFG;
        $CFG->wwwroot = 'https://www.example.com/moodle';
        $CFG->sessioncookiepath = '';
        $CFG->sessioncookiedomain = '';
        $CFG->cookiesecure = 1;
        $this->assertSame('; Path=/moodle/; SameSite=Lax; Secure', $this->browser->script_attributes());
        $CFG->sessioncookiepath = '/';
        $CFG->sessioncookiedomain = '.example.com';
        $CFG->cookiesecure = 0;
        $this->assertSame('; Path=/; SameSite=Lax; Domain=.example.com', $this->browser->script_attributes());
        // The engine's script and this plugin's write one cookie, not two.
        $engine = \local_accessibility\colour_mode::cookie_attributes();
        foreach (array_filter(explode('; ', $this->browser->script_attributes())) as $attribute) {
            $this->assertStringContainsString($attribute, $engine);
        }
    }

    /**
     * An array in the order of its keys.
     *
     * @param array $values The array.
     * @return array
     */
    private function sorted(array $values): array {
        ksort($values);
        return $values;
    }
}
