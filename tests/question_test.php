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

use auth_loginsteps\hook\new_account_step;
use core\di;
use core\hook\manager;
use local_accessibility\preferences;
use local_displayoptions\local\device;
use local_displayoptions\local\engine;
use local_displayoptions\local\question;
use local_displayoptions\local\tab;
use local_displayoptions\tests\browser;
use local_displayoptions\tests\page_visits;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The question about how the pages should look, from the moment auth_loginsteps asks for a page to the way out of it.
 *
 * Every test goes in as a new account does: the site's hook, then the page, whose form is sent as it was drawn. The hook and
 * the frame of the page are those of auth_loginsteps where it is installed, and stand-ins elsewhere.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(question::class)]
#[CoversClass(engine::class)]
#[CoversClass(output\question_page::class)]
#[CoversClass(hook_callbacks::class)]
final class question_test extends \advanced_testcase {
    use page_visits;

    /** @var string The address of the page, below the site's own. */
    private const URL = '/local/displayoptions/question.php';

    /** @var string Where auth_loginsteps wants the person back. */
    private const NEXT = '/auth/loginsteps/signin.php';

    /** @var array What an account that ticked nothing has. */
    private const SHOWN = [question::PREFERENCE => '1'];

    /** @var array Core's cookies before the test. */
    private array $cookies;

    /** @var browser The browser. */
    private browser $browser;

    /** @var \stdClass The new account. */
    private \stdClass $user;

    /** @var array|null Core's list of plugins, while a stand-in for auth_loginsteps is in it. */
    private ?array $plugins = null;

