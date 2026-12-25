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

use core\hook\output\before_footer_html_generation;
use core\hook\output\before_http_headers;
use local_displayoptions\local\device;
use local_displayoptions\local\engine;
use local_displayoptions\output\device_notices;
use local_displayoptions\output\tab;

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
        $data = device::for_script();
        if ($data === null) {
            return;
        }
        // A quiz in a secure window has the engine's own button, and nothing else to look at.
        $isquiet = $page->pagelayout === 'secure';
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
