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

/**
 * Hook callbacks.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\output\before_http_headers::class,
        'callback' => [\local_displayoptions\hook_callbacks::class, 'before_http_headers'],
        // Before the engine's own callback (100): it tells its script whether the account has ever had an option, and
        // a copy made at login has to be there by then, or the script lays the device's settings over it.
        'priority' => 200,
    ],
    [
        'hook' => \core\hook\output\before_html_attributes::class,
        'callback' => [\local_displayoptions\hook_callbacks::class, 'before_html_attributes'],
        // The engine's own: after Boost's (100), which names Light or Dark first.
        'priority' => 50,
    ],
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => [\local_displayoptions\hook_callbacks::class, 'before_standard_head_html_generation'],
    ],
    [
        'hook' => \core\hook\output\before_standard_top_of_body_html_generation::class,
        'callback' => [\local_displayoptions\hook_callbacks::class, 'before_standard_top_of_body_html_generation'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_displayoptions\hook_callbacks::class, 'before_footer_html_generation'],
        // Before the engine's own callback (100): what hides its floating button has to come before the button.
        'priority' => 200,
    ],
    // Core never calls the three below on a site without the plugin that asks.
    [
        'hook' => \auth_loginsteps\hook\band_link::class,
        'callback' => [\local_displayoptions\hook_callbacks::class, 'band_link'],
    ],
    [
        'hook' => \auth_loginsteps\hook\new_account_step::class,
        'callback' => [\local_displayoptions\hook_callbacks::class, 'new_account_step'],
    ],
    [
        'hook' => \theme_dimensions\hook\display_row::class,
        'callback' => [\local_displayoptions\hook_callbacks::class, 'display_row'],
    ],
];
