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
 * A link to the options, on a page for somebody who is not logged in.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class entry implements \renderable, \templatable {
    /**
     * Constructor.
     *
     * @param bool $isinnavbar Whether it goes in the navbar; on the login page otherwise.
     */
    public function __construct(
        /** @var bool Whether it goes in the navbar. */
        private readonly bool $isinnavbar,
    ) {
    }

    /**
     * The template's context.
     *
     * @param \renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        return [
            'isinnavbar' => $this->isinnavbar,
            'target' => engine::PANEL_ID,
            'label' => get_string('entry', 'local_displayoptions'),
        ];
    }
}
