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

use context_course;
use moodle_url;
use stdClass;

/**
 * The courses of the current person.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_list {
    /** @var int Largest number of courses in the drawer. */
    public const LIMIT = 50;

    /** @var string[] Any of these makes a course one that the person teaches. */
    private const TEACHING = ['moodle/course:manageactivities', 'moodle/grade:viewall'];

    /**
     * Tells whether the page "My courses" can be used. New sites have it switched off since Moodle 5.3.
     *
     * @return bool
     */
    public static function has_page(): bool {
        global $CFG;

        // Older versions of Moodle do not have the switch.
        return (bool) ($CFG->enablemycourses ?? true);
    }

    /**
     * Returns the page with all courses, for people who need more than the drawer.
     *
     * @return moodle_url
     */
    public static function get_url(): moodle_url {
        return new moodle_url(self::has_page() ? '/my/courses.php' : '/course/index.php');
    }

    /**
     * Returns the courses that were visited last.
     *
     * @param bool $teaching Whether to leave out courses that the person does not teach.
     * @return stdClass[] One more than LIMIT if there are more.
     */
    public function get(bool $teaching = false): array {
        // Which courses someone teaches is not known to the database, so all of them are needed then.
        $courses = enrol_get_my_courses([], 'ul.timeaccess DESC', $teaching ? 0 : self::LIMIT + 1);
        if ($teaching) {
            $courses = array_filter($courses, $this->teaches(...));
        }
        return array_slice(array_values($courses), 0, self::LIMIT + 1);
    }

    /**
     * Returns the courses in which the person learns, the last one that was visited first.
     *
     * @param bool $all Whether to add those that the person teaches.
     * @return stdClass[]
     */
    public function get_studied(bool $all = false): array {
        $courses = enrol_get_my_courses(['format'], 'ul.timeaccess DESC');
        if (!$all) {
            $courses = array_filter($courses, fn(stdClass $course) => !$this->teaches($course));
        }
        // Databases do not agree where courses belong that were never visited.
        usort($courses, fn(stdClass $a, stdClass $b) => ($b->lastaccessed ?? 0) <=> ($a->lastaccessed ?? 0));
        return $courses;
    }

    /**
     * Tells whether the person teaches in any course.
     *
     * @return bool
     */
    public function is_teaching(): bool {
        foreach (enrol_get_my_courses() as $course) {
            if ($this->teaches($course)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Tells whether the person teaches a course. Permissions count, not the name of the role.
     *
     * @param stdClass $course The course.
     * @return bool
     */
    public function teaches(stdClass $course): bool {
        return has_any_capability(self::TEACHING, context_course::instance($course->id));
    }
}
