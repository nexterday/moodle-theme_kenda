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
 * What the page around an exam offers besides the questions.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exam_config {
    /**
     * Creates the options.
     *
     * @param bool $calmtimer Whether the remaining time is shown in quiet colours until it gets short.
     * @param bool $expandcanvas Whether questions with a drawing area or another tool can fill the window.
     */
    public function __construct(
        /** @var bool Whether the remaining time is shown in quiet colours until it gets short. */
        public readonly bool $calmtimer = true,
        /** @var bool Whether questions with a drawing area or another tool can fill the window. */
        public readonly bool $expandcanvas = true,
    ) {
    }
}
