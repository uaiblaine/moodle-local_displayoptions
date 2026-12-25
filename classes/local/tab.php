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
 * The tab on the edge of the page: where the person put it, and whether they hid it.
 *
 * One preference holds both. It is written the first time the account opens the panel, so having none also means that
 * nobody chose anything here: the engine turns some options on by itself, because the device asks for them, and those
 * alone draw no tab.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tab {
    /** @var string The preference: the side, the height in hundredths of the window, and "-hidden". */
    public const PREFERENCE = 'local_displayoptions_tab';

    /** @var string Where it starts: away from the corners, and below the button of Boost's drawer. */
    public const FIRST_PLACE = 'end-38';

    /** @var int The highest place, in hundredths of the window. */
    public const HIGHEST = 14;

    /** @var int The lowest place. */
    public const LOWEST = 80;

    /**
     * What the current account has.
     *
     * @return array|null 'side' ('start' or 'end'), 'height' and 'ishidden'; null when it never opened the panel.
     */
    public static function get(): ?array {
        $value = get_user_preferences(self::PREFERENCE);
        return $value === null ? null : self::read($value);
    }

    /**
     * What the script needs to know.
     *
     * @return array The place, whether the account has one, and the limits.
     */
    public static function for_script(): array {
        $place = self::get();
        return ($place ?? self::read(self::FIRST_PLACE)) + [
            'isknown' => $place !== null,
            'highest' => self::HIGHEST,
            'lowest' => self::LOWEST,
        ];
    }

    /**
     * The parts of a value.
     *
     * @param string $value The value.
     * @return array 'side', 'height' and 'ishidden'.
     */
    private static function read(string $value): array {
        [$side, $height, $hidden] = explode('-', self::clean($value)) + [2 => ''];
        return ['side' => $side, 'height' => (int) $height, 'ishidden' => $hidden !== ''];
    }

    /**
     * Notes that the current account has chosen options, unless that is known.
     */
    public static function note_choice(): void {
        if (get_user_preferences(self::PREFERENCE) === null) {
            set_user_preference(self::PREFERENCE, self::FIRST_PLACE);
        }
    }

    /**
     * Brings a hidden tab back, where it was.
     *
     * @return bool Whether it was hidden.
     */
    public static function show(): bool {
        $tab = self::get();
        if (!$tab || !$tab['ishidden']) {
            return false;
        }
        set_user_preference(self::PREFERENCE, $tab['side'] . '-' . $tab['height']);
        return true;
    }

    /**
     * Forgets the place, as if the account had never opened the panel.
     *
     * @return bool Whether there was one.
     */
    public static function forget(): bool {
        $had = get_user_preferences(self::PREFERENCE) !== null;
        unset_user_preference(self::PREFERENCE);
        return $had;
    }

    /**
     * A value that can be used, from one that a page sent or the database holds.
     *
     * @param string|null $value The value.
     * @return string The same, inside the limits; the first place when it is not one.
     */
    public static function clean(?string $value): string {
        if (!preg_match('/^(start|end)-(\d{1,3})(-hidden)?$/D', (string) $value, $parts)) {
            return self::FIRST_PLACE;
        }
        $height = min(self::LOWEST, max(self::HIGHEST, (int) $parts[2]));
        return $parts[1] . '-' . $height . ($parts[3] ?? '');
    }
}
