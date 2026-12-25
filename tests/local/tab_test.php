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

use core_external\external_api;
use local_accessibility\preferences;
use local_displayoptions\hook_callbacks;
use local_displayoptions\output;
use local_displayoptions\tests\browser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * When the button on the edge of the page is there, and what is kept about it.
 *
 * What it does when it is pressed, dragged or covered is seen in a browser only: tests/behat/tab.feature.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(tab::class)]
#[CoversClass(output\tab::class)]
#[CoversClass(hook_callbacks::class)]
#[CoversFunction('local_displayoptions_user_preferences')]
final class tab_test extends \advanced_testcase {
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
    }

    #[\Override]
    protected function tearDown(): void {
        $_COOKIE = $this->before;
        parent::tearDown();
    }

    /**
     * An account with one option on, as the session's user.
     *
     * @param string|null $place Its preference; null when it never opened the panel.
     * @return \stdClass
     */
    private function account(?string $place): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        preferences::set('size', '150');
        if ($place !== null) {
            set_user_preference(tab::PREFERENCE, $place);
        }
        return $user;
    }

    /**
     * The button in the footer of a page.
     *
     * @return string|null Its first tag; null when the page has none.
     */
    private function button(): ?string {
        return preg_match('/<div class="local_displayoptions-tab [^>]*>/', $this->browser->footer(), $tag) ? $tag[0] : null;
    }

    /**
     * It is shown to an account with an option on, that chose something, and did not hide it.
     */
    public function test_when_it_is_shown(): void {
        $this->account('end-38');
        $shown = $this->button();
        $this->assertStringEndsNotWith(' hidden>', $shown);
        $this->assertStringContainsString('data-side="end"', $shown);
        $this->assertStringContainsString('-tab-height: 38%', $shown);

        // One condition less at a time; the page has it all the same, because an option is turned on without a reload.
        preferences::reset();
        $this->assertStringEndsWith(' hidden>', $this->button());
        preferences::set('size', '150');
        $this->assertStringEndsNotWith(' hidden>', $this->button());
        set_user_preference(tab::PREFERENCE, 'start-60-hidden');
        $this->assertStringEndsWith(' hidden>', $this->button());
        set_user_preference(tab::PREFERENCE, 'start-60');
        $this->assertStringEndsNotWith(' hidden>', $this->button());

        // The engine turned it on because the device asks for it, and the person never opened the panel.
        $this->account(null);
        $this->assertStringEndsWith(' hidden>', $this->button());
    }

    /**
     * It is for an account in its own session, on a page with the panel that is not a quiz in a secure window.
     */
    public function test_who_never_has_it(): void {
        global $PAGE;
        $user = $this->account('end-38');
        $this->assertNotNull($this->button());
        $PAGE->set_pagelayout('secure');
        $this->assertNull($this->button());
        $PAGE->set_pagelayout('embedded');
        $this->assertNull($this->button());
        $PAGE->set_pagelayout('standard');

        $this->setUser(null);
        $this->browser->choose(['size' => '150'], ['size']);
        $this->assertNull($this->button());
        $this->setGuestUser();
        $this->assertNull($this->button());
        $this->setAdminUser();
        \core\session\manager::loginas($user->id, \context_system::instance());
        $this->assertSame(1, engine::count_on());
        $this->assertNull($this->button());
        $this->setUser($user);
        $this->assertNotNull($this->button());
    }

    /**
     * It names how many options are on, in the singular for one.
     */
    public function test_it_says_how_many_are_on(): void {
        $this->account('end-38');
        $this->assertStringContainsString('aria-label="Accessibility options, one on"', $this->browser->footer());
        preferences::set('lineheight', '180');
        preferences::set('wordspacing', '16');
        $footer = $this->browser->footer();
        $this->assertStringContainsString('aria-label="Accessibility options, 2 on"', $footer);
        $this->assertStringContainsString('2 options are on', $footer);
        // The script counts with this: the spacings are one option.
        $of = engine::option_of_each();
        $this->assertSame([$of['lineheight'], $of['lineheight']], [$of['letterspacing'], $of['wordspacing']]);
        $this->assertEqualsCanonicalizing(array_keys(engine::changeable()), array_keys($of));
    }

    /**
     * Values a page may send, or the database hold, one case each.
     *
     * @return array List of [the value, what is kept].
     */
    public static function values(): array {
        return [
            'as the script writes it' => ['start-62', 'start-62'],
            'hidden' => ['end-38-hidden', 'end-38-hidden'],
            'above the highest' => ['end-3', 'end-14'],
            'below the lowest' => ['start-999-hidden', 'start-80-hidden'],
            'no side' => ['left-38', 'end-38'],
            'no height' => ['end-', 'end-38'],
            'a negative height' => ['end--5', 'end-38'],
            'something after it' => ['end-50-hidden-x', 'end-38'],
            'a new line after it' => ["end-50\n", 'end-50'],
            'markup' => ['"><script>', 'end-38'],
            'nothing' => ['', 'end-38'],
        ];
    }

    /**
     * Core's own service keeps the place, cleaned.
     *
     * @param string $sent The value sent.
     * @param string $kept The value kept.
     */
    #[DataProvider('values')]
    public function test_the_place_is_kept_by_cores_service(string $sent, string $kept): void {
        $user = $this->account('start-20');
        $this->assertSame([$kept], $this->send($user, $sent));
        $this->assertSame($kept, get_user_preferences(tab::PREFERENCE, null, $user->id));
    }

    /**
     * Only the account itself keeps it: not somebody who may edit its profile, and not a borrowed session.
     */
    public function test_nobody_else_moves_it(): void {
        $user = $this->account('start-20');
        $this->setAdminUser();
        $this->assertTrue(has_capability('moodle/user:editprofile', \context_user::instance($user->id)));
        $this->assertSame([], $this->send($user, 'end-50'));
        \core\session\manager::loginas($user->id, \context_system::instance());
        $this->assertSame([], $this->send($user, 'end-50'));
        $this->assertSame('start-20', get_user_preferences(tab::PREFERENCE, null, $user->id));
        $this->setUser($user);
        $this->assertSame(['end-50'], $this->send($user, 'end-50'));
    }

    /**
     * Sends the preference as a page does.
     *
     * @param \stdClass $user The account it is about.
     * @param string $value The value.
     * @return array The values core says it saved.
     */
    private function send(\stdClass $user, string $value): array {
        $_POST['sesskey'] = sesskey();
        $answer = external_api::call_external_function('core_user_set_user_preferences', [
            'preferences' => [['name' => tab::PREFERENCE, 'value' => $value, 'userid' => $user->id]],
        ]);
        $this->assertFalse($answer['error']);
        return array_map(
            fn($saved) => get_user_preferences($saved['name'], null, $saved['userid']),
            $answer['data']['saved']
        );
    }

    /**
     * What a visitor chose in the panel and the login copied is a choice of the account; what the engine adopted from
     * the device is not, and draws no button.
     */
    public function test_a_choice_before_the_login_counts(): void {
        foreach (['chosen' => 'end-38', 'adopted' => null] as $how => $expected) {
            $this->setUser(null);
            $this->browser->script('local_accessibility', ['motion' => 'on']);
            if ($how === 'chosen') {
                $this->browser->choose(['motion' => 'on'], ['motion']);
            }
            $user = $this->getDataGenerator()->create_user();
            @complete_user_login(get_complete_user_data('id', $user->id));
            $this->browser->page();
            $this->assertSame(1, engine::count_on(), $how);
            $this->assertSame($expected, get_user_preferences(tab::PREFERENCE), $how);
        }
        // A place the person chose before is not put back to the first.
        $this->setUser($user);
        set_user_preference(tab::PREFERENCE, 'start-70-hidden');
        tab::note_choice();
        $this->assertSame('start-70-hidden', get_user_preferences(tab::PREFERENCE));
    }

    /**
     * In a short window the sheet draws the button nearer the middle than its height says, and the script, which says
     * when a move does nothing, has to know the same two ends.
     */
    public function test_the_script_knows_the_ends_of_the_sheet(): void {
        $root = dirname(__DIR__, 2);
        $ends = '/clamp\((\d+)rem, .*?calc\(100% - (\d+)rem\)\)/';
        $this->assertSame(1, preg_match($ends, file_get_contents("$root/styles.css"), $sheet));
        $ends = '/\{top: (\d+), bottom: (\d+)\}/';
        $this->assertSame(1, preg_match($ends, file_get_contents("$root/amd/src/tab.js"), $script));
        $this->assertSame(array_slice($sheet, 1), array_slice($script, 1));
    }

    /**
     * Brought back, it is where it was; one that is not hidden is left alone.
     */
    public function test_show_brings_it_back_where_it_was(): void {
        $this->account('start-70-hidden');
        $this->assertTrue(tab::show());
        $this->assertSame('start-70', get_user_preferences(tab::PREFERENCE));
        $this->assertFalse(tab::show());
        $this->account(null);
        $this->assertFalse(tab::show());
        $this->assertNull(get_user_preferences(tab::PREFERENCE));
    }
}
