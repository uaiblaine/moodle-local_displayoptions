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

use local_displayoptions\local\device;
use local_displayoptions\local\engine;
use local_displayoptions\local\question;
use local_displayoptions\local\tab;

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
        $iskept = device::is_kept_for_account();
        $buttons = [];
        if (!$iskept && $count > 0 && device::can_keep()) {
            $buttons[] = $this->button('keep', get_string('keepondevice', 'local_displayoptions'), $output);
        }
        if ($iskept) {
            $buttons[] = $this->button('forget', get_string('stopkeeping', 'local_displayoptions'), $output);
        }
        if ($iskept || tab::get() || engine::account_has_options()) {
            $buttons[] = $this->button('deleteall', get_string('deleteall', 'local_displayoptions'), $output);
        }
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
            'turnalloff' => $count > 0
                ? $this->button('turnalloff', get_string('turnalloff', 'local_displayoptions'), $output)
                : null,
            'showtab' => (tab::get()['ishidden'] ?? false)
                ? $this->button('showtab', get_string('showtab', 'local_displayoptions'), $output)
                : null,
            'device' => match (true) {
                $iskept => get_string('devicekept', 'local_displayoptions', device::DAYS),
                device::can_keep() => get_string('devicenotkept', 'local_displayoptions'),
                default => '',
            },
            'wasasked' => question::was_shown(),
            'hasbuttons' => (bool) $buttons,
            'buttons' => $buttons,
        ];
    }

    /**
     * A button that sends an action to the page. The session's key goes in the form's body.
     *
     * @param string $action The action, as preferences.php knows it.
     * @param string $label The button's name.
     * @param \renderer_base $output The renderer.
     * @return \stdClass The context of core/single_button.
     */
    private function button(string $action, string $label, \renderer_base $output): \stdClass {
        $url = new \moodle_url($this->url, ['action' => $action]);
        return (new \single_button($url, $label, 'post', \single_button::BUTTON_SECONDARY))->export_for_template($output);
    }
}
