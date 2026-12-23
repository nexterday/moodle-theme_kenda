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

use cm_info;

/**
 * A step on the way through a course: an activity and how far the person is with it.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class path_step {
    /** @var string The activity is complete. */
    public const DONE = 'done';

    /** @var string It is the next one to do. */
    public const NOW = 'now';

    /** @var string It is open, but another one comes first. */
    public const LATER = 'later';

    /** @var string Something else has to happen before it opens. */
    public const LOCKED = 'locked';

    /** @var string It can be opened, and nobody keeps track of it. */
    public const OPEN = 'open';

    /**
     * Creates a step.
     *
     * @param cm_info $cm The activity.
     * @param string $state One of the constants.
     * @param bool $counts Whether its completion is tracked for the person.
     * @param bool $tried Whether the person finished it without passing.
     */
    public function __construct(
        /** @var cm_info The activity. */
        public readonly cm_info $cm,
        /** @var string One of the constants. */
        public readonly string $state,
        /** @var bool Whether its completion is tracked for the person. */
        public readonly bool $counts,
        /** @var bool Whether the person finished it without passing. */
        public readonly bool $tried = false,
    ) {
    }

    /**
     * Returns the same step in another state.
     *
     * @param string $state One of the constants.
     * @return self
     */
    public function with_state(string $state): self {
        return new self($this->cm, $state, $this->counts, $this->tried);
    }

    /**
     * Returns what kind of activity it is, such as "Assignment".
     *
     * The method of cm_info reads the list of all activity types from the database first.
     *
     * @return string
     */
    public function get_type(): string {
        return get_string('modulename', $this->cm->modname);
    }

    /**
     * Tells whether the person can do this step now.
     *
     * @return bool
     */
    public function is_waiting(): bool {
        return $this->counts && in_array($this->state, [self::LATER, self::NOW], true);
    }
}
