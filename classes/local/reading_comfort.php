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

namespace theme_kenda\local;

use core_user;

/**
 * How a person likes to read pages and books: letters, size, lines, and one paragraph at a time.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reading_comfort {
    /** @var string User preference with the kind of letters. */
    public const FONT = 'theme_kenda_readfont';

    /** @var string User preference with the size of the text in percent. */
    public const SIZE = 'theme_kenda_readsize';

    /** @var string User preference with the space between lines in percent. */
    public const LINES = 'theme_kenda_readlines';

    /** @var string User preference, 1 if everything but the current paragraph fades. */
    public const FOCUS = 'theme_kenda_readfocus';

    /** @var string[][] The choices by preference, the default first. The stylesheet has a rule for each of the others. */
    public const CHOICES = [
        self::FONT => ['site', 'serif', 'clear'],
        self::SIZE => ['100', '115', '130'],
        self::LINES => ['150', '175', '200'],
        self::FOCUS => ['0', '1'],
    ];

    /** @var string[] Short names by preference, for classes and strings. */
    public const NAMES = [
        self::FONT => 'font',
        self::SIZE => 'size',
        self::LINES => 'lines',
        self::FOCUS => 'focus',
    ];

    /**
     * Returns the choice of a person.
     *
     * @param string $preference One of the constants.
     * @param int|null $userid The person, null for the current one.
     * @return string
     */
    public static function get(string $preference, ?int $userid = null): string {
        $choices = self::CHOICES[$preference];
        $value = (string) get_user_preferences($preference, $choices[0], $userid);
        return in_array($value, $choices, true) ? $value : $choices[0];
    }

    /**
     * Returns the classes of the body that show the text as the current person likes it.
     *
     * @return string[]
     */
    public static function get_body_classes(): array {
        $classes = ['kenda-reading'];
        foreach (self::NAMES as $preference => $name) {
            $classes[] = "kenda-reading-{$name}-" . self::get($preference);
        }
        return $classes;
    }

    /**
     * Describes the preferences, so that people can change them from the browser.
     *
     * @return array[]
     */
    public static function get_definitions(): array {
        return array_map(fn(array $choices) => [
            'type' => PARAM_ALPHANUM,
            'null' => NULL_NOT_ALLOWED,
            'default' => $choices[0],
            'choices' => $choices,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ], self::CHOICES);
    }

    /**
     * Returns what a choice is called.
     *
     * @param string $preference One of the constants.
     * @param string $value The choice.
     * @return string
     */
    public static function get_label(string $preference, string $value): string {
        return match ($preference) {
            self::SIZE => get_string('percents', 'core', $value),
            self::FOCUS => get_string($value ? 'yes' : 'no'),
            default => get_string('read' . self::NAMES[$preference] . "_{$value}", 'theme_kenda'),
        };
    }
}
