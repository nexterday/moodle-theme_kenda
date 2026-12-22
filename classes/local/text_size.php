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
 * Size of the text in exams.
 *
 * It is a user preference and not kept in the browser, because computers in exam rooms often forget everything.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text_size {
    /** @var string User preference with the chosen size. */
    public const PREFERENCE = 'theme_kenda_examtext';

    /** @var int[] The sizes in percent. The stylesheet has a rule for each. */
    public const SIZES = [100, 110, 125, 150];

    /**
     * Returns the size that the current person chose.
     *
     * @return int Percent.
     */
    public static function get_current(): int {
        $size = (int) get_user_preferences(self::PREFERENCE, self::SIZES[0]);
        return in_array($size, self::SIZES, true) ? $size : self::SIZES[0];
    }
}
