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
use moodle_page;
use theme_kenda\local\course_updates;
use theme_kenda\local\features;

/**
 * What was added or changed in a course since the last visit, for people who learn in it.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class whats_new implements renderable, templatable {
    /** @var int Largest number of activities in the list. */
    public const LIMIT = 10;

    /**
     * Creates the list.
     *
     * @param array[] $updates What course_updates::get() returns.
     * @param int $since When the person was here before.
     */
    private function __construct(
        /** @var array[] What course_updates::get() returns. */
        private readonly array $updates,
        /** @var int When the person was here before. */
        private readonly int $since,
    ) {
    }

    /**
     * Creates the list of a page.
     *
     * @param moodle_page $page The page.
     * @return self|null Null if there is nothing new, on other pages, on the first visit, and for people who build the course.
     */
    public static function create(moodle_page $page): ?self {
        if (!course_start::is_course_page($page) || $page->user_is_editing() || !features::is_enabled('whatsnew')) {
            return null;
        }
        $since = course_updates::get_last_visit((int) $page->course->id);
        if (!$since || has_capability('moodle/course:manageactivities', context_course::instance($page->course->id))) {
            return null;
        }
        $updates = course_updates::get($page->course, $since);
        return $updates ? new self($updates, $since) : null;
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        return [
            'count' => count($this->updates),
            'since' => userdate($this->since, get_string('strftimedatetimeshort', 'langconfig')),
            'items' => array_map(fn(array $update) => [
                'name' => $update['cm']->get_formatted_name(),
                'type' => $update['cm']->get_module_type_name()->out(),
                'url' => $update['cm']->url->out(false),
                'isnew' => $update['isnew'],
            ], array_slice($this->updates, 0, self::LIMIT)),
            'more' => max(0, count($this->updates) - self::LIMIT),
        ];
    }
}
