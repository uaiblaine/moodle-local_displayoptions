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
 * The question auth_loginsteps asks after it creates an account, on a site that does not have it.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_loginsteps\hook;

// The real one where it is installed: the tests are the same.
if (!class_exists(new_account_step::class)) {
    /**
     * As much of it as a listener sees.
     *
     * @package    local_displayoptions
     * @copyright  2026 Anderson Blaine
     * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
     */
    final class new_account_step {
        /** @var \moodle_url|null The answer. */
        private ?\moodle_url $step = null;

        /**
         * Constructor.
         *
         * @param int $userid The new account.
         * @param \moodle_url $next Where the listener's page sends the person when done.
         */
        public function __construct(
            /** @var int The new account. */
            private readonly int $userid,
            /** @var \moodle_url Where the listener's page sends the person when done. */
            private readonly \moodle_url $next
        ) {
        }

        /**
         * The new account.
         *
         * @return int
         */
        public function get_userid(): int {
            return $this->userid;
        }

        /**
         * Where the listener's page sends the person when done.
         *
         * @return \moodle_url
         */
        public function get_next_url(): \moodle_url {
            return new \moodle_url($this->next);
        }

        /**
         * Keeps the answer.
         *
         * @param \moodle_url $url The page to show.
         */
        public function set_step(\moodle_url $url): void {
            $this->step = $url;
        }

        /**
         * The answer.
         *
         * @return \moodle_url|null
         */
        public function get_step(): ?\moodle_url {
            return $this->step;
        }
    }
}