    #[\Override]
    public static function setUpBeforeClass(): void {
        parent::setUpBeforeClass();
        require_once(__DIR__ . '/fixtures/new_account_step.php');
        require_once(__DIR__ . '/fixtures/core_page_shell.php');
    }

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->cookies = $_COOKIE;
        $this->browser = browser::open();
        set_config('question', question::AFTER_REGISTRATION, 'local_displayoptions');
        $this->user = $this->getDataGenerator()->create_user();
        $this->setUser($this->user);
        $this->lend_the_frame();
    }

    #[\Override]
    protected function tearDown(): void {
        $_COOKIE = $this->cookies;
        if ($this->plugins !== null) {
            (new \ReflectionClass(\core_component::class))->setStaticPropertyValue('plugins', $this->plugins);
        }
        parent::tearDown();
    }

    /**
     * Has core find the template of the frame in the fixtures, on a site without auth_loginsteps.
     *
     * What advanced_testcase::add_mocked_plugin() does, without a process for each test: tearDown() takes it back.
     */
    private function lend_the_frame(): void {
        if (\core_component::get_component_directory('auth_loginsteps') !== null) {
            return;
        }
        $component = new \ReflectionClass(\core_component::class);
        $this->plugins = $component->getStaticPropertyValue('plugins');
        $plugins = $this->plugins;
        $plugins['auth']['loginsteps'] = __DIR__ . '/fixtures/loginsteps';
        $component->setStaticPropertyValue('plugins', $plugins);
    }

    /**
     * Asks for a page to show the new account, as auth_loginsteps does.
     *
     * @return string|null The page, below the site's own address; null when there is none.
     */
    private function ask(): ?string {
        global $USER;
        $hook = new new_account_step((int) $USER->id, new \moodle_url(self::NEXT));
        di::get(manager::class)->dispatch($hook);
        return $hook->get_step()?->out_as_local_url(false);
    }

    /**
     * Goes from the question of auth_loginsteps to the page, drawn.
     *
     * @return \DOMXPath The page.
     */
    private function arrive(): \DOMXPath {
        $this->assertSame(self::URL, $this->ask());
        return $this->draw();
    }

    /**
     * Opens the page, which has to be drawn.
     *
     * @return \DOMXPath The page.
     */
    private function draw(): \DOMXPath {
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="utf-8"?>' . $this->visit(), LIBXML_NOERROR);
        return new \DOMXPath($document);
    }

    /**
     * The boxes of a page.
     *
     * @param \DOMXPath $page The page.
     * @return array The box's name => whether it is ticked.
     */
    private function boxes(\DOMXPath $page): array {
        $boxes = [];
        foreach ($page->query('//form//input[@type="checkbox"]') as $box) {
            $boxes[$box->getAttribute('value')] = $box->hasAttribute('checked');
        }
        return $boxes;
    }

    /**
     * What "Continue" sends from a page: every field its form has, and the boxes that are ticked by then.
     *
     * @param \DOMXPath $page The page.
     * @param array $ticked The names of the boxes.
     * @return array The body of the request.
     */
    private function form(\DOMXPath $page, array $ticked): array {
        $body = $ticked ? ['on' => $ticked] : [];
        foreach ($page->query('//form//input[@type="hidden"]') as $field) {
            if (preg_match('/^(\w+)\[(\w+)\]$/', $field->getAttribute('name'), $parts)) {
                $body[$parts[1]][$parts[2]] = $field->getAttribute('value');
            } else {
                $body[$field->getAttribute('name')] = $field->getAttribute('value');
            }
        }
        return $body;
    }

    /**
     * Everything the database keeps as a preference of an account.
     *
     * @param \stdClass|null $user The account; the new one without it.
     * @return array Name => value.
     */
    private function kept(?\stdClass $user = null): array {
        global $DB;
        $userid = ($user ?? $this->user)->id;
        $kept = $DB->get_records_menu('user_preferences', ['userid' => $userid], 'name', 'name, value');
        // Core writes this one when a session is opened for the account.
        unset($kept['core_message_migrate_data']);
        return $kept;
    }

    /**
     * Locks features, as the administrator does in the engine's settings.
     *
     * @param string ...$features Their ids.
     */
    private function lock(string ...$features): void {
        foreach ($features as $feature) {
            set_config("lock_$feature", 1, 'local_accessibility');
        }
    }

    /**
     * Nothing is asked on a site where nobody turned the question on, nor with a value the setting does not have.
     */
    public function test_it_is_off_until_somebody_turns_it_on(): void {
        $this->assertSame(self::URL, $this->ask());
        foreach ([question::NEW_ACCOUNTS, question::EVERYBODY] as $value) {
            set_config('question', $value, 'local_displayoptions');
            $this->assertSame(self::URL, $this->ask(), "'$value'");
        }
        foreach ([question::OFF, 'somebody', '1', ''] as $value) {
            set_config('question', $value, 'local_displayoptions');
            $this->assertNull($this->ask(), "'$value'");
        }
        unset_config('question', 'local_displayoptions');
        $this->assertNull($this->ask());
        $this->assertSame([], $this->kept());
    }

    /**
     * There is a question while one box is left, and none when the site offers none of the four options.
     */
    public function test_no_box_no_question(): void {
        global $CFG;
        $this->lock('size', 'colour', 'font');
        $this->assertSame(self::URL, $this->ask());
        $this->lock('motion');
        $this->assertNull($this->ask());
        unset_config('lock_motion', 'local_accessibility');
        $CFG->local_accessibility_disabled = true;
        $this->assertNull($this->ask());
    }

    /**
     * Visitors, the guest and a "Log in as" session are stopped, in a session that was asked, and nothing is written; the
     * account itself is let in.
     */
    public function test_only_the_account_itself_sees_it(): void {
        global $SESSION;
        $this->assertSame(self::URL, $this->ask());
        $next = $SESSION->local_displayoptions_next;

        $this->setUser(null);
        $SESSION->local_displayoptions_next = $next;
        $this->assertStringStartsWith('/login/index.php', $this->leaves_for());
        // Where the person was going stays where it was: this page never becomes a destination.
        $this->assertObjectNotHasProperty('wantsurl', $SESSION);

        $this->setGuestUser();
        $SESSION->local_displayoptions_next = $next;
        $this->assertSame('guestsarenotallowed', $this->refusal());

        $this->setAdminUser();
        \core\session\manager::loginas($this->user->id, \context_system::instance(), false);
        $SESSION->local_displayoptions_next = $next;
        $this->assertTrue(local\access::is_allowed());
        $this->assertSame('nopermissions', $this->refusal());
        $post = ['sesskey' => sesskey(), 'on' => ['largertext'], 'was' => ['largertext' => '100']];
        $this->assertSame('nopermissions', $this->refusal([], $post));
        $this->assertSame([], $this->kept());

        $this->setUser($this->user);
        $SESSION->local_displayoptions_next = $next;
        $this->draw();
        $this->assertSame(self::SHOWN, $this->kept());
    }

    /**
     * Somebody who was not asked in this session gets the page in Preferences, with nothing noted and nothing saved.
     */
    public function test_a_session_that_was_not_asked_goes_to_preferences(): void {
        $preferences = '/local/displayoptions/preferences.php';
        $this->assertSame($preferences, $this->leaves_for());
        $post = ['sesskey' => sesskey(), 'on' => ['largertext'], 'was' => ['largertext' => '100']];
        $this->assertSame($preferences, $this->leaves_for([], $post));
        $this->assertSame([], $this->kept());

        $this->assertSame(self::URL, $this->ask());
        $this->assertSame(self::NEXT, $this->leaves_for([], $post));
        $this->assertSame('130', $this->kept()['local_accessibility_size']);
    }

    /**
     * An answer needs the session's key, and is not taken from the address.
     */
    public function test_an_answer_needs_a_post_with_the_key(): void {
        $page = $this->arrive();
        $body = $this->form($page, ['largertext']);
        $this->assertSame('invalidsesskey', $this->refusal([], ['sesskey' => 'wrong'] + $body));
        $this->assertSame('missingparam', $this->refusal([], array_diff_key($body, ['sesskey' => ''])));
        $this->assertSame('', $this->leaves_for($body));
        $this->assertSame(self::SHOWN, $this->kept());

        $this->assertSame(self::NEXT, $this->leaves_for([], $body));
        $this->assertSame('130', $this->kept()['local_accessibility_size']);
    }

    /**
     * Skipping, continuing with nothing ticked and closing the page leave the same, which says that the question was shown
     * and no more, whatever was ticked before "Skip". The mark is there before any answer. The two buttons send one request to
     * one address, which carries nothing, so no log of the web server tells one from the other.
     */
    public function test_every_way_of_not_answering_leaves_the_same(): void {
        $page = $this->arrive();
        $closed = $this->kept();
        $this->assertSame(self::SHOWN, $closed);
        $this->assertSame(array_fill_keys(array_keys(engine::BOXES), false), $this->boxes($page));

        $this->assertSame(self::NEXT, $this->leaves_for([], $this->form($page, [])));
        $this->assertSame($closed, $this->kept());

        $buttons = $page->query('//form[@method="post"]//button[@type="submit"]');
        $names = array_map(fn($button) => trim($button->textContent), iterator_to_array($buttons));
        $this->assertSame(['Continue', 'Skip'], $names);
        $this->assertSame('', $buttons->item(0)->getAttribute('name'));
        $skip = [$buttons->item(1)->getAttribute('name') => $buttons->item(1)->getAttribute('value')];
        $body = $this->form($page, ['largertext', 'highcontrast']);
        $this->assertSame(self::NEXT, $this->leaves_for([], $skip + $body));
        $this->assertSame($closed, $this->kept());
        $this->assertSame(self::NEXT, $this->leaves_for([], $body));
        $this->assertSame(2, engine::count_on());
    }

    /**
     * Each box, with the option it is.
     *
     * @return array List of [the box, the engine's preference, its value].
     */
    public static function answers(): array {
        return [
            'larger text' => ['largertext', 'local_accessibility_size', '130'],
            'high contrast' => ['highcontrast', 'local_accessibility_colour', 'highcontrast'],
            'clearer letters' => ['clearerletters', 'local_accessibility_font', 'readable'],
            'less movement' => ['lessmovement', 'local_accessibility_motion', 'on'],
        ];
    }

    /**
     * A ticked box becomes one option of the account, as if chosen in the panel, and only that one. It counts as a choice,
     * so that the button on the edge is there afterwards.
     *
     * @param string $box The box.
     * @param string $preference The engine's preference.
     * @param string $value Its value.
     */
    #[DataProvider('answers')]
    public function test_a_box_is_one_option(string $box, string $preference, string $value): void {
        $other = $this->getDataGenerator()->create_user();
        $page = $this->arrive();
        $this->assertSame(self::NEXT, $this->leaves_for([], $this->form($page, [$box])));
        $expected = self::SHOWN + [
            $preference => $value,
            'local_accessibility_initialised' => '1',
            tab::PREFERENCE => tab::FIRST_PLACE,
        ];
        $this->assertEqualsCanonicalizing(array_keys($expected), array_keys($this->kept()));
        $this->assertEquals($expected, $this->kept());
        $this->assertSame(1, engine::count_on());
        $this->assertSame([], $this->kept($other));
    }

    /**
     * An option the device asked for is drawn ticked: leaving it is no answer, and taking the tick away turns it off.
     */
    public function test_what_the_device_asked_for_is_drawn_ticked(): void {
        foreach (engine::ADOPTS as $feature => $value) {
            preferences::set($feature, $value);
        }
        $before = $this->kept();
        $page = $this->arrive();
        $ticked = ['highcontrast', 'lessmovement'];
        $this->assertSame($ticked, array_keys(array_filter($this->boxes($page))));

        $this->leaves_for([], $this->form($page, $ticked));
        $this->assertEquals($before + self::SHOWN, $this->kept());

        $this->leaves_for([], $this->form($page, ['highcontrast']));
        $this->assertSame('off', preferences::get('motion'));
        $this->assertSame('highcontrast', preferences::get('colour'));
        $this->assertArrayNotHasKey('local_accessibility_motion', $this->kept());
    }

    /**
     * What was chosen in the panel after the page was drawn stays, whatever its box says.
     */
    public function test_a_choice_made_in_the_panel_meanwhile_stays(): void {
        $page = $this->arrive();
        preferences::set('size', '180');
        preferences::set('motion', 'on');
        $this->leaves_for([], $this->form($page, ['largertext', 'highcontrast']));
        $this->assertSame('180', preferences::get('size'));
        $this->assertSame('on', preferences::get('motion'));
        $this->assertSame('highcontrast', preferences::get('colour'));
    }

    /**
     * A choice in the panel may load the page again. It is drawn again, with what is on by then, and text that is larger
     * than the box makes it counts as the box ticked: ticking it would make the text smaller.
     */
    public function test_the_page_is_drawn_again_after_a_change_in_the_panel(): void {
        $this->arrive();
        preferences::set('size', '180');
        preferences::set('colour', 'cream');
        tab::note_choice();
        $page = $this->draw();
        $this->assertSame(['largertext'], array_keys(array_filter($this->boxes($page))));
        $this->leaves_for([], $this->form($page, ['largertext']));
        $this->assertSame('180', preferences::get('size'));
        $this->assertSame('cream', preferences::get('colour'));

        $this->leaves_for([], $this->form($page, []));
        $this->assertSame('100', preferences::get('size'));
    }

    /**
     * Only the four boxes are read, each with its one value, and one the administrator locked since is not.
     */
    public function test_only_what_is_offered_is_saved(): void {
        $page = $this->arrive();
        $body = $this->form($page, ['largertext', 'highcontrast', 'size', 'links', 'local_accessibility_font']);
        $body['was'] += ['size' => '100', 'links' => 'default'];
        $this->lock('colour');
        $this->assertSame(self::NEXT, $this->leaves_for([], $body));
        $this->assertEqualsCanonicalizing(
            [question::PREFERENCE, 'local_accessibility_size', 'local_accessibility_initialised', tab::PREFERENCE],
            array_keys($this->kept())
        );

        // Without what the page said was on, there is no telling whether the person changed it.
        preferences::reset();
        $this->leaves_for([], ['sesskey' => sesskey(), 'on' => ['largertext']]);
        $this->assertSame('100', preferences::get('size'));
    }

    /**
     * Once the page was shown the invitation of auth_loginsteps leads straight to the destination, in this session and in
     * any other.
     */
    public function test_it_is_asked_once(): void {
        $this->assertSame(self::URL, $this->ask());
        $this->assertSame(self::URL, $this->ask());
        $this->draw();
        $this->assertNull($this->ask());
        $this->setUser($this->user);
        $this->assertNull($this->ask());
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame(self::URL, $this->ask());
    }

    /**
     * Somebody who chose something in the panel of the registration has found it, and is sent on with nothing noted. That
     * choice enters the account on the first page after the login, which this page may be.
     */
    public function test_who_chose_on_the_form_is_not_asked(): void {
        $this->setUser(null);
        $this->browser->choose(['links' => 'outline'], ['links']);
        @complete_user_login($this->user);
        $this->assertSame(self::URL, $this->ask());
        $this->assertSame(self::NEXT, $this->leaves_for());
        $this->assertSame('outline', preferences::get('links'));
        $this->assertArrayNotHasKey(question::PREFERENCE, $this->kept());
        $this->assertTrue(local\login::take_notice());
    }

    /**
     * What the engine took from the device by itself is nobody's choice: the question is asked, with its box ticked.
     */
    public function test_who_only_has_what_the_device_asked_for_is_asked(): void {
        $this->setUser(null);
        $this->browser->script(engine::COOKIE, ['motion' => 'on']);
        @complete_user_login($this->user);
        $page = $this->arrive();
        $this->assertSame(['lessmovement'], array_keys(array_filter($this->boxes($page))));
    }

    /**
     * The page is never where a new account goes afterwards, even when a login page took it for that: somebody left it, was
     * asked to log in, and another person registered in that browser. Any other destination stays.
     */
    public function test_the_page_does_not_lead_back_to_itself(): void {
        global $SESSION;
        $elsewhere = (new \moodle_url('/course/view.php', ['id' => 7]))->out(false);
        $SESSION->wantsurl = $elsewhere;
        $this->assertSame(self::URL, $this->ask());
        $this->assertSame($elsewhere, $SESSION->wantsurl);
        $SESSION->wantsurl = (new \moodle_url(self::URL, ['theme' => 'boost']))->out(false);
        $this->assertSame(self::URL, $this->ask());
        $this->assertObjectNotHasProperty('wantsurl', $SESSION);
    }

    /**
     * Turning the question off, or taking the last box away, holds for somebody who is on the way to the page.
     */
    public function test_the_site_may_change_its_mind_on_the_way(): void {
        $this->assertSame(self::URL, $this->ask());
        set_config('question', question::OFF, 'local_displayoptions');
        $this->assertSame(self::NEXT, $this->leaves_for());
        set_config('question', question::AFTER_REGISTRATION, 'local_displayoptions');
        $this->lock('size', 'colour', 'font', 'motion');
        $this->assertSame(self::NEXT, $this->leaves_for());
        $this->assertSame([], $this->kept());
    }

    /**
     * The page has the panel, for "See all the options" and the link in the band, and the button on the edge for somebody who
     * used it. It asks nothing else: whether to keep the options on the device is asked on a later page, after a later change,
     * and that a login copied some is told there.
     */
    public function test_the_page_has_the_panel_and_asks_nothing_else(): void {
        global $PAGE, $SESSION;
        $page = $this->arrive();
        $this->assertSame(1, $page->query('//form//a[@href="#' . engine::PANEL_ID . '"]')->length);
        $SESSION->local_displayoptions_tell = true;
        $footer = $this->footer();
        $this->assertStringContainsString('<div id="' . engine::PANEL_ID . '"', $footer);
        $this->assertStringContainsString('data-region="local_displayoptions-tab"', $footer);
        $this->assertStringContainsString('&quot;startsover&quot;:true', $footer);
        preg_match_all('/data-notice="(\w+)"/', $footer, $notices);
        $this->assertSame(['hidden'], $notices[1]);

        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/');
        $footer = $this->footer();
        $this->assertStringContainsString('&quot;startsover&quot;:false', $footer);
        preg_match_all('/data-notice="(\w+)"/', $footer, $notices);
        $this->assertSame(['question', 'keep', 'now', 'hidden', 'copied'], $notices[1]);
    }

    /**
     * What the registration still has to say, such as the username, is said on this page, inside the frame, and once.
     */
    public function test_what_the_registration_has_to_say_is_in_the_frame(): void {
        \core\notification::success('Your username is <b>maria</b>');
        $page = $this->arrive();
        $notice = $page->query('//*[@data-screen="displayoptions"]//*[contains(@class, "alert-success")]');
        $this->assertSame(1, $notice->length);
        $this->assertStringContainsString('Your username is maria', $notice->item(0)->textContent);
        $this->assertSame([], \core\notification::fetch());
    }

    /**
     * The page says what it is, what it keeps and how to erase it, and names no reason to answer.
     */
    public function test_the_page_says_what_it_keeps(): void {
        $page = $this->arrive();
        $text = preg_replace('/\s+/', ' ', $page->document->textContent);
        foreach (
            [
                'Your account is ready', 'One optional question', 'Would you like to adjust how the pages look?',
                'Larger text', 'High contrast', 'Clearer letters', 'Less movement', 'See all the options',
                'We do not ask why', 'To erase it: Preferences, Accessibility options.',
            ] as $words
        ) {
            $this->assertStringContainsString($words, $text);
        }
        $this->assertSame(1, $page->query('//*[@id=//fieldset/@aria-labelledby]')->length);
        $this->assertSame(0, $page->query('//form//input[@type="checkbox"][not(ancestor::label)]')->length);
    }
}
