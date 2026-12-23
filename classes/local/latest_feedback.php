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
use grade_grade;
use grade_item;
use moodle_url;
use stdClass;

/**
 * The last grade or comment that the current person got.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class latest_feedback {
    /** @var int After this time, it is no longer new. */
    private const MAX_AGE = 14 * DAYSECS;

    /** @var int Number of grades to look at, because some may be hidden. */
    private const TRIES = 10;

    /**
     * Returns the last grade that the person may see.
     *
     * @param stdClass[] $courses The courses of the person.
     * @return array|null Name and course as HTML, grade and url.
     */
    public static function get(array $courses): ?array {
        global $CFG, $DB, $USER;

        require_once($CFG->libdir . '/gradelib.php');
        $courses = array_filter(array_column($courses, null, 'id'), self::shows_grades(...));
        if (!$courses) {
            return null;
        }

        [$insql, $params] = $DB->get_in_or_equal(array_keys($courses), SQL_PARAMS_NAMED);
        $sql = "SELECT gg.id
                  FROM {grade_grades} gg
                  JOIN {grade_items} gi ON gi.id = gg.itemid
                 WHERE gg.userid = :userid AND gi.itemtype = 'mod' AND gi.courseid {$insql}
                       AND gg.finalgrade IS NOT NULL AND gg.timemodified > :since
              ORDER BY gg.timemodified DESC, gg.id DESC";
        $params += ['userid' => $USER->id, 'since' => time() - self::MAX_AGE];
        foreach (array_keys($DB->get_records_sql($sql, $params, 0, self::TRIES)) as $id) {
            $found = self::export(grade_grade::fetch(['id' => $id]), $courses);
            if ($found) {
                return $found;
            }
        }
        return null;
    }

    /**
     * Tells whether the person may see grades in a course.
     *
     * @param stdClass $course The course.
     * @return bool
     */
    private static function shows_grades(stdClass $course): bool {
        global $CFG;

        // The user report can show the feedback without the grades.
        return get_course($course->id)->showgrades
            && has_capability('moodle/grade:view', context_course::instance($course->id))
            && grade_get_setting($course->id, 'report_user_showgrade', !empty($CFG->grade_report_user_showgrade));
    }

    /**
     * Returns the data of a grade.
     *
     * @param grade_grade $grade The grade.
     * @param stdClass[] $courses The courses by id.
     * @return array|null Null if the grade or the activity is hidden.
     */
    private static function export(grade_grade $grade, array $courses): ?array {
        $item = grade_item::fetch(['id' => $grade->itemid]);
        $grade->grade_item = $item;
        $cm = get_fast_modinfo($item->courseid)->instances[$item->itemmodule][$item->iteminstance] ?? null;
        if (!$cm?->uservisible || $grade->is_hidden()) {
            return null;
        }
        return [
            'name' => $cm->get_formatted_name(),
            'course' => format_string($courses[$item->courseid]->fullname, true, [
                'context' => context_course::instance($item->courseid),
            ]),
            'grade' => grade_format_gradevalue($grade->finalgrade, $item),
            'url' => ($cm->url ?? new moodle_url('/grade/report/user/index.php', ['id' => $item->courseid]))->out(false),
        ];
    }
}
