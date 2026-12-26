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

/**
 * Runs a page of this plugin inside a test, as a request by the current user would.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait page_visits {
    /**
     * Runs the page and returns what it printed.
     *
     * The page finds config.php relative to the working directory, which PHPUnit has already loaded, so the
     * require does nothing. PHP warnings are collected and fail the test.
     *
     * @param array $get The parameters in the address.
     * @param array $post The parameters in the body.
     * @return string What the page printed.
     */
    private function visit(array $get = [], array $post = []): string {
        // The page runs in this method's scope and reads these as its globals.
        global $CFG, $DB, $OUTPUT, $PAGE, $SESSION, $USER, $SITE;

        $PAGE = new \moodle_page();
        $OUTPUT = new \bootstrap_renderer();
        $_GET = $get;
        $_POST = $post;
        $cwd = getcwd();
        $warnings = [];
        set_error_handler(function (int $number, string $message) use (&$warnings): bool {
            $warnings[] = $message;
            return true;
        }, E_WARNING | E_NOTICE);
        chdir($CFG->dirroot . '/local/displayoptions');
        ob_start();
        try {
            require($CFG->dirroot . self::URL);
        } finally {
            $output = ob_get_clean();
            restore_error_handler();
            chdir($cwd);
            $_GET = [];
            $_POST = [];
        }
        $this->assertSame([], $warnings);
        return (string) $output;
    }

    /**
     * What plugins add to the end of the page that was just visited.
     *
     * The renderer core uses on the command line prints no header and no footer, so the footer's hook is asked here.
     *
     * @return string The markup.
     */
    private function footer(): string {
        global $PAGE;
        $renderer = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $hook = new \core\hook\output\before_footer_html_generation($renderer);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->get_output();
    }

    /**
     * The error code a request to the page ends with.
     *
     * A redirect is the code 'redirecterrordetected': core refuses to redirect a script run from the command line.
     *
     * @param array $get The parameters in the address.
     * @param array $post The parameters in the body.
     * @return string The error code; empty when the page was drawn.
     */
    private function refusal(array $get = [], array $post = []): string {
        try {
            $this->visit($get, $post);
        } catch (\moodle_exception $e) {
            return $e->errorcode;
        }
        return '';
    }

    /**
     * Where a request to the page sends the browser: the address it hands to redirect(), which throws under PHPUnit.
     *
     * The address is read from the exception's trace, whose arguments PHP leaves out unless told otherwise.
     *
     * @param array $get The parameters in the address.
     * @param array $post The parameters in the body.
     * @return string The address, below the site's own; empty when the page was drawn.
     */
    private function leaves_for(array $get = [], array $post = []): string {
        $ignored = ini_set('zend.exception_ignore_args', '0');
        try {
            $this->visit($get, $post);
        } catch (\moodle_exception $e) {
            $this->assertSame('redirecterrordetected', $e->errorcode, $e->getMessage());
            foreach ($e->getTrace() as $frame) {
                if ($frame['function'] === 'redirect' && !isset($frame['class'])) {
                    return (new \moodle_url($frame['args'][0]))->out_as_local_url(false);
                }
            }
            $this->fail('the redirect is not in the trace');
        } finally {
            ini_set('zend.exception_ignore_args', (string) $ignored);
        }
        return '';
    }
}
