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

namespace local_displayoptions;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Holds the rules claimed for every file of a kind to every file of that kind the tree has.
 *
 * The files are found, not listed, so a page added later is checked the day it is added.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class every_entry_script_test extends \basic_testcase {
    /**
     * The rules: a name, the globs that enumerate its members, the regular expression each member must match, and
     * the members exempt from it, each with the reason in a comment.
     */
    private const RULES = [
        'pages_ask_for_a_login_then_the_access_rule' => [
            'globs' => ['*.php'],
            'pattern' => '/config\.php\'\);\s*require_login\(null, false(, null, false)?\);\s*'
                . 'access::require_(allowed|own_device)\(\);/',
            'exempt' => [
                'lib.php', // Not an entry script.
                'settings.php', // Not an entry script.
                'version.php', // Not an entry script.
            ],
        ],
        'services_ask_whose_device_it_is_then_the_context' => [
            'globs' => ['classes/external/*.php'],
            'pattern' => '/validate_parameters\(.*?\);\s*access::require_own_device\(\);\s*self::validate_context\(/s',
            'exempt' => [],
        ],
    ];

    /** @var array The only files that may name the engine; tests, and the mutations that prove them, may too. */
    private const NAMES_THE_ENGINE = [
        '.github/workflows/ci.yml',
        '.mdl-ci.yml',
        'CHANGELOG.md',
        'README.md',
        'classes/local/engine.php',
        'styles.css', // Hides the floating button, by its class: the contract test holds it.
        'version.php',
    ];

    /**
     * Every (rule, member) pair the tree holds.
     *
     * @return array List of [rule name, path relative to the plugin root].
     */
    public static function members(): array {
        $root = dirname(__DIR__);
        $cases = [];
        foreach (self::RULES as $name => $rule) {
            foreach ($rule['globs'] as $glob) {
                foreach (glob($root . '/' . $glob) as $file) {
                    $relative = substr($file, strlen($root) + 1);
                    if (!in_array($relative, $rule['exempt'], true)) {
                        $cases["{$name}: {$relative}"] = [$name, $relative];
                    }
                }
            }
        }
        return $cases;
    }

    /**
     * Each member of each rule's class holds the rule.
     *
     * @param string $name The rule.
     * @param string $relative The member, relative to the plugin root.
     */
    #[DataProvider('members')]
    public function test_every_member_holds_the_rule(string $name, string $relative): void {
        $this->assertMatchesRegularExpression(
            self::RULES[$name]['pattern'],
            php_strip_whitespace(dirname(__DIR__) . '/' . $relative),
            "{$relative} does not hold the rule '{$name}'; add the check, or exempt it with the reason."
        );
    }

    /**
     * Every exemption still names a file, so a renamed member cannot keep a stale pass.
     */
    public function test_every_exemption_names_a_file(): void {
        foreach (self::RULES as $name => $rule) {
            foreach ($rule['exempt'] as $relative) {
                $this->assertFileExists(dirname(__DIR__) . '/' . $relative, "Rule '{$name}' exempts a missing file.");
            }
        }
    }

    /**
     * One class talks to the engine: no other file names it, by its component or by the id of its panel.
     */
    public function test_only_the_adapter_names_the_engine(): void {
        $root = dirname(__DIR__);
        $files = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            fn($file) => !in_array(substr($file->getPathname(), strlen($root) + 1), ['.git', 'mutations', 'tests'], true)
        ));
        $naming = [];
        foreach ($files as $file) {
            if (preg_match('/local[_-]accessibility/i', file_get_contents($file->getPathname()))) {
                $naming[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }
        // The tests are read in a package too, which leaves some of the files above out.
        $this->assertSame([], array_diff($naming, self::NAMES_THE_ENGINE));
        $this->assertContains('classes/local/engine.php', $naming);
    }
}
