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

namespace theme_kenda\local\check;

use core\clock;
use core\di;

/**
 * Looks for dates that are left over from an earlier run of the course.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dates_check implements check {
    #[\Override]
    public function get_name(): string {
        return 'dates';
    }

    #[\Override]
    public function find(course_facts $facts): array {
        global $DB;

        $findings = [];
        $course = $facts->course;
        $format = get_string('strftimedate', 'langconfig');
        if ($course->enddate && $course->enddate < di::get(clock::class)->time() && $course->visible) {
            $findings[] = $facts->create_for_course(
                get_string('checkdates_ended', 'theme_kenda', userdate($course->enddate, $format)),
            );
        }

        // Activities put their dates into the calendar. Those for single people or groups have a priority.
        $events = $DB->get_records_sql(
            "SELECT MIN(id) AS id, modulename, instance, MIN(timestart) AS firstdate
               FROM {event}
              WHERE courseid = :courseid AND modulename <> :none AND priority IS NULL AND timestart > 0 AND timestart < :start
           GROUP BY modulename, instance",
            ['courseid' => $course->id, 'none' => '', 'start' => $course->startdate],
        );
        $activities = $facts->get_activities();
        foreach ($events as $event) {
            $cm = $facts->modinfo->instances[$event->modulename][$event->instance] ?? null;
            if ($cm && isset($activities[$cm->id])) {
                $findings[] = $facts->create_for_activity($cm, get_string('checkdates_before', 'theme_kenda', [
                    'date' => userdate($event->firstdate, $format),
                    'start' => userdate($course->startdate, $format),
                ]));
            }
        }
        return $findings;
    }
}
