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
use core\url;
use moodle_page;
use stdClass;

/**
 * One click to see a course as a student, and one click back. This is the role switch of Moodle, with its rules.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class student_view {
    /**
     * Tells whether a page has the button.
     *
     * Whether there is a role to switch to is only looked up after the click, so that the page needs no query for it.
     *
     * @param moodle_page $page The page.
     * @return bool
     */
    public static function has_button(moodle_page $page): bool {
        $iscourse = (int) $page->course->id !== (int) SITEID;
        $isview = str_starts_with($page->pagetype, 'course-view-') || ($page->cm && str_ends_with($page->pagetype, '-view'));
        return $iscourse && $isview && features::is_enabled('studentview') && !is_role_switched($page->course->id)
            && has_capability('moodle/role:switchroles', context_course::instance($page->course->id));
    }

    /**
     * Returns the name of the role that the person has switched to in a course.
     *
     * @param stdClass $course The course.
     * @return string HTML, empty if the person has their own roles.
     */
    public static function get_role_name(stdClass $course): string {
        global $DB, $USER;

        if ((int) $course->id === (int) SITEID || !is_role_switched($course->id)) {
            return '';
        }
        $context = context_course::instance($course->id);
        $role = $DB->get_record('role', ['id' => $USER->access['rsw'][$context->path]]);
        return $role ? role_get_name($role, $context) : '';
    }

    /**
     * Switches to the role of a student.
     *
     * @param stdClass $course The course.
     * @return bool Whether there is such a role and the person may switch to it.
     */
    public static function start(stdClass $course): bool {
        $context = context_course::instance($course->id);
        if (!has_capability('moodle/role:switchroles', $context)) {
            return false;
        }
        $roles = array_intersect(
            array_keys(get_switchable_roles($context)),
            array_map(fn(stdClass $role) => $role->id, get_archetype_roles('student')),
        );
        return $roles && role_switch((int) reset($roles), $context);
    }

    /**
     * Returns to the roles of the person.
     *
     * @param stdClass $course The course.
     */
    public static function end(stdClass $course): void {
        role_switch(0, context_course::instance($course->id));
    }

    /**
     * Returns the page to go to after the switch: the activity, if the role may open it, or the course.
     *
     * @param stdClass $course The course.
     * @param int $cmid The activity, 0 for none.
     * @return url
     */
    public static function get_target(stdClass $course, int $cmid): url {
        // What can be seen was worked out for the other role.
        \course_modinfo::clear_instance_cache($course->id);
        $cm = $cmid ? (get_fast_modinfo($course)->cms[$cmid] ?? null) : null;
        return $cm?->uservisible && $cm->url ? $cm->url : new url('/course/view.php', ['id' => $course->id]);
    }
}
