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

use auth_loginsteps\hook\band_link;
use auth_loginsteps\hook\new_account_step;
use core\hook\output\before_footer_html_generation;
use core\hook\output\before_html_attributes;
use core\hook\output\before_http_headers;
use core\hook\output\before_standard_head_html_generation;
use core\hook\output\before_standard_top_of_body_html_generation;
use local_displayoptions\local\device;
use local_displayoptions\local\engine;
use local_displayoptions\local\entries;
use local_displayoptions\local\login_screens;
use local_displayoptions\local\question;
use local_displayoptions\output\device_notices;
use local_displayoptions\output\entry;
use local_displayoptions\output\tab;
use theme_dimensions\hook\display_row;

/**
 * What this plugin does on every page of the site.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Sets how long this device keeps the options, and completes a login, before the page is sent.
     *
     * @param before_http_headers $hook The hook.
     */
    public static function before_http_headers(before_http_headers $hook): void {
        if (self::is_installed()) {
            device::on_page();
            login_screens::draw($hook);
        }
    }

    /**
     * Puts the options that are on in the html tag of a screen of auth_loginsteps.
     *
     * @param before_html_attributes $hook The hook.
     */
    public static function before_html_attributes(before_html_attributes $hook): void {
        if (self::is_installed()) {
            login_screens::draw($hook);
        }
    }

    /**
     * Adds what the options need in the head of a screen of auth_loginsteps.
     *
     * @param before_standard_head_html_generation $hook The hook.
     */
    public static function before_standard_head_html_generation(before_standard_head_html_generation $hook): void {
        if (self::is_installed()) {
            login_screens::draw($hook);
        }
    }

    /**
     * Puts the entry on the login page, before the form in the reading order.
     *
     * @param before_standard_top_of_body_html_generation $hook The hook.
     */
    public static function before_standard_top_of_body_html_generation(
        before_standard_top_of_body_html_generation $hook
    ): void {
        if (self::is_installed() && entries::take_login($hook->renderer->get_page())) {
            $hook->add_html($hook->renderer->render(new entry(false)));
        }
    }

    /**
     * The entry in the navbar, for somebody who is not logged in.
     *
     * @param \renderer_base $renderer The renderer of the page.
     * @return string HTML; empty for an account, and on a page without the panel.
     */
    public static function navbar(\renderer_base $renderer): string {
        return self::is_installed() && entries::take_navbar($renderer->get_page()) ? $renderer->render(new entry(true)) : '';
    }

    /**
     * Gives the band of a screen of auth_loginsteps its link.
     *
     * @param band_link $hook The hook.
     */
    public static function band_link(band_link $hook): void {
        if (self::is_installed()) {
            entries::answer_band($hook);
        }
    }

    /**
     * Gives auth_loginsteps the page to show somebody who has just created an account.
     *
     * @param new_account_step $hook The hook.
     */
    public static function new_account_step(new_account_step $hook): void {
        if (self::is_installed()) {
            question::answer_step($hook);
        }
    }

    /**
     * Gives the profile layer of theme_dimensions its row.
     *
     * @param display_row $hook The hook.
     */
    public static function display_row(display_row $hook): void {
        if (self::is_installed()) {
            entries::answer_row($hook);
        }
    }

    /**
     * Adds the script and its notices to a page that has the engine's panel.
     *
     * @param before_footer_html_generation $hook The hook.
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        $page = $hook->renderer->get_page();
        if (!self::is_installed() || !engine::is_on_page($page)) {
            return;
        }
        if (entries::has($page)) {
            // Before the engine's own HTML: the rule in styles.css hides the floating button that comes after this. The
            // script takes the class away while no link is in sight.
            $hook->add_html('<div class="local_displayoptions-has-entry" hidden></div>');
            $page->requires->js_call_amd('local_displayoptions/entry', 'init', [engine::PANEL_ID, engine::EVENT_OPEN]);
        }
        login_screens::draw($hook);
        $data = device::for_script();
        if ($data === null) {
            return;
        }
        // A quiz in a secure window has the engine's own button, and nothing else to look at.
        $isquiet = $page->pagelayout === 'secure';
        // The page of the question asks one thing, and what is chosen there is not asked about on the page after it.
        $data['startsover'] = $page->pagetype === question::PAGE_TYPE;
        // The name of the note the script writes once the question was shown on this page.
        $data['asked'] = question::is_due_on($page) ? question::PREFERENCE : null;
        $hook->add_html($hook->renderer->render(new device_notices($data, !$isquiet)));
        $page->requires->js_call_amd('local_displayoptions/device', 'init');
        if ($data['account'] && !$isquiet) {
            $hook->add_html($hook->renderer->render(new tab($data['tab'])));
            $page->requires->js_call_amd('local_displayoptions/tab', 'init');
        }
    }

    /**
     * Whether the plugin can be used: core loads these callbacks while the site or the plugin is being installed.
     *
     * @return bool
     */
    private static function is_installed(): bool {
        global $CFG;
        return !during_initial_install() && empty($CFG->upgraderunning) && get_config('local_displayoptions', 'version');
    }
}
