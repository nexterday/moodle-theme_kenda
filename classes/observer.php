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

namespace theme_kenda;

use core\event\course_module_deleted;
use core\event\course_module_updated;
use theme_kenda\local\course_updates;
use theme_kenda\local\features;

/**
 * Keeps the times at which activities were changed.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * Remembers a change.
     *
     * @param course_module_updated $event The event.
     */
    public static function course_module_updated(course_module_updated $event): void {
        if (features::is_enabled('whatsnew')) {
            course_updates::add((int) $event->courseid, (int) $event->objectid, (int) $event->timecreated);
        }
    }

    /**
     * Forgets an activity that is gone.
     *
     * @param course_module_deleted $event The event.
     */
    public static function course_module_deleted(course_module_deleted $event): void {
        course_updates::delete((int) $event->objectid);
    }
}
