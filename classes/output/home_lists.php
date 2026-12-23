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
use theme_kenda\local\shell_config;
use theme_kenda\local\weekly_goal;

/**
 * What is due this week, the courses with their progress, new feedback, and the goal for the week.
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

    /** @var int Number of courses above the goal for the week, which needs the room of the others. */
    private const MAX_COURSES_GOAL = 3;

    /** @var string[] What to show. */
    private readonly array $cards;

    /**
     * Creates the lists.
     *
     * @param string[] $cards What to show, from shell_config::CARDS.
     */
    public function __construct(array $cards = shell_config::CARDS) {
        $this->cards = array_intersect(shell_config::CARDS, $cards);
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $studied = (new course_list())->get_studied();
        $courses = array_map($this->export_course(...), array_slice($studied, 0, self::MAX_COURSES));
        // Without completion there are no steps to count.
        $goal = $this->has('goal') && weekly_goal::is_enabled() && in_array(true, array_column($courses, 'hasprogress'), true)
            ? $this->export_goal() : null;
        $dates = $this->has('deadlines') ? $this->get_dates() : [];
        return [
            'showdates' => $this->has('deadlines'),
            'showfeedback' => $this->has('grades'),
            'showcourses' => $this->has('courses'),
            'goal' => $goal,
            'dates' => $dates,
            'hasdates' => (bool) $dates,
            'courses' => $goal ? array_slice($courses, 0, self::MAX_COURSES_GOAL) : $courses,
            'feedback' => $this->has('grades') ? latest_feedback::get($studied) : null,
            'calendarurl' => (new moodle_url('/calendar/view.php', ['view' => 'upcoming']))->out(false),
            'coursesurl' => course_list::get_url()->out(false),
        ];
    }

    /**
     * Tells whether something is shown.
     *
     * @param string $card The name from shell_config::CARDS.
     * @return bool
     */
    private function has(string $card): bool {
        return in_array($card, $this->cards, true);
    }

    /**
     * Returns the goal for the week and what is done of it.
     *
     * @return array
     */
    private function export_goal(): array {
        $goal = weekly_goal::get();
        $done = weekly_goal::count_steps();
        return [
            'text' => $goal
                ? get_string($done >= $goal ? 'goalreached' : 'goalprogress', 'theme_kenda', ['done' => $done, 'goal' => $goal])
                : get_string('goaldone', 'theme_kenda', $done),
            'hasgoal' => $goal > 0,
            'percent' => $goal ? min(100, (int) floor(100 * $done / $goal)) : 0,
            'preference' => weekly_goal::PREFERENCE,
            'choices' => array_map(fn(int $choice) => [
                'value' => $choice,
                'label' => weekly_goal::get_label($choice),
                'selected' => $choice === $goal,
            ], weekly_goal::CHOICES),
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
