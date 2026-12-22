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

use section_info;

/**
 * A part of the way through a course: a section with at least one step.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class path_unit {
    /**
     * Creates a unit.
     *
     * @param section_info $section The section.
     * @param path_step[] $steps Its steps by the id of the activity.
     */
    public function __construct(
        /** @var section_info The section. */
        public readonly section_info $section,
        /** @var path_step[] Its steps by the id of the activity. */
        public readonly array $steps,
    ) {
    }

    /**
     * Returns the steps whose completion is tracked.
     *
     * @return int
     */
    public function count_tracked(): int {
        return count(array_filter($this->steps, fn(path_step $step) => $step->counts));
    }

    /**
     * Returns the steps that are done.
     *
     * @return int
     */
    public function count_done(): int {
        return count(array_filter($this->steps, fn(path_step $step) => $step->state === path_step::DONE));
    }

    /**
     * Tells whether everything that is tracked in this unit is done.
     *
     * @return bool
     */
    public function is_done(): bool {
        return $this->count_done() > 0 && $this->count_done() === $this->count_tracked();
    }
}
