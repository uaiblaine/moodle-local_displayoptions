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
 * The question theme_dimensions asks, on a site that does not have it.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\hook;

// The real one where it is installed: the tests are the same.
if (!class_exists(display_row::class)) {
    /**
     * As much of it as a listener sees.
     *
     * @package    local_displayoptions
     * @copyright  2026 Anderson Blaine
     * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
     */
    final class display_row {
        /** @var array|null The answer. */
        private ?array $answer = null;

        /**
         * Constructor.
         *
         * @param int $userid The session's user.
         */
        public function __construct(int $userid) {
        }

        /**
         * Keeps the answer.
         *
         * @param string $target The id of an element of the page.
         * @param string $label The words.
         * @param string $value What is in force.
         */
        public function set_row(string $target, string $label, string $value = ''): void {
            $this->answer = ['target' => $target, 'label' => $label, 'value' => $value];
        }

        /**
         * The answer.
         *
         * @return array|null
         */
        public function get_row(): ?array {
            return $this->answer;
        }
    }
}
