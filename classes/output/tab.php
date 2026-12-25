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
use local_displayoptions\local\tab as place;

/**
 * The tab on the edge of the page and its menu.
 *
 * It is in the page of every account, hidden while there is nothing to show, because an option can be turned on without
 * loading another page.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tab implements \renderable, \templatable {
    /**
     * Constructor.
     *
     * @param array $place What {@see place::for_script()} returned.
     */
    public function __construct(
        /** @var array Where the person put it, and whether they ever chose anything. */
        private readonly array $place,
    ) {
    }

    /**
     * The template's context.
     *
     * @param \renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $count = engine::count_on();
        return [
            'isshown' => $count > 0 && $this->place['isknown'] && !$this->place['ishidden'],
            'side' => $this->place['side'],
            'menuside' => $this->place['side'] === 'end' ? 'start' : 'end',
            'height' => $this->place['height'],
            'panelid' => engine::PANEL_ID,
            'label' => $count === 1
                ? get_string('tablabelone', 'local_displayoptions')
                : get_string('tablabel', 'local_displayoptions', $count),
            'heading' => $count === 1
                ? get_string('optionsonone', 'local_displayoptions')
                : get_string('optionson', 'local_displayoptions', $count),
        ];
    }
}
