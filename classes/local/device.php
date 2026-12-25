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

use core\di;

/**
 * What this browser keeps of a person's options, and for how long.
 *
 * Three cookies: the engine's own, with the options of somebody who is not logged in, which the engine's script writes
 * for a year; {@see self::KEPT}, whether the person asked to keep them here; {@see self::VISIT}, what was changed since
 * the browser was opened, and the answer to the question. A choice ends with the browser unless somebody kept it.
 *
 * Every rule about how long is here and, for the moments between two pages, in amd/src/device.js. All three cookies are
 * input from whoever holds the device.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class device {
    /**
     * @var string The cookie that says the options are kept: for whom, {@see self::VISITOR} or an account's mark, and
     *     after a hyphen the {@see self::digest()} of what they agreed to keep.
     */
    public const KEPT = 'local_displayoptions_kept';

    /** @var string The cookie of this visit; it ends with the browser. */
    public const VISIT = 'local_displayoptions_visit';

    /** @var string Core's cookie for Light and Dark, which a colour of the engine takes over. */
    public const COLOUR_MODE = 'theme_boost_colourmode';

    /** @var string Kept by somebody who was not logged in. */
    public const VISITOR = 'visitor';

    /** @var string The answer "Keep". */
    public const KEEP = 'keep';

    /** @var string The answer "Only now". */
    public const ONLY_NOW = 'now';

    /** @var int How many days kept options last, from the last visit. */
    public const DAYS = 60;

    /** @var int The longest visit cookie that is read, in characters. */
    private const VISIT_MAX = 1000;

    /**
     * The cookie class of this request.
     *
     * @return cookies
     */
    private static function cookies(): cookies {
        return di::get(cookies::class);
    }

    /**
     * Applies the rules on a page, before anything of it is sent.
     */
    public static function on_page(): void {
        if (!isloggedin() || isguestuser()) {
            if (self::has_cookies() && engine::is_available()) {
                self::visitor_page();
            }
        } else if (self::has_account()) {
            self::account_page(login::take_finished());
        }
    }

    /**
     * Applies the rules when the account of this session logs out, while it is still there.
     */
    public static function on_logout(): void {
        if (!self::has_account() || !engine::is_available()) {
            return;
        }
        self::account_page(false);
        // Core writes this cookie on every page from what the page shows, a colour of the engine included, for a year.
        if (isset(engine::choice_in_account()['colour'])) {
            self::set_colour_mode(self::is_kept_for_account() ? self::DAYS * DAYSECS : null);
        }
        self::cookies()->remove(self::VISIT);
    }

    /**
     * Whether an account may use this browser now: its own session, with the login complete.
     *
     * tool_mfa opens the session with the password alone and leaves this mark when the other factors passed.
     *
     * @return bool
     */
    public static function has_account(): bool {
        global $SESSION;
        return access::is_own_device()
            && (!get_config('tool_mfa', 'enabled') || !empty($SESSION->tool_mfa_authenticated));
    }

    /**
     * A page for somebody who is not logged in: what the engine's script wrote for a year gets its time.
     */
    private static function visitor_page(): void {
        $choice = self::choice();
        if (!$choice && self::is_kept_by_visitor()) {
            // Nothing is on. "Keep" was about these options, and whoever chooses next is asked about theirs.
            self::cookies()->remove(self::KEPT);
            if (self::visit()['answer'] !== '') {
                self::cookies()->set(self::VISIT, json_encode(['changed' => self::visit()['changed']]));
            }
        }
        if ($choice === null) {
            self::cookies()->remove(engine::COOKIE);
            return;
        }
        $lifetime = $choice && self::is_kept_for_visitor() ? self::DAYS * DAYSECS : 0;
        // Sent even when nothing is on: without this cookie the engine takes the next page for a first visit.
        $colours = engine::colours_in_cookie(self::cookies()->get(engine::COOKIE));
        $owner = self::kept();
        self::cookies()->set(engine::COOKIE, self::encode($choice + $colours), $lifetime);
        if ($lifetime) {
            self::cookies()->set(self::KEPT, $owner . '-' . self::digest(), $lifetime);
        }
        if (self::has_colour($choice)) {
            self::set_colour_mode($lifetime);
        }
    }

    /**
     * A page for an account: the device follows the account that kept it, and otherwise keeps nothing of this visit.
     *
     * What a visitor kept stays theirs. Their "Keep" was about those options, so it is no answer for this account.
     *
     * @param bool $isfirst Whether this is the first page after a login.
     */
    private static function account_page(bool $isfirst): void {
        if (!self::has_cookies() || !engine::is_available()) {
            return;
        }
        $visit = self::visit();
        $choice = self::choice();
        if ($isfirst) {
            // Only what was changed in this visit: the rest is of somebody who kept it here before.
            $changed = $visit['changed'];
            if (self::kept() === null) {
                // The engine's script adopts these from the device and reloads before ours can note it. Without them
                // here they would never enter an account: it tries once in a tab, and this visit was that once.
                array_push($changed, ...array_keys(array_intersect_assoc($choice ?? [], engine::ADOPTS)));
            }
            if (in_array('colour', $changed, true)) {
                $changed[] = 'custom';
            }
            login::copy(array_intersect_key($choice ?? [], array_flip($changed)), $visit['panel']);
        }
        if (self::is_kept_for_account()) {
            self::keep();
        } else if (!self::is_kept_for_visitor()) {
            if (self::has_colour($choice)) {
                self::set_colour_mode(null);
            }
            self::cookies()->remove(engine::COOKIE);
        }
        if ($isfirst || $visit['changed']) {
            self::cookies()->remove(self::VISIT);
        }
    }

    /**
     * Whether the browser sent any cookie these rules are about.
     *
     * @return bool
     */
    private static function has_cookies(): bool {
        $names = [engine::COOKIE, self::KEPT, self::VISIT];
        return (bool) array_filter($names, fn($name) => self::cookies()->get($name) !== null);
    }

    /**
     * Whether core's cookie for Light and Dark holds what a colour of the engine put there: one is on, or was changed
     * in this visit. Otherwise it is a choice made in core's own control, which is not touched.
     *
     * @param array|null $choice The options in the engine's cookie.
     * @return bool
     */
    private static function has_colour(?array $choice): bool {
        return isset($choice['colour']) || in_array('colour', self::visit()['changed'], true);
    }

    /**
     * Gives core's cookie for Light and Dark the time of the colour that wrote it.
     *
     * @param int|null $lifetime How many seconds; 0 for the end of the browser's session, null to remove it now.
     */
    private static function set_colour_mode(?int $lifetime): void {
        $mode = self::cookies()->get(self::COLOUR_MODE);
        if ($lifetime === null) {
            self::cookies()->remove(self::COLOUR_MODE);
        } else if (in_array($mode, ['light', 'dark'], true)) {
            self::cookies()->set(self::COLOUR_MODE, $mode, $lifetime);
        }
    }

    /**
     * Keeps the options of the current account on this device, from now or for longer.
     *
     * @return bool False, with nothing changed, when this session may not.
     */
    public static function keep(): bool {
        $mark = self::mark();
        if ($mark === null || !engine::is_available()) {
            return false;
        }
        $choice = engine::choice_in_account();
        if ($choice) {
            self::cookies()->set(engine::COOKIE, self::encode($choice), self::DAYS * DAYSECS);
        } else {
            self::cookies()->remove(engine::COOKIE);
        }
        self::cookies()->set(self::KEPT, $mark . '-' . self::digest(), self::DAYS * DAYSECS);
        return true;
    }

    /**
     * Stops keeping the options of the current account on this device. What somebody else kept stays.
     *
     * @return bool Whether they were kept.
     */
    public static function forget(): bool {
        if (!self::is_kept_for_account()) {
            return false;
        }
        self::cookies()->remove(self::KEPT);
        self::cookies()->remove(engine::COOKIE);
        return true;
    }

    /**
     * Whether this session may keep the options of its account on this device.
     *
     * @return bool
     */
    public static function can_keep(): bool {
        return self::mark() !== null;
    }

    /**
     * Whether this device keeps the options of the current account.
     *
     * @return bool
     */
    public static function is_kept_for_account(): bool {
        $mark = self::mark();
        return $mark !== null && self::kept() !== null && hash_equals($mark, self::kept());
    }

    /**
     * What the script of a page needs to know; null when it has nothing to do there.
     *
     * @return array|null
     */
    public static function for_script(): ?array {
        global $USER;
        $isvisitor = !isloggedin() || isguestuser();
        if (!$isvisitor && !self::has_account()) {
            return null;
        }
        // A visitor's are in the cookie, where another tab may have changed them.
        $choice = $isvisitor ? [] : engine::choice_in_account();
        return [
            // 0 for a visitor.
            'account' => $isvisitor ? 0 : (int) $USER->id,
            'kept' => !$isvisitor && self::is_kept_for_account(),
            'choice' => (object) $choice,
            'defaults' => (object) engine::changeable(),
            'optionof' => (object) engine::option_of_each(),
            'tab' => $isvisitor ? null : tab::for_script(),
            'cookies' => [
                'options' => engine::COOKIE,
                'kept' => self::KEPT,
                'visit' => self::VISIT,
                'mode' => self::COLOUR_MODE,
            ],
            'attributes' => self::cookies()->script_attributes(),
            'lifetime' => self::DAYS * DAYSECS,
            'panel' => engine::PANEL_ID,
            'opened' => engine::EVENT_OPEN,
            'changed' => engine::EVENT_CHANGED,
        ];
    }

    /**
     * The mark of the current account: the same on every visit, and of no use for finding out whose it is.
     *
     * @return string|null Null when this session has no device of its own, or the site has no secret.
     */
    private static function mark(): ?string {
        global $USER;
        $secret = (string) get_config('local_displayoptions', 'secret');
        if ($secret === '' || !self::has_account()) {
            return null;
        }
        return substr(hash_hmac('sha256', 'device-' . $USER->id, $secret), 0, 32);
    }

    /**
     * Whether what is in the engine's cookie is kept: by a visitor's answer in this visit, or by an earlier one, of
     * anybody, when it is still what they agreed to.
     *
     * The digest is what holds it: a change that no script noted (a page that reloaded before, a script that did not
     * run) is seen here, and ends with the browser like any other.
     *
     * @return bool
     */
    private static function is_kept_for_visitor(): bool {
        $visit = self::visit();
        if ($visit['answer'] === self::KEEP) {
            return self::is_kept_by_visitor();
        }
        $owner = self::kept();
        if ($owner === null || $visit['changed']) {
            return false;
        }
        // The page's script writes a visitor's answer without a digest; the next page adds it.
        return in_array(self::cookies()->get(self::KEPT), [self::VISITOR, $owner . '-' . self::digest()], true);
    }

    /**
     * Whether the options are kept by somebody who was not logged in.
     *
     * @return bool
     */
    private static function is_kept_by_visitor(): bool {
        return self::kept() === self::VISITOR;
    }

    /**
     * Who the options are kept for.
     *
     * @return string|null {@see self::VISITOR}, a mark, or null when they are not, or the cookie is not one of ours.
     */
    private static function kept(): ?string {
        $pattern = '/^(' . self::VISITOR . '|[0-9a-f]{32})(-[0-9a-f]{8})?$/D';
        return preg_match($pattern, (string) self::cookies()->get(self::KEPT), $matches) ? $matches[1] : null;
    }

    /**
     * Tells one content of the engine's cookie from another. It guards against a change nobody noted, not against the
     * person who holds the device, whose cookies these are.
     *
     * @return string
     */
    private static function digest(): string {
        return substr(sha1((string) self::cookies()->get(engine::COOKIE)), 0, 8);
    }

    /**
     * The options in the engine's cookie, as {@see engine::choice_in_cookie()} reads them.
     *
     * @return array|null
     */
    private static function choice(): ?array {
        return engine::choice_in_cookie(self::cookies()->get(engine::COOKIE));
    }

    /**
     * What happened since the browser was opened.
     *
     * @return array 'changed', the features that were changed and may be; 'panel', whether the person opened it for
     *     that; 'answer', to the question, or ''.
     */
    private static function visit(): array {
        $cookie = self::cookies()->get(self::VISIT);
        $data = $cookie !== null && strlen($cookie) <= self::VISIT_MAX ? json_decode($cookie, true) : null;
        $changed = is_array($data) && is_array($data['changed'] ?? null) ? $data['changed'] : [];
        $answer = is_array($data) ? $data['answer'] ?? '' : '';
        return [
            'changed' => array_values(array_intersect(array_keys(engine::changeable()), array_filter($changed, is_string(...)))),
            'panel' => is_array($data) && ($data['panel'] ?? false) === true,
            'answer' => in_array($answer, [self::KEEP, self::ONLY_NOW], true) ? $answer : '',
        ];
    }

    /**
     * A choice as the engine's script writes it.
     *
     * @param array $choice The choice.
     * @return string
     */
    private static function encode(array $choice): string {
        return json_encode((object) $choice);
    }
}
