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
use core_message\api;
use core_user\fields;
use stdClass;

/**
 * The people who teach a course, for those who learn in it.
 *
 * Permissions count, not the names of roles: a teacher is somebody who is enrolled and can see all grades.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_teachers {
    /** @var int Largest number of people to look at. */
    private const MAX_CANDIDATES = 50;

    /**
     * Returns the teachers of a course. With separate groups, those of other groups are left out.
     *
     * @param stdClass $course The course.
     * @param int $limit Largest number.
     * @return stdClass[] The people, with the fields for their name, picture and last access.
     */
    public static function get(stdClass $course, int $limit = 5): array {
        global $USER;

        $context = context_course::instance($course->id);
        $fields = fields::for_userpic()->including('lastaccess', 'suspended', 'deleted');
        $names = $fields->get_sql('u', false, '', '', false)->selects;
        $people = get_enrolled_users($context, 'moodle/grade:viewall', 0, $names, null, 0, self::MAX_CANDIDATES, true);
        $people = array_filter(
            $people,
            fn(stdClass $person) => !$person->suspended && $person->id != $USER->id
                && self::shares_group($person, $course, $context) && self::shows_profile($person, $course),
        );
        return array_slice(array_values($people), 0, $limit);
    }

    /**
     * Tells whether the current person can write to somebody.
     *
     * @param stdClass $person The other person.
     * @return bool
     */
    public static function can_message(stdClass $person): bool {
        global $CFG, $USER;

        return !empty($CFG->messaging) && isloggedin() && !isguestuser()
            && api::can_send_message((int) $person->id, (int) $USER->id);
    }

    /**
     * Tells whether the current person may see who somebody is.
     *
     * @param stdClass $person The other person.
     * @param stdClass $course The course.
     * @return bool
     */
    private static function shows_profile(stdClass $person, stdClass $course): bool {
        global $CFG;

        if (method_exists(\core_user::class, 'can_view_profile')) {
            return \core_user::can_view_profile($person, $course);
        }
        // Before Moodle 5.3.
        require_once($CFG->dirroot . '/user/lib.php');
        return user_can_view_profile($person, $course);
    }

    /**
     * Tells whether a teacher is there for the groups of the current person.
     *
     * @param stdClass $person The teacher.
     * @param stdClass $course The course.
     * @param context_course $context Its context.
     * @return bool
     */
    private static function shares_group(stdClass $person, stdClass $course, context_course $context): bool {
        global $USER;

        if (groups_get_course_groupmode($course) != SEPARATEGROUPS || has_capability('moodle/site:accessallgroups', $context)) {
            return true;
        }
        // Groups count even if their members are hidden. Without a group, it depends on who may see the profile.
        $theirs = groups_get_user_groups($course->id, $person->id, true)[0];
        return !$theirs || array_intersect($theirs, groups_get_user_groups($course->id, $USER->id, true)[0]);
    }
}
