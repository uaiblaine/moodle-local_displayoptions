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
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * What the adapter answers about the options of the current user.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(engine::class)]
final class engine_test extends \advanced_testcase {
    /**
     * Every test starts with an account that has chosen nothing.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
    }

    /**
     * The adapter reports no engine.
     *
     * @param string $why What took the engine away.
     */
    private function assert_no_engine(string $why): void {
        $this->assertFalse(engine::is_available(), $why);
        $this->assertSame([], engine::options_on(), $why);
        $this->assertSame(0, engine::count_on(), $why);
        $this->assertFalse(engine::turn_all_off(), $why);
    }

    /**
     * Turn features on or off for the whole site, as the engine's own page of features does.
     *
     * @param int $enabled 1 or 0.
     */
    private function set_every_feature(int $enabled): void {
        global $DB;
        $DB->set_field('local_accessibility_widgets', 'enabled', $enabled);
        \cache::make('local_accessibility', 'enabled')->purge();
    }

    /**
     * An engine switched off, not installed, being upgraded or left with no feature is no engine, and the options an
     * account has are kept; with everything back, they are on again.
     */
    public function test_no_engine_is_a_quiet_answer(): void {
        global $CFG;
        preferences::set('align', 'left');
        $this->assertTrue(engine::is_available());
        $this->assertSame(1, engine::count_on());

        $CFG->local_accessibility_disabled = true;
        $this->assert_no_engine('switched off in config.php');
        unset($CFG->local_accessibility_disabled);

        $version = get_config('local_accessibility', 'version');
        unset_config('version', 'local_accessibility');
        $this->assert_no_engine('not installed');
        set_config('version', $version, 'local_accessibility');

        $CFG->upgraderunning = time() + 60;
        $this->assert_no_engine('being upgraded');
        unset($CFG->upgraderunning);

        $this->set_every_feature(0);
        $this->assert_no_engine('no feature enabled');
        $this->set_every_feature(1);

        $this->assertTrue(engine::is_available());
        $this->assertSame(1, engine::count_on());
    }

    /**
     * An engine that lost a member the adapter calls, or whose classes are not there, is no engine.
     */
    public function test_an_engine_the_adapter_does_not_know_is_no_engine(): void {
        $this->assertSame([], engine::missing_members());
        $this->assertTrue(engine::is_available());

        $lost = [preferences::class => ['get', 'nosuchmethod'], '\local_accessibility\nosuchclass' => ['get']];
        $this->assertSame(
            ['local_accessibility\preferences::nosuchmethod()', '\local_accessibility\nosuchclass::get()'],
            engine::missing_members($lost)
        );
        $this->assertFalse(engine::is_available($lost));
    }

    /**
     * An option is on when it differs from the site's default, with the engine's own words, in the site's order.
     */
    public function test_an_option_is_on_when_it_differs_from_the_site_default(): void {
        $this->assertSame([], engine::options_on());

        preferences::set('size', '150');
        preferences::set('links', 'underline');
        $this->assertSame([
            ['id' => 'size', 'label' => 'Text size', 'value' => '150%'],
            ['id' => 'links', 'label' => 'Links', 'value' => 'Underlined'],
        ], engine::options_on());
        $this->assertSame(2, engine::count_on());

        // The site takes the same value as its default: nothing of the person's own is left in it.
        set_config('default_size', '150', 'local_accessibility');
        $this->assertSame(['links'], array_column(engine::options_on(), 'id'));

        // The site's default is no choice of the person's either.
        set_config('default_align', 'right', 'local_accessibility');
        $this->assertSame('right', preferences::get('align'));
        $this->assertSame(['links'], array_column(engine::options_on(), 'id'));
    }

    /**
     * What an administrator locked or turned off is not on, whatever the account had chosen.
     */
    public function test_locked_and_disabled_features_are_not_on(): void {
        global $DB;
        preferences::set('align', 'left');
        preferences::set('links', 'underline');
        $this->assertSame(2, engine::count_on());

        set_config('lock_align', 1, 'local_accessibility');
        $this->assertSame(['links'], array_column(engine::options_on(), 'id'));

        $DB->set_field('local_accessibility_widgets', 'enabled', 0, ['name' => 'links']);
        \cache::make('local_accessibility', 'enabled')->purge();
        $this->assertTrue(engine::is_available());
        $this->assertSame([], engine::options_on());
    }

    /**
     * The three spacings are one option, which names the ones that are on.
     */
    public function test_spacing_is_one_option(): void {
        preferences::set('lineheight', '180');
        preferences::set('wordspacing', '16');
        $this->assertSame(
            [['id' => 'spacing', 'label' => 'Spacing', 'value' => 'Line 1.8 · Word 0.16']],
            engine::options_on()
        );

        preferences::set('letterspacing', '12');
        $this->assertSame(1, engine::count_on());
        $this->assertSame('Line 1.8 · Letter 0.12 · Word 0.16', engine::options_on()[0]['value']);
    }

    /**
     * The answer is about the session's user: another account's options are not in it.
     */
    public function test_the_answer_is_about_the_current_user(): void {
        global $USER;
        $first = $USER;
        preferences::set('align', 'left');
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame(0, engine::count_on());
        $this->setUser($first);
        $this->assertSame(1, engine::count_on());
    }

