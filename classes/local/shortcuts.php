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

/**
 * Keys that act on the page without a modifier.
 *
 * They are off until a person switches them on: a stray key must not change an answer or a grade, and people who control the
 * computer by voice need them to be off.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shortcuts {
    /** @var string User preference, 1 if the keys are on. */
    public const PREFERENCE = 'theme_kenda_shortcuts';

    /**
     * Tells whether the current person switched the keys on.
     *
     * @return bool
     */
    public static function are_on(): bool {
        return (bool) get_user_preferences(self::PREFERENCE, 0);
    }
}
