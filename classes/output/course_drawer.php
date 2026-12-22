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
use core_course_category;
use moodle_url;
use stdClass;
use theme_kenda\local\course_list;

/**
 * The courses of the current person, the one that was visited last comes first.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_drawer implements renderable, templatable {
    /** @var int From this number of courses on, there is a field to search them. */
    private const FILTER_FROM = 8;

    /**
     * Creates the list.
     *
     * @param bool $teaching Whether to show only courses that the person teaches.
     * @param bool $peek Whether to offer a look into the courses.
     */
    public function __construct(
        /** @var bool Whether to show only courses that the person teaches. */
        private readonly bool $teaching = false,
        /** @var bool Whether to offer a look into the courses. */
        private readonly bool $peek = true,
    ) {
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $courses = (new course_list())->get($this->teaching);
        $hasmore = count($courses) > course_list::LIMIT;
        $courses = array_slice($courses, 0, course_list::LIMIT);
        $categories = core_course_category::get_many(array_unique(array_column($courses, 'category')));

        return [
            'courses' => array_map(fn(stdClass $course) => $this->export_course($course, $categories), $courses),
            'hascourses' => (bool) $courses,
            'filter' => count($courses) >= self::FILTER_FROM,
            'hasmore' => $hasmore,
            'peek' => $this->peek,
            'allurl' => course_list::get_url()->out(false),
        ];
    }

    /**
     * Returns the data of a course.
     *
     * @param stdClass $course The course.
     * @param core_course_category[] $categories The categories of the courses.
     * @return array
     */
    private function export_course(stdClass $course, array $categories): array {
        $context = context_course::instance($course->id);
        $category = $categories[$course->category] ?? null;
        return [
            'name' => format_string($course->fullname, true, ['context' => $context]),
            'category' => $category && $category->is_uservisible() ? $category->get_formatted_name() : '',
            'hidden' => !$course->visible,
            'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'contextid' => $context->id,
        ];
    }
}
