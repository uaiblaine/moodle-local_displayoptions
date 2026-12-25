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

namespace local_displayoptions\output;

use local_displayoptions\local\engine;

/**
 * What the page in Preferences shows about the current user's options.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preferences_page implements \renderable, \templatable {
    /**
     * Constructor.
     *
     * @param \moodle_url $url The page's own address, where "Turn all off" is sent.
     */
    public function __construct(
        /** @var \moodle_url The page's own address. */
        private readonly \moodle_url $url,
    ) {
    }

    /**
     * The template's context.
     *
     * @param \renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        if (!engine::is_available()) {
            return ['available' => false];
        }
        $options = engine::options_on();
        $count = count($options);
        // The key goes in the form's body: single_button adds it to a form that posts.
        $button = new \single_button(
            new \moodle_url($this->url, ['turnalloff' => 1]),
            get_string('turnalloff', 'local_displayoptions'),
            'post',
            \single_button::BUTTON_SECONDARY
        );
        return [
            'available' => true,
            'panelid' => engine::PANEL_ID,
            'heading' => match ($count) {
                0 => get_string('optionsonnone', 'local_displayoptions'),
                1 => get_string('optionsonone', 'local_displayoptions'),
                default => get_string('optionson', 'local_displayoptions', $count),
            },
            'hasoptions' => $count > 0,
            'options' => $options,
            'turnalloff' => $count > 0 ? $button->export_for_template($output) : null,
        ];
    }
}
