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

namespace theme_kenda\output;

use theme_kenda\local\studios;

/**
 * For renderers of activities: shows what Moodle shows if an addition is switched off or fails.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait enhancement {
    /**
     * Renders something with the additions of Kenda.
     *
     * @param string $studio The activity, one of the constants of studios.
     * @param callable $render Returns the HTML with the additions.
     * @param callable $fallback Returns the HTML of Moodle.
     * @return string
     */
    private function enhance(string $studio, callable $render, callable $fallback): string {
        if (!studios::is_enabled($studio)) {
            return $fallback();
        }
        try {
            return $render();
        } catch (\Throwable $e) {
            debugging("Kenda could not add to this page: {$e->getMessage()}", DEBUG_DEVELOPER, $e->getTrace());
            return $fallback();
        }
    }
}
