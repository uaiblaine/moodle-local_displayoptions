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

namespace local_displayoptions\local;

/**
 * Reads and writes cookies of the site, with the path, domain and secure settings of core's own.
 *
 * Taken from core's container, so that a test can see what would be sent.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cookies {
    /**
     * A cookie the browser sent, or one this request has set since.
     *
     * @param string $name The cookie's name.
     * @return string|null Its value, decoded; null when there is none, or when it came as a list.
     */
    public function get(string $name): ?string {
        $value = $_COOKIE[$name] ?? null;
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Sets a cookie.
     *
     * @param string $name The cookie's name.
     * @param string $value Its value.
     * @param int $lifetime How many seconds it lasts; 0 for one that ends with the browser.
     */
    public function set(string $name, string $value, int $lifetime = 0): void {
        $_COOKIE[$name] = $value;
        $this->send($name, $value, $lifetime);
    }

    /**
     * Removes a cookie the browser sent; does nothing when it sent none.
     *
     * @param string $name The cookie's name.
     */
    public function remove(string $name): void {
        if (isset($_COOKIE[$name])) {
            unset($_COOKIE[$name]);
            $this->send($name, '', -DAYSECS);
        }
    }

    /**
     * What a script adds to a cookie it writes, so that it is the same cookie: everything but how long it lasts.
     *
     * @return string Beginning with ";".
     */
    public function script_attributes(): string {
        $options = self::options();
        return '; Path=' . $options['path'] . '; SameSite=' . $options['samesite']
            . ($options['domain'] !== '' ? '; Domain=' . $options['domain'] : '')
            . ($options['secure'] ? '; Secure' : '');
    }

    /**
     * Puts a cookie in the answer to this request.
     *
     * @param string $name The cookie's name.
     * @param string $value Its value.
     * @param int $lifetime How many seconds it lasts; 0 for the end of the browser's session, less to remove it.
     */
    protected function send(string $name, string $value, int $lifetime): void {
        if (!headers_sent()) {
            setcookie($name, $value, ['expires' => $lifetime ? time() + $lifetime : 0] + self::options());
        }
    }

    /**
     * Where a cookie of this site is valid. Scripts read these cookies, so they are not HttpOnly.
     *
     * @return array For setcookie(), without the time.
     */
    private static function options(): array {
        global $CFG;
        // An empty path means the address of the site, as in \core\session\manager.
        $path = ($CFG->sessioncookiepath ?? '') ?: (parse_url($CFG->wwwroot, PHP_URL_PATH) ?: '') . '/';
        return [
            'path' => $path,
            'domain' => $CFG->sessioncookiedomain ?? '',
            'secure' => is_moodle_cookie_secure(),
            'httponly' => false,
            'samesite' => 'Lax',
        ];
    }
}
