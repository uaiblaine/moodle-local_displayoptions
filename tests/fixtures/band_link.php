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
 * The question auth_loginsteps asks, on a site that does not have it.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_loginsteps\hook;

// The real one where it is installed: the tests are the same.
if (!class_exists(band_link::class)) {
    /**
     * As much of it as a listener sees.
     *
     * @package    local_displayoptions
     * @copyright  2026 Anderson Blaine
     * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
     */
    final class band_link {
        /** @var array|null The answer. */
        private ?array $answer = null;

        /**
         * Constructor.
         *
         * @param string $screen The name of the screen.
         */
        public function __construct(string $screen) {
        }

        /**
         * Keeps the answer, unless its words are too long.
         *
         * @param string $target The id of an element of the page.
         * @param string $label The words.
         */
        public function set_link(string $target, string $label): void {
            if (\core_text::strlen($label) <= 60) {
                $this->answer = ['target' => $target, 'label' => $label];
            }
        }

        /**
         * The answer.
         *
         * @return array|null
         */
        public function get_link(): ?array {
            return $this->answer;
        }
    }
}
