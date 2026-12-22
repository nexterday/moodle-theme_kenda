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

use moodle_url;

/**
 * Activities that the current person opened last.
 *
 * Moodle keeps this list for one of its blocks. Nothing else is stored for the search.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class palette_recent {
    /** @var string The table of the block. */
    private const TABLE = 'block_recentlyaccesseditems';

    /** @var int How many entries are read for each one that is shown, because some cannot be opened any more. */
    private const SPARE = 3;

    /**
     * Returns the activities.
     *
     * @param int $limit Largest number of results.
     * @param int $cmid The activity that is open, which does not help here.
     * @return array[] Items with label and hint as HTML, url and icon.
     */
    public function find(int $limit, int $cmid = 0): array {
        global $DB, $USER;

        if (!isloggedin() || isguestuser() || !$DB->get_manager()->table_exists(self::TABLE)) {
            return [];
        }
        $items = [];
        $records = $DB->get_records(
            self::TABLE,
            ['userid' => $USER->id],
            'timeaccess DESC, id DESC',
            'id, courseid, cmid',
            0,
            $limit * self::SPARE,
        );
        foreach ($records as $record) {
            $item = (int) $record->cmid === $cmid ? null : $this->export((int) $record->courseid, (int) $record->cmid);
            if ($item && count($items) < $limit) {
                $items[] = $item;
            }
        }
        return $items;
    }

    /**
     * Returns the data of an activity.
     *
     * @param int $courseid The course.
     * @param int $cmid The activity.
     * @return array|null Null if the person cannot open it any more.
     */
    private function export(int $courseid, int $cmid): ?array {
        global $DB;

        $course = $DB->get_record('course', ['id' => $courseid]);
        if (!$course || !can_access_course($course, null, '', true)) {
            return null;
        }
        $cm = get_fast_modinfo($course)->cms[$cmid] ?? null;
        if (!$cm || !$cm->uservisible || !$cm->url) {
            return null;
        }
        return [
            'label' => $cm->get_formatted_name(),
            'hint' => format_string($course->shortname, true, ['context' => \context_course::instance($courseid)]),
            'url' => (new moodle_url($cm->url))->out(false),
            'icon' => 'i/calendareventtime',
        ];
    }
}
