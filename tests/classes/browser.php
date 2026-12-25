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

namespace local_displayoptions\tests;

use core\di;
use core\hook\manager;
use core\hook\output\before_footer_html_generation;
use core\hook\output\before_http_headers;
use local_displayoptions\local\cookies;
use local_displayoptions\local\device;

/**
 * A browser for tests: it keeps the cookies the plugin sets, forgets the right ones when it closes, and opens pages.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class browser extends cookies {
    /** @var array What the last page set: cookie name => seconds, 0 for the browser's session, less for removed. */
    public array $sent = [];

    /** @var array The cookies that end with the browser, as name => true. */
    private array $session = [];

    /**
     * Puts this browser in the place of the plugin's cookie class, with no cookies.
     *
     * @return self
     */
    public static function open(): self {
        $browser = new self();
        $_COOKIE = [];
        di::set(cookies::class, $browser);
        return $browser;
    }

    #[\Override]
    protected function send(string $name, string $value, int $lifetime): void {
        $this->sent[$name] = $lifetime;
        unset($this->session[$name]);
        if ($lifetime === 0) {
            $this->session[$name] = true;
        }
    }

    /**
     * A script of a page writes a cookie.
     *
     * @param string $name The cookie.
     * @param string|array $value Its value; an array is written as JSON.
     * @param bool $endswithbrowser Whether it ends with the browser.
     */
    public function script(string $name, string|array $value, bool $endswithbrowser = false): void {
        $_COOKIE[$name] = is_array($value) ? json_encode($value) : $value;
        unset($this->session[$name]);
        if ($endswithbrowser) {
            $this->session[$name] = true;
        }
    }

    /**
     * Somebody who is not logged in changes options in the panel, as the scripts of the two plugins write it: added to
     * what this visit already has.
     *
     * @param array $choice All the options that are now in the engine's cookie.
     * @param array $changed The features that were changed.
     * @param string $answer The answer to the question, if it was given.
     */
    public function choose(array $choice, array $changed, string $answer = ''): void {
        $this->script('local_accessibility', $choice);
        $visit = json_decode($this->get(device::VISIT) ?? '{}', true);
        $visit['changed'] = array_values(array_unique([...$visit['changed'] ?? [], ...$changed]));
        $this->script(device::VISIT, array_filter(['answer' => $answer]) + $visit + ['panel' => true], true);
        if ($answer === device::KEEP) {
            $this->script(device::KEPT, device::VISITOR);
        }
    }

    /**
     * Opens a page of the site: runs what the site does before it is sent.
     *
     * @return array What it set, as {@see self::$sent}.
     */
    public function page(): array {
        global $PAGE;
        $this->sent = [];
        di::get(manager::class)->dispatch(new before_http_headers($PAGE->get_renderer('core')));
        return $this->sent;
    }

    /**
     * The end of a page: what the plugins add there.
     *
     * @return string The markup.
     */
    public function footer(): string {
        global $PAGE;
        $PAGE->set_url('/');
        $hook = new before_footer_html_generation($PAGE->get_renderer('core'));
        di::get(manager::class)->dispatch($hook);
        return $hook->get_output();
    }

    /**
     * Closes the browser and opens it again.
     */
    public function close(): void {
        $_COOKIE = array_diff_key($_COOKIE, $this->session);
        $this->session = [];
    }

    /**
     * The options in the engine's cookie.
     *
     * @return array|null Null when there is no cookie.
     */
    public function options(): ?array {
        return isset($_COOKIE['local_accessibility']) ? json_decode($_COOKIE['local_accessibility'], true) : null;
    }
}
