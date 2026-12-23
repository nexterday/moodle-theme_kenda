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

use cm_info;
use stdClass;

/**
 * What was added to a course or changed in it since somebody was there.
 *
 * Moodle knows when an activity was added. When its settings were saved last is only in the tables of the activities, so
 * Kenda keeps that time itself, one row for each activity.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_updates {
    /** @var string Table with the times of the changes. */
    private const TABLE = 'theme_kenda_updates';

    /**
     * Returns when the current person was in a course before they signed in this time.
     *
     * @param int $courseid The course.
     * @return int 0 if this is their first visit.
     */
    public static function get_last_visit(int $courseid): int {
        global $USER;

        return (int) ($USER->lastcourseaccess[$courseid] ?? 0);
    }

    /**
     * Returns what is new, the newest first. It needs one query.
     *
     * @param stdClass $course The course.
     * @param int $since The time.
     * @return array[] cm, isnew and time.
     */
    public static function get(stdClass $course, int $since): array {
        global $DB;

        $changes = $DB->get_records_select_menu(
            self::TABLE,
            'courseid = ? AND timemodified > ?',
            [$course->id, $since],
            '',
            'cmid, timemodified',
        );
        $updates = [];
        foreach (get_fast_modinfo($course)->get_cms() as $cm) {
            $isnew = $cm->added > $since;
            if (($isnew || isset($changes[$cm->id])) && self::is_shown($cm)) {
                $updates[] = ['cm' => $cm, 'isnew' => $isnew, 'time' => max((int) $cm->added, (int) ($changes[$cm->id] ?? 0))];
            }
        }
        usort($updates, fn(array $a, array $b) => [$b['time'], $b['cm']->id] <=> [$a['time'], $a['cm']->id]);
        return $updates;
    }

    /**
     * Remembers that an activity was changed now.
     *
     * @param int $courseid The course.
     * @param int $cmid The activity.
     * @param int $time The time.
     */
    public static function add(int $courseid, int $cmid, int $time): void {
        global $DB;

        $id = $DB->get_field(self::TABLE, 'id', ['cmid' => $cmid]);
        $record = ['courseid' => $courseid, 'cmid' => $cmid, 'timemodified' => $time];
        if ($id) {
            $DB->update_record(self::TABLE, ['id' => $id] + $record);
            return;
        }
        try {
            $DB->insert_record(self::TABLE, $record);
        } catch (\dml_write_exception $e) {
            // Somebody else has changed the activity in the same moment, and their row says the same.
            if (!$DB->record_exists(self::TABLE, ['cmid' => $cmid])) {
                throw $e;
            }
        }
    }

    /**
     * Forgets an activity.
     *
     * @param int $cmid The activity.
     */
    public static function delete(int $cmid): void {
        global $DB;

        $DB->delete_records(self::TABLE, ['cmid' => $cmid]);
    }

    /**
     * Forgets all activities of a course.
     *
     * @param int $courseid The course.
     */
    public static function delete_course(int $courseid): void {
        global $DB;

        $DB->delete_records(self::TABLE, ['courseid' => $courseid]);
    }

    /**
     * Tells whether the person can open an activity and finds it on the page of the course.
     *
     * @param cm_info $cm The activity.
     * @return bool
     */
    private static function is_shown(cm_info $cm): bool {
        return $cm->uservisible && $cm->is_visible_on_course_page() && $cm->url && !$cm->deletioninprogress;
    }
}
