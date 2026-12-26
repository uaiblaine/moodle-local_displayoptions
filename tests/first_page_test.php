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

use core\di;
use core\hook\manager;
use core\hook\output\before_footer_html_generation;
use core_external\external_api;
use local_accessibility\colour\scheme;
use local_accessibility\preferences;
use local_displayoptions\local\engine;
use local_displayoptions\local\login;
use local_displayoptions\local\question;
use local_displayoptions\local\tab;
use local_displayoptions\tests\browser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Who gets the question as a notice on the first page, and where.
 *
 * Every test opens a page as the site does. That the notice is seen once, and what its buttons do, is seen in a browser
 * only: tests/behat/first_page.feature.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(question::class)]
#[CoversClass(engine::class)]
#[CoversClass(output\device_notices::class)]
#[CoversClass(hook_callbacks::class)]
#[CoversFunction('local_displayoptions_user_preferences')]
final class first_page_test extends \advanced_testcase {
    /** @var array Core's cookies before the test. */
    private array $cookies;

    /** @var browser The browser. */
    private browser $browser;

    /** @var \stdClass An account that has chosen nothing. */
    private \stdClass $user;

    /** @var string What plugins added to the end of the last page. */
    private string $footer = '';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->cookies = $_COOKIE;
        $this->browser = browser::open();
        set_config('question', question::EVERYBODY, 'local_displayoptions');
        $this->user = $this->getDataGenerator()->create_user();
        $this->setUser($this->user);
    }

    #[\Override]
    protected function tearDown(): void {
        $_COOKIE = $this->cookies;
        \core_useragent::instance(true);
        parent::tearDown();
    }

    /**
     * Opens a page and looks for the notice.
     *
     * @param string $type The page's type.
     * @param string $layout Its layout.
     * @return bool Whether the page has it.
     */
    private function asks(string $type = 'my-index', string $layout = 'mydashboard'): bool {
        return in_array('asked', $this->notices($type, $layout), true);
    }

    /**
     * Opens a page and lists the notices it may show.
     *
     * @param string $type The page's type.
     * @param string $layout Its layout.
     * @return array Their names.
     */
    private function notices(string $type = 'my-index', string $layout = 'mydashboard'): array {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/');
        $PAGE->set_pagetype($type);
        $PAGE->set_pagelayout($layout);
        $this->browser->page();
        $hook = new before_footer_html_generation($PAGE->get_renderer('core'));
        di::get(manager::class)->dispatch($hook);
        $this->footer = $hook->get_output();
        preg_match_all('/data-notice="(\w+)"/', $this->footer, $names);
        return $names[1];
    }

    /**
     * Saves the setting as the administrator does on its page.
     *
     * @param string $value The value.
     */
    private function choose(string $value): void {
        global $CFG, $USER;
        require_once($CFG->libdir . '/adminlib.php');
        $before = $USER;
        $this->setAdminUser();
        $setting = admin_get_root(true, true)->locate('local_displayoptions')->settings->local_displayoptionsquestion;
        $old = $setting->get_setting();
        $this->assertSame('', $setting->write_setting($value));
        $setting->post_write_settings($old);
        $this->setUser($before);
    }

    /**
     * The notice is on the first of the pages where a visit starts, and on no other.
     */
    public function test_where_it_is(): void {
        foreach (
            [
                ['my-index', 'mydashboard'],
                ['my-index', 'mycourses'],
                ['site-index', 'frontpage'],
                ['course-index-category', 'coursecategory'],
                ['course-view-topics', 'course'],
                ['course-view-weeks', 'course'],
            ] as $page
        ) {
            $this->assertTrue($this->asks(...$page), implode(' ', $page));
        }
        foreach (
            [
                ['mod-page-view', 'incourse'],
                ['mod-quiz-attempt', 'secure'],
                ['course-view-section-topics', 'course'],
                ['course-view-topics', 'embedded'],
                ['my-index', 'secure'],
                ['user-preferences', 'admin'],
                ['local-displayoptions-preferences', 'admin'],
                ['admin-index', 'admin'],
                ['my-index-other', 'standard'],
            ] as $page
        ) {
            $this->assertFalse($this->asks(...$page), implode(' ', $page));
        }
    }

    /**
     * Only the values about the first page put it there, and each of them still asks after a registration.
     */
    public function test_which_settings_put_it_there(): void {
        foreach ([question::OFF, question::AFTER_REGISTRATION, '1', ''] as $value) {
            set_config('question', $value, 'local_displayoptions');
            $this->assertFalse($this->asks(), "'$value'");
        }
        unset_config('question', 'local_displayoptions');
        $this->assertFalse($this->asks());
        set_config('question', question::EVERYBODY, 'local_displayoptions');
        $this->assertTrue($this->asks());
    }

    /**
     * Visitors, the guest, "Log in as" and the app do not get it. It is about this person on their own device, and the app
     * shows the page inside a page. A visitor has no day of creation to compare either.
     */
    public function test_who_never_gets_it(): void {
        set_config('questionsince', 1, 'local_displayoptions');
        foreach ([question::NEW_ACCOUNTS, question::EVERYBODY] as $value) {
            set_config('question', $value, 'local_displayoptions');
            $this->setUser(null);
            $this->assertFalse($this->asks(), $value);
            $this->setGuestUser();
            $this->assertFalse($this->asks(), $value);
        }
        $this->setAdminUser();
        \core\session\manager::loginas($this->user->id, \context_system::instance(), false);
        $this->assertFalse($this->asks());
        $this->setUser($this->user);
        \core_useragent::instance(true, 'Mozilla/5.0 (Linux; Android 16) MoodleMobile 5.3.0');
        $this->assertFalse($this->asks());
        \core_useragent::instance(true, 'Mozilla/5.0 (Linux; Android 16)');
        $this->assertTrue($this->asks());
    }

    /**
     * It waits for the second factor: until then nobody knows who is there.
     */
    public function test_it_waits_for_the_second_factor(): void {
        global $SESSION;
        set_config('enabled', 1, 'tool_mfa');
        $this->assertFalse($this->asks());
        $SESSION->tool_mfa_authenticated = true;
        $this->assertTrue($this->asks());
    }

    /**
     * Whoever was asked, here or after a registration, is not asked again.
     */
    public function test_it_is_asked_once(): void {
        $this->assertTrue($this->asks());
        $this->assertTrue($this->asks());
        set_user_preference(question::PREFERENCE, 1);
        $this->assertFalse($this->asks());
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertTrue($this->asks());
    }

    /**
     * Whoever has found the options is not asked: they opened the panel, or have an option or colours of their own from
     * before this plugin. What the engine took from the device by itself is not their choice.
     */
    public function test_who_has_found_the_options_is_not_asked(): void {
        foreach (engine::ADOPTS as $feature => $value) {
            preferences::set($feature, $value);
        }
        $this->assertTrue($this->asks());
        preferences::set('colour', 'cream');
        $this->assertFalse($this->asks());

        preferences::reset();
        $this->assertTrue($this->asks());
        preferences::set('links', 'outline');
        $this->assertFalse($this->asks());

        preferences::reset();
        preferences::set_custom_scheme(scheme::custom('#ffffff', '#000000', '#0000ee', true));
        $this->assertFalse($this->asks());
        preferences::set('colour', 'default');
        $this->assertFalse($this->asks());

        preferences::reset();
        $this->assertTrue($this->asks());
        tab::note_choice();
        $this->assertFalse($this->asks());
    }

    /**
     * With none of the four options left to offer there is nothing to ask.
     */
    public function test_nothing_to_offer_nothing_to_ask(): void {
        foreach (['size', 'colour', 'font'] as $feature) {
            set_config("lock_$feature", 1, 'local_accessibility');
        }
        $this->assertTrue($this->asks());
        set_config('lock_motion', 1, 'local_accessibility');
        $this->assertFalse($this->asks());
    }

    /**
     * "Accounts created from now on" means from the moment the administrator saved it, that second included.
     */
    public function test_new_accounts_are_the_ones_since_the_setting(): void {
        $clock = $this->mock_clock_with_frozen(1800000000);
        $this->choose(question::NEW_ACCOUNTS);
        $this->assertSame('1800000000', get_config('local_displayoptions', 'questionsince'));
        $accounts = [];
        foreach ([1799999999, 1800000000, 1800000001] as $created) {
            $accounts[$created] = $this->getDataGenerator()->create_user(['timecreated' => $created]);
        }
        $asked = [];
        foreach ($accounts as $created => $account) {
            $this->setUser($account);
            $asked[$created] = $this->asks();
        }
        $this->assertSame([1799999999 => false, 1800000000 => true, 1800000001 => true], $asked);

        // For everybody the day does not matter, and coming back to new accounts starts a new day.
        $clock->bump(DAYSECS);
        $this->choose(question::EVERYBODY);
        $this->assertFalse(get_config('local_displayoptions', 'questionsince'));
        $this->setUser($accounts[1799999999]);
        $this->assertTrue($this->asks());
        $this->choose(question::NEW_ACCOUNTS);
        $this->setUser($accounts[1800000001]);
        $this->assertFalse($this->asks());
    }

    /**
     * Without the day, which a value written past the settings page does not have, nobody is a new account.
     */
    public function test_without_a_day_nobody_is_new(): void {
        set_config('question', question::NEW_ACCOUNTS, 'local_displayoptions');
        $this->assertFalse($this->asks());
        set_config('questionsince', $this->user->timecreated, 'local_displayoptions');
        $this->assertTrue($this->asks());
    }

    /**
     * One thing at a time: the news that a login copied some options goes first, and the question comes on a later page.
     */
    public function test_the_news_of_a_copy_goes_first(): void {
        $this->setUser(null);
        $this->browser->script(engine::COOKIE, ['motion' => 'on']);
        @complete_user_login($this->user);
        $first = $this->notices();
        $this->assertContains('copied', $first);
        $this->assertNotContains('asked', $first);
        $second = $this->notices();
        $this->assertNotContains('copied', $second);
        $this->assertContains('asked', $second);
        $this->assertSame(1, engine::count_on());
        $this->assertFalse(login::take_notice());
    }

    /**
     * The page writes the note when the notice was seen, through core's service: the same note as after a registration,
     * whatever is sent, for the account itself only.
     */
    public function test_the_note_is_kept_by_cores_service(): void {
        $send = function (string $value): int {
            $_POST['sesskey'] = sesskey();
            $answer = external_api::call_external_function('core_user_set_user_preferences', ['preferences' => [
                ['name' => question::PREFERENCE, 'value' => $value, 'userid' => $this->user->id],
            ]]);
            $this->assertFalse($answer['error']);
            return count($answer['data']['saved']);
        };
        $this->setAdminUser();
        $this->assertSame(0, $send('1'));
        \core\session\manager::loginas($this->user->id, \context_system::instance(), false);
        $this->assertSame(0, $send('1'));
        $this->assertNull(get_user_preferences(question::PREFERENCE, null, $this->user->id));

        $this->setUser($this->user);
        $this->assertSame(1, $send('7'));
        $this->assertSame('1', get_user_preferences(question::PREFERENCE, null, $this->user->id));
        $this->assertFalse($this->asks());
    }

    /**
     * The notice says what the question of the registration says and leads to the panel. A page that has it asks the database
     * nothing that another page does not.
     */
    public function test_what_it_says(): void {
        global $DB;
        $costs = [];
        // The first round warms what any page reads.
        foreach (['user-preferences', 'my-index', 'user-preferences', 'my-index'] as $type) {
            $reads = $DB->perf_get_reads();
            $asks = $this->asks($type);
            $costs[$type] = $DB->perf_get_reads() - $reads;
        }
        $this->assertTrue($asks);
        $this->assertSame($costs['user-preferences'], $costs['my-index']);

        preg_match('/<template data-notice="asked">(.*?)<\/template>/s', $this->footer, $notice);
        $text = preg_replace('/\s+/', ' ', strip_tags($notice[1]));
        $this->assertStringContainsString('Would you like to adjust how the pages look?', $text);
        $this->assertStringContainsString('This question appears once', $text);
        $this->assertStringContainsString('See the options', $text);
        $this->assertStringContainsString('Dismiss', $text);
        $this->assertStringContainsString('href="#' . engine::PANEL_ID . '"', $notice[1]);
        $this->assertStringContainsString('&quot;asked&quot;:&quot;' . question::PREFERENCE . '&quot;', $this->footer);
    }
}
