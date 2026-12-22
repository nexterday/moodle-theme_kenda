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

use context_course;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core_calendar\local\api;
use core_completion\progress;
use moodle_url;
use stdClass;
use theme_kenda\local\course_list;
use theme_kenda\local\latest_feedback;

/**
 * What is due this week, the courses with their progress, and new feedback.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class home_lists implements renderable, templatable {
    /** @var int Number of dates. The stylesheet keeps room for them. */
    private const MAX_DATES = 3;

    /** @var int Number of courses. The stylesheet keeps room for them. */
    private const MAX_COURSES = 5;

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $courses = (new course_list())->get_studied();
        $dates = $this->get_dates();
        return [
            'dates' => $dates,
            'hasdates' => (bool) $dates,
            'courses' => array_map($this->export_course(...), array_slice($courses, 0, self::MAX_COURSES)),
            'feedback' => latest_feedback::get($courses),
            'calendarurl' => (new moodle_url('/calendar/view.php', ['view' => 'upcoming']))->out(false),
            'coursesurl' => course_list::get_url()->out(false),
        ];
    }

    /**
     * Returns what is due in the next seven days.
     *
     * @return array[]
     */
    private function get_dates(): array {
        $dates = [];
        $end = time() + WEEKSECS;
        foreach (api::get_action_events_by_timesort(time(), $end, null, self::MAX_DATES, true) as $event) {
            $course = $event->get_course();
            $module = $event->get_course_module();
            $time = $event->get_times()->get_sort_time()->getTimestamp();
            $context = $course ? context_course::instance($course->get('id')) : \context_system::instance();
            $dates[] = [
                'day' => userdate($time, '%A'),
                'time' => userdate($time, get_string('strftimetime', 'langconfig')),
                'name' => $module
                    ? get_fast_modinfo($course->get('id'))->get_cm($module->get('id'))->get_formatted_name()
                    : format_string($event->get_name(), true, ['context' => $context]),
                'course' => $course ? format_string($course->get('fullname'), true, ['context' => $context]) : '',
                'url' => $event->get_action()->get_url()->out(false),
            ];
        }
        return $dates;
    }

    /**
     * Returns a course with its progress.
     *
     * @param stdClass $course The course.
     * @return array
     */
    private function export_course(stdClass $course): array {
        $progress = progress::get_course_progress_percentage(get_course($course->id));
        return [
            'name' => format_string($course->fullname, true, ['context' => context_course::instance($course->id)]),
            'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'hasprogress' => $progress !== null,
            'progress' => (int) floor($progress ?? 0),
        ];
    }
}
