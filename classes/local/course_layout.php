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

/**
 * How the page of a course starts.
 *
 * A layout is a view of the steps that a course has anyway. The format of the course and its page stay as they are.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_layout {
    /** @var string Only the page of the course format. */
    public const PLAIN = 'plain';

    /** @var string The next step, then one unit after the other. */
    public const SYLLABUS = 'syllabus_hub';

    /** @var string The next step beside a list of all others. */
    public const PLAYLIST = 'cinema_playlist';

    /** @var string Steps in columns. */
    public const BOARD = 'kanban_sprint';

    /** @var string[] All of them. */
    public const ALL = [self::PLAIN, self::SYLLABUS, self::PLAYLIST, self::BOARD];

    /** @var string The table with the choices of courses. */
    private const TABLE = 'theme_kenda_courses';

    /**
     * Returns the layout of a course: its own choice, or else the one of the site, or else the one of the preset.
     *
     * @param int $courseid The course.
     * @param string $preset The layout of the preset, empty if there is none.
     * @return string One of the constants.
     */
    public static function get(int $courseid, string $preset = ''): string {
        $layout = self::get_choice($courseid) ?: (string) get_config('theme_kenda', 'courselayout') ?: $preset;
        return in_array($layout, self::ALL, true) ? $layout : self::PLAIN;
    }

    /**
     * Returns what somebody chose for a course.
     *
     * @param int $courseid The course.
     * @return string Empty if the course is like all others.
     */
    public static function get_choice(int $courseid): string {
        global $DB;

        return (string) $DB->get_field(self::TABLE, 'layout', ['courseid' => $courseid]);
    }

    /**
     * Remembers the layout of a course.
     *
     * @param int $courseid The course.
     * @param string $layout One of the constants. Everything else makes the course like all others.
     */
    public static function set_choice(int $courseid, string $layout): void {
        global $DB;

        if (!in_array($layout, self::ALL, true)) {
            $DB->delete_records(self::TABLE, ['courseid' => $courseid]);
            return;
        }
        $id = $DB->get_field(self::TABLE, 'id', ['courseid' => $courseid]);
        if ($id) {
            $DB->set_field(self::TABLE, 'layout', $layout, ['id' => $id]);
        } else {
            $DB->insert_record(self::TABLE, ['courseid' => $courseid, 'layout' => $layout]);
        }
    }

    /**
     * Returns the names of the layouts.
     *
     * @return string[] By layout.
     */
    public static function get_names(): array {
        $names = [];
        foreach (self::ALL as $layout) {
            $names[$layout] = get_string("courselayout_{$layout}", 'theme_kenda');
        }
        return $names;
    }
}
