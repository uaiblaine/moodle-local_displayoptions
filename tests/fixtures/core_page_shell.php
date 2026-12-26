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
 * The frame auth_loginsteps lends to the pages of other plugins, on a site that does not have it.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_loginsteps\output;

// The real one where it is installed: the tests are the same.
if (!class_exists(core_page_shell::class)) {
    /**
     * As much of it as a page needs, for the template in fixtures/loginsteps.
     *
     * @package    local_displayoptions
     * @copyright  2026 Anderson Blaine
     * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
     */
    class core_page_shell implements \templatable {
        /**
         * Constructor.
         *
         * @param string $screen The screen's name.
         * @param string $title The heading, plain.
         * @param string $subtitle The line under it, plain.
         * @param string $glyph A core icon.
         * @param string $contenthtml The page's own markup.
         */
        public function __construct(
            /** @var string The screen's name. */
            protected readonly string $screen,
            /** @var string The heading. */
            protected readonly string $title,
            /** @var string The line under it. */
            protected readonly string $subtitle,
            /** @var string A core icon. */
            protected readonly string $glyph,
            /** @var string The page's own markup. */
            protected readonly string $contenthtml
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
                'screen' => $this->screen,
                'shell' => ['title' => $this->title, 'subtitle' => $this->subtitle],
                'contenthtml' => $this->contenthtml,
            ];
        }
    }
}