    /**
     * Turning all off clears this account's options, colours of its own included, and nobody else's.
     */
    public function test_turn_all_off_clears_this_account_only(): void {
        global $DB;
        $other = $this->getDataGenerator()->create_user();
        set_user_preference('local_accessibility_align', 'left', $other);
        preferences::set('align', 'left');
        preferences::set('lineheight', '180');
        $scheme = \local_accessibility\colour\scheme::custom('#ffffff', '#000000', '#0000ee', true);
        preferences::set_custom_scheme($scheme);
        $this->assertSame(3, engine::count_on());

        $this->assertTrue(engine::turn_all_off());
        $this->assertSame([], engine::options_on());
        $this->assertNull(preferences::custom_scheme());
        $this->assertTrue($DB->record_exists('user_preferences', [
            'userid' => $other->id,
            'name' => 'local_accessibility_align',
        ]));
    }

    /**
     * What a login wrote is taken back, and what the person changed since stays.
     */
    public function test_take_back_leaves_what_was_changed_since(): void {
        set_user_preference('theme_boost_colourmode', 'dark');
        set_config('enablecolourmodes', 1, 'theme_boost');
        $colours = ['bg' => '#fff8e1', 'text' => '#222222', 'link' => '#003366', 'exact' => false];
        $choice = ['size' => '150', 'align' => 'left', 'colour' => 'custom', 'custom' => $colours];

        $saved = engine::save_choice($choice);
        $this->assertSame(3, engine::count_on());
        // Choosing a colour makes the engine forget core's own Light or Dark.
        $this->assertNull(get_user_preferences('theme_boost_colourmode'));
        engine::take_back($saved);
        $this->assertSame([], engine::choice_in_account());
        $this->assertFalse(engine::account_has_options());
        $this->assertSame('dark', get_user_preferences('theme_boost_colourmode'));

        $saved = engine::save_choice($choice);
        preferences::set('align', 'right');
        $mine = ['v' => 1, 'bg' => '#000000', 'text' => '#ffffff', 'link' => '#ffff00', 'exact' => true];
        preferences::set_custom_scheme(\local_accessibility\colour\scheme::from_json(json_encode($mine)));
        engine::take_back($saved);
        $left = engine::choice_in_account();
        $this->assertArrayNotHasKey('size', $left);
        $this->assertSame('right', $left['align']);
        $this->assertSame('#000000', $left['custom']['bg']);
    }

    /**
     * An option the administrator locks between the reading and the writing is refused by the engine, and stops
     * neither the others nor the page.
     */
    public function test_a_refused_option_does_not_stop_the_others(): void {
        set_config('lock_align', 1, 'local_accessibility');
        $saved = engine::save_choice(['align' => 'left', 'size' => '150', 'links' => 'nosuchvalue']);
        $this->assertSame(['size' => '150'], $saved['choice']);
        $this->assertSame(['size' => '150'], engine::choice_in_account());
        $this->assertNull(get_user_preferences('local_accessibility_align'));
        // One that is locked since is left where it is.
        set_config('lock_size', 1, 'local_accessibility');
        engine::take_back($saved);
        $this->assertSame('150', get_user_preferences('local_accessibility_size'));
    }

    /**
     * A visitor and the guest have no account to clear, and are not told that something was turned off.
     */
    public function test_turn_all_off_is_for_an_account(): void {
        $this->assertTrue(engine::turn_all_off());
        $this->setGuestUser();
        $this->assertTrue(engine::is_available());
        $this->assertFalse(engine::turn_all_off());
        $this->setUser(null);
        $this->assertFalse(engine::turn_all_off());
    }

    /**
     * A box is offered while the person may change its option here, the site has its value, and nobody has it by default.
     */
    public function test_a_box_is_offered_where_it_does_something(): void {
        $all = array_keys(engine::BOXES);
        $this->assertSame($all, array_keys(engine::boxes()));

        set_config('lock_motion', 1, 'local_accessibility');
        $this->assertSame(array_slice($all, 0, 3), array_keys(engine::boxes()));
        unset_config('lock_motion', 'local_accessibility');

        // The site took this font out of its list.
        set_config('fonts_available', 'lexend', 'local_accessibility');
        $this->assertNotContains('clearerletters', array_keys(engine::boxes()));
        unset_config('fonts_available', 'local_accessibility');

        // Everybody has larger text already, and at 120 % not yet.
        set_config('default_size', '140', 'local_accessibility');
        $this->assertNotContains('largertext', array_keys(engine::boxes()));
        set_config('default_size', '120', 'local_accessibility');
        $this->assertSame(['value' => '120', 'isticked' => false], engine::boxes()['largertext']);

        $this->set_every_feature(0);
        $this->assertSame([], engine::boxes());
    }

    /**
     * Taking a tick away gives the option the site's default, whatever it is.
     */
    public function test_a_box_without_its_tick_is_the_site_default(): void {
        set_config('default_size', '120', 'local_accessibility');
        preferences::set('size', '130');
        $this->assertTrue(engine::boxes()['largertext']['isticked']);
        $this->assertTrue(engine::answer_boxes(['largertext' => '130'], []));
        $this->assertSame('120', preferences::get('size'));
        $this->assertFalse(engine::answer_boxes(['largertext' => '120'], []));
    }
}
