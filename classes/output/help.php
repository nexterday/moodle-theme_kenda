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

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core\url;
use stdClass;
use theme_kenda\local\course_list;
use theme_kenda\local\course_teachers;

/**
 * Ways to get help: a message to a teacher that names the page, and the support of the site.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class help implements renderable, templatable {
    /**
     * Creates the panel.
     *
     * @param stdClass|null $course The course that the person needs help with, null if it is not known.
     * @param string $title Name of the page.
     * @param string $address Address of the page.
     */
    public function __construct(
        /** @var stdClass|null The course that the person needs help with. */
        private readonly ?stdClass $course,
        /** @var string Name of the page. */
        private readonly string $title,
        /** @var string Address of the page. */
        private readonly string $address,
    ) {
    }

    /**
     * Returns the course to ask about on pages that do not belong to one: the last one that was visited.
     *
     * @return stdClass|null
     */
    public static function find_course(): ?stdClass {
        $courses = (new course_list())->get_studied();
        return $courses ? get_course(reset($courses)->id) : null;
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $people = $this->course ? array_filter(course_teachers::get($this->course), course_teachers::can_message(...)) : [];
        $teachers = array_values(array_map(fn(stdClass $person) => [
            'id' => (int) $person->id,
            'name' => fullname($person),
        ], $people));

        return [
            'teachers' => $teachers,
            'hasteachers' => (bool) $teachers,
            'several' => count($teachers) > 1,
            'teacher' => $teachers[0] ?? null,
            'title' => $this->title,
            'address' => $this->address,
            'course' => $this->course ? [
                'name' => format_string($this->course->fullname, true, [
                    'context' => \context_course::instance($this->course->id),
                ]),
                'url' => (new url('/course/view.php', ['id' => $this->course->id]))->out(false),
            ] : null,
            'supporturl' => $this->get_support_url(),
        ];
    }

    /**
     * Returns the page to write to the support of the site.
     *
     * @return string Empty if the site has none.
     */
    private function get_support_url(): string {
        global $CFG;

        if (($CFG->supportavailability ?? CONTACT_SUPPORT_DISABLED) == CONTACT_SUPPORT_DISABLED) {
            return '';
        }
        return !empty($CFG->supportpage) ? $CFG->supportpage : (new url('/user/contactsitesupport.php'))->out(false);
    }
}
