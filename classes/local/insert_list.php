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

use core_course\local\factory\content_item_service_factory;
use moodle_url;
use stdClass;

/**
 * What the current person can add to a course.
 *
 * The list is the one of Moodle. So it follows the capabilities and the settings of the site, and has the activities of
 * all plugins.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class insert_list {
    /** @var int Largest number of suggestions. */
    public const MAX_SUGGESTIONS = 5;

    /**
     * Creates the list.
     *
     * @param stdClass $course The course. The caller checks that the person may enter it.
     */
    public function __construct(
        /** @var stdClass The course. */
        private readonly stdClass $course,
    ) {
    }

    /**
     * Returns the activities and resources.
     *
     * @return array[] Groups with a label as plain text and items: label as HTML, icon as HTML, hint and url.
     */
    public function get_groups(): array {
        global $USER;

        if (!has_capability('moodle/course:manageactivities', \context_course::instance($this->course->id))) {
            return [];
        }
        $service = content_item_service_factory::get_content_item_service();
        $items = $service->get_content_items_for_user_in_course($USER, $this->course);
        $used = $this->count_used();
        $rank = fn(stdClass $item): int => ($item->favourite ? 1000 : 0) + ($used[$item->name] ?? 0)
            + (!empty($item->recommended) ? 1 : 0);

        $suggested = array_filter($items, fn(stdClass $item) => $rank($item) > 0);
        usort($suggested, fn(stdClass $first, stdClass $second) => $rank($second) <=> $rank($first));
        $suggested = array_slice($suggested, 0, self::MAX_SUGGESTIONS);
        $names = array_column($suggested, 'link');
        $others = array_filter($items, fn(stdClass $item) => !in_array($item->link, $names, true));

        $groups = [
            ['label' => get_string('insertsuggested', 'theme_kenda'), 'items' => array_map($this->export(...), $suggested)],
            ['label' => get_string('insertall', 'theme_kenda'), 'items' => array_values(array_map($this->export(...), $others))],
        ];
        return array_values(array_filter($groups, fn(array $group) => (bool) $group['items']));
    }

    /**
     * Counts the activities of the course by their module.
     *
     * @return int[]
     */
    private function count_used(): array {
        return array_map('count', get_fast_modinfo($this->course)->get_instances());
    }

    /**
     * Returns the data of something that can be added.
     *
     * @param stdClass $item The item of Moodle.
     * @return array
     */
    private function export(stdClass $item): array {
        return [
            'label' => s($item->title),
            'icon' => $item->icon,
            'hint' => '',
            'url' => (new moodle_url($item->link))->out(false),
        ];
    }
}
