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

use auth_loginsteps\hook\band_link;
use core\di;
use core\hook\manager;
use core\hook\output\before_footer_html_generation;
use core\hook\output\before_html_attributes;
use core\hook\output\before_standard_head_html_generation;
use core\hook\output\before_standard_top_of_body_html_generation;
use local_accessibility\local\fonts;
use local_accessibility\preferences;
use local_displayoptions\hook_callbacks;
use local_displayoptions\output;
use local_displayoptions\tests\browser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\hook\display_row;

/**
 * Which pages have a way into the options for people without a user menu, and which of them still need the engine's
 * floating button.
 *
 * Every test asks through the site's hooks, as a page does. What the link opens is seen in a browser only:
 * tests/behat/entries.feature.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(entries::class)]
#[CoversClass(login_screens::class)]
#[CoversClass(engine::class)]
#[CoversClass(output\entry::class)]
#[CoversClass(hook_callbacks::class)]
#[CoversFunction('local_displayoptions_render_navbar_output')]
final class entries_test extends \advanced_testcase {
    /** @var string The tag every entry starts with. */
    private const ENTRY = '/<div class="local_displayoptions-(login|navbar)" data-region="local_displayoptions-entry">/';

    /** @var array Core's cookies before the test. */
    private array $before;

    /** @var browser The browser. */
    private browser $browser;

    #[\Override]
    public static function setUpBeforeClass(): void {
        parent::setUpBeforeClass();
        require_once(dirname(__DIR__) . '/fixtures/band_link.php');
        require_once(dirname(__DIR__) . '/fixtures/display_row.php');
    }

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
        fonts::reset_cache();
        parent::tearDown();
    }

    /**
     * Starts a page.
     *
     * @param string $layout Its layout.
     * @param string $type Its page type, as core makes it from the address.
     */
    private function open(string $layout, string $type = 'course-index'): void {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/');
        $PAGE->set_pagetype($type);
        $PAGE->set_pagelayout($layout);
    }

    /**
     * The attributes of the html tag that plugins add.
     *
     * @return array
     */
    private function attributes(): array {
        global $PAGE;
        $hook = new before_html_attributes($PAGE->get_renderer('core'));
        di::get(manager::class)->dispatch($hook);
        return $hook->get_attributes();
    }

    /**
     * What plugins add to the head.
     *
     * @return string
     */
    private function head(): string {
        global $PAGE;
        $hook = new before_standard_head_html_generation($PAGE->get_renderer('core'));
        di::get(manager::class)->dispatch($hook);
        return $hook->get_output();
    }

    /**
     * What plugins add at the start of the body.
     *
     * @return string
     */
    private function top(): string {
        global $PAGE;
        $hook = new before_standard_top_of_body_html_generation($PAGE->get_renderer('core'), '');
        di::get(manager::class)->dispatch($hook);
        return $hook->get_output();
    }

    /**
     * What plugins add to the navbar.
     *
     * @return string
     */
    private function navbar(): string {
        global $PAGE;
        return $PAGE->get_renderer('core')->navbar_plugin_output();
    }

    /**
     * The link of the band of auth_loginsteps.
     *
     * @return array|null
     */
    private function band(): ?array {
        $hook = new band_link('signin');
        di::get(manager::class)->dispatch($hook);
        return $hook->get_link();
    }

    /**
     * The row of the profile layer of theme_dimensions.
     *
     * @return array|null
     */
    private function row(): ?array {
        global $USER;
        $hook = new display_row((int) $USER->id);
        di::get(manager::class)->dispatch($hook);
        return $hook->get_row();
    }

    /**
     * Asserts what the end of the page has.
     *
     * @param int $panels How many panels.
     * @param bool $ishidden Whether the engine's floating button is hidden: it comes after the mark the style reads.
     */
    private function assert_end(int $panels, bool $ishidden): void {
        $html = $this->browser->footer();
        $this->assertSame($panels, substr_count($html, 'id="' . engine::PANEL_ID . '"'));
        $this->assertSame($panels, substr_count($html, 'class="local-accessibility-launcher '));
        $this->assertSame((int) $ishidden, preg_match('/local_displayoptions-has-entry.*local-accessibility-launcher /s', $html));
        $this->assertSame((int) $ishidden, substr_count($html, 'local_displayoptions-has-entry'));
    }

    /**
     * A screen of auth_loginsteps has the options, the panel and the link, though its layout is one the engine leaves
     * alone; no other page of that layout has any of them.
     */
    public function test_a_login_screen_has_the_panel(): void {
        global $PAGE;
        // A font of the site, which the engine names in the head.
        get_file_storage()->create_file_from_string(['contextid' => \context_system::instance()->id,
            'component' => 'local_accessibility', 'filearea' => 'fonts', 'itemid' => 0, 'filepath' => '/',
            'filename' => 'MyFont-Regular.woff2'], 'font data');
        fonts::reset_cache();
        $this->browser->choose(['size' => '150', 'font' => 'up_myfont'], ['size', 'font']);

        $this->open('embedded', 'auth-loginsteps-signin');
        $this->browser->page();
        $this->assertStringContainsString('local_accessibility/panel', $PAGE->requires->get_end_code());
        $this->assertSame('150', $this->attributes()['data-a11y-size'] ?? null);
        $this->assertStringContainsString('up_myfont', $this->head());
        $this->assertSame(['target' => engine::PANEL_ID, 'label' => 'Accessibility'], $this->band());
        $this->assert_end(1, true);
        $this->assertSame('embedded', $PAGE->pagelayout);

        foreach ([['embedded', 'h5p-embed'], ['popup', 'auth-loginsteps-signin'], ['embedded', 'auth-loginstepsother']] as $page) {
            $this->open(...$page);
            $this->browser->page();
            $this->assertStringNotContainsString('local_accessibility/panel', $PAGE->requires->get_end_code());
            $this->assertArrayNotHasKey('data-a11y-size', $this->attributes());
            $this->assertStringNotContainsString('up_myfont', $this->head());
            $this->assertNull($this->band());
            $this->assert_end(0, false);
        }
    }

    /**
     * On these screens too, a colour of the engine is said after the site's own Light or Dark, which it replaces.
     */
    public function test_a_colour_has_the_last_word_on_a_login_screen(): void {
        set_config('enablecolourmodes', 1, 'theme_boost');
        $_COOKIE[device::COLOUR_MODE] = 'light';
        $this->open('embedded', 'auth-loginsteps-signin');
        $this->assertSame('light', $this->attributes()['data-bs-theme']);
        $this->browser->choose(['colour' => 'highcontrast'], ['colour']);
        $this->open('embedded', 'auth-loginsteps-signin');
        $this->assertSame('dark', $this->attributes()['data-bs-theme']);
    }

    /**
     * A page the engine serves by itself is not drawn twice.
     */
    public function test_a_page_of_the_plugin_with_the_panel_has_one(): void {
        global $PAGE;
        $this->open('login', 'auth-loginsteps-signin-again');
        $this->assertNotNull($this->band());
        $this->assert_end(1, true);
        // Asked for by name, on a page the engine does not leave alone and on one it does.
        foreach (['standard' => 0, 'embedded' => 1] as $layout => $panels) {
            $this->open($layout, 'auth-loginsteps-signin');
            $hook = new before_footer_html_generation($PAGE->get_renderer('core'));
            engine::draw($PAGE, $hook);
            $this->assertSame($panels, substr_count($hook->get_output(), 'id="' . engine::PANEL_ID . '"'));
        }
    }

    /**
     * In a course opened inside another system the session gives every page the layout of a frame: no panel can be
     * drawn there, so nothing offers it.
     */
    public function test_a_frame_of_another_system_has_nothing(): void {
        global $SESSION;
        $this->open('embedded', 'auth-loginsteps-signin');
        $this->assertNotNull($this->band());
        $SESSION->forcepagelayout = 'embedded';
        $this->open('embedded', 'auth-loginsteps-signin');
        $this->assertNull($this->band());
        $this->assert_end(0, false);
    }

    /**
     * The band drops words that are too long, which a site's own translation may be. That is no entry: the login page has
     * its own then, and a screen without one keeps the floating button.
     */
    public function test_a_link_the_band_refused_is_no_entry(): void {
        global $CFG;
        $this->open('embedded', 'auth-loginsteps-signin');
        $this->assertNotNull($this->band());

        $folder = $CFG->langlocalroot . '/en_local';
        check_dir_exists($folder);
        $file = $folder . '/local_displayoptions.php';
        file_put_contents($file, "<?php\n\$string['entry'] = '" . str_repeat('Long ', 13) . "';\n");
        get_string_manager()->reset_caches(true);
        try {
            $this->open('embedded', 'auth-loginsteps-signin');
            $this->assertNull($this->band());
            $this->assert_end(1, false);
            $this->open('login', 'login-index');
            $this->assertNull($this->band());
            $this->assertMatchesRegularExpression(self::ENTRY, $this->top());
        } finally {
            unlink($file);
            get_string_manager()->reset_caches(true);
        }
    }

    /**
     * The login page has the entry before the form, unless the band of auth_loginsteps has it: a theme may draw that
     * band on core's login page.
     */
    public function test_the_login_page_has_one_entry(): void {
        $this->open('login', 'login-index');
        $this->assertMatchesRegularExpression(self::ENTRY, $this->top());
        $this->assertSame('', $this->navbar());
        $this->assert_end(1, true);

        $this->open('login', 'login-index');
        $this->assertNotNull($this->band());
        $this->assertDoesNotMatchRegularExpression(self::ENTRY, $this->top());
        $this->assert_end(1, true);

        $this->open('standard');
        $this->assertDoesNotMatchRegularExpression(self::ENTRY, $this->top());
    }

    /**
     * The navbar has it for a visitor and for the guest, as often as the theme prints it. An account has the user menu.
     */
    public function test_the_navbar_is_for_visitors(): void {
        $this->open('standard');
        $entry = $this->navbar();
        $this->assertMatchesRegularExpression(self::ENTRY, $entry);
        $this->assertStringContainsString('href="#' . engine::PANEL_ID . '"', $entry);
        $this->assertStringContainsString('<span>Accessibility</span>', $entry);
        $this->assertSame($entry, $this->navbar());

        $this->setGuestUser();
        $this->open('standard');
        $this->assertMatchesRegularExpression(self::ENTRY, $this->navbar());

        $this->setUser($this->getDataGenerator()->create_user());
        $this->open('standard');
        $this->assertDoesNotMatchRegularExpression(self::ENTRY, $this->navbar());
    }

    /**
     * The engine's floating button goes only where a page has an entry. In a quiz in a secure window, and in any page
     * whose navbar the theme leaves out, it is the only way in.
     */
    public function test_the_floating_button_stays_where_it_is_the_only_way(): void {
        $this->open('secure', 'mod-quiz-attempt');
        $this->assert_end(1, false);

        $this->open('standard');
        $this->assert_end(1, false);
        $this->open('standard');
        $this->navbar();
        $this->assert_end(1, true);
    }

    /**
     * The row says how many options are on, and only that: nothing when none is.
     *
     * It is asked on every page of every account, so it reads nothing the page has not read.
     */
    public function test_the_row_says_how_many_are_on(): void {
        global $DB;
        $this->setUser($this->getDataGenerator()->create_user());
        $this->open('standard');
        $row = ['target' => engine::PANEL_ID, 'label' => 'Accessibility options'];
        $this->assertSame($row + ['value' => ''], $this->row());
        preferences::set('size', '150');
        $this->assertSame($row + ['value' => 'One on'], $this->row());
        preferences::set('links', 'outline');
        $reads = $DB->perf_get_reads();
        $this->assertSame($row + ['value' => '2 on'], $this->row());
        $this->assertSame($reads, $DB->perf_get_reads());

        $this->open('popup');
        $this->assertNull($this->row());
    }

    /**
     * Without an engine nothing is offered, on any page.
     */
    public function test_no_engine_no_entry(): void {
        global $CFG, $DB;
        $assertnothing = function (): void {
            $this->open('embedded', 'auth-loginsteps-signin');
            $this->assertNull($this->band());
            $this->open('login', 'login-index');
            $this->assertDoesNotMatchRegularExpression(self::ENTRY, $this->top());
            $this->open('standard');
            $this->assertDoesNotMatchRegularExpression(self::ENTRY, $this->navbar());
            $this->assertNull($this->row());
            $this->assert_end(0, false);
        };
        $CFG->local_accessibility_disabled = true;
        $assertnothing();
        unset($CFG->local_accessibility_disabled);

        // The engine would still draw on these pages, had it anything to offer.
        $DB->set_field('local_accessibility_widgets', 'enabled', 0);
        \cache::make('local_accessibility', 'enabled')->purge();
        $assertnothing();
    }

    /**
     * The words fit where they are asked for: the two plugins drop an answer that is longer.
     *
     * @param string $language The language.
     */
    #[DataProvider('languages')]
    public function test_the_words_fit(string $language): void {
        $string = [];
        require(dirname(__DIR__, 2) . "/lang/$language/local_displayoptions.php");
        $this->assertLessThanOrEqual(60, \core_text::strlen($string['entry']));
        $this->assertLessThanOrEqual(100, \core_text::strlen($string['preferencespage']));
        $this->assertLessThanOrEqual(50, \core_text::strlen($string['rowone']));
        $this->assertLessThanOrEqual(50, \core_text::strlen(str_replace('{$a}', '16', $string['rowmany'])));
    }

    /**
     * The languages of this plugin's package; the directory's has English alone.
     *
     * @return array
     */
    public static function languages(): array {
        $cases = [];
        foreach (glob(dirname(__DIR__, 2) . '/lang/*', GLOB_ONLYDIR) as $folder) {
            $cases[basename($folder)] = [basename($folder)];
        }
        return $cases;
    }
}
