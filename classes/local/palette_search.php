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
use context_system;
use core_course_category;
use core_text;
use moodle_url;
use stdClass;

/**
 * Finds actions, activities, courses, people and pages of the site administration by their names.
 *
 * Everything in the result is something that the current person may open.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class palette_search {
    /** @var int Shortest text that is searched for. */
    public const MIN_LENGTH = 2;

    /** @var int Longest text that is searched for. */
    public const MAX_LENGTH = 100;

    /** @var int Largest number of results of each kind. */
    public const LIMIT = 8;

    /** @var int Largest number of people. */
    private const MAX_PEOPLE = 5;

    /** @var int Largest number of activities that were opened last. */
    private const MAX_RECENT = 5;

    /** @var string The text, in lower case. */
    private readonly string $query;

    /** @var string[] The words in it. All of them have to be in a name. */
    private readonly array $words;

    /**
     * Prepares the search.
     *
     * @param string $query What the person typed.
     * @param int $courseid The course that is open, 0 for none.
     * @param int $cmid The activity that is open, 0 for none.
     */
    public function __construct(
        string $query,
        /** @var int The course that is open. */
        private readonly int $courseid = 0,
        /** @var int The activity that is open. */
        private readonly int $cmid = 0,
    ) {
        $this->query = trim(core_text::substr(core_text::strtolower($query), 0, self::MAX_LENGTH));
        $this->words = preg_split('/\s+/u', $this->query, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * Returns the results.
     *
     * @return array[] Groups with a label as plain text and items: label and hint as HTML, url and icon.
     */
    public function get_groups(): array {
        if ($this->query === '') {
            return $this->get_suggestions();
        }
        if (core_text::strlen($this->query) < self::MIN_LENGTH) {
            return [];
        }

        $actions = new palette_actions($this->get_course());
        $groups = [
            ['label' => get_string('palettedo', 'theme_kenda'), 'items' => $actions->find($this->rank(...), self::LIMIT)],
            ['label' => get_string('paletteactivities', 'theme_kenda'), 'items' => $this->find_activities()],
            ['label' => get_string('courses'), 'items' => $this->find_courses()],
            [
                'label' => get_string('palettepeople', 'theme_kenda'),
                'items' => (new palette_people())->find($this->query, self::MAX_PEOPLE),
            ],
            ['label' => get_string('administrationsite'), 'items' => $this->find_administration()],
        ];
        return array_values(array_filter($groups, fn(array $group) => (bool) $group['items']));
    }

    /**
     * Returns what the person may want before they type anything: the last activities, and what they can do here.
     *
     * @return array[]
     */
    private function get_suggestions(): array {
        $groups = [
            [
                'label' => get_string('paletterecent', 'theme_kenda'),
                'items' => (new palette_recent())->find(self::MAX_RECENT, $this->cmid),
            ],
            [
                'label' => get_string('palettedo', 'theme_kenda'),
                'items' => (new palette_actions($this->get_course()))->get_general(),
            ],
        ];
        return array_values(array_filter($groups, fn(array $group) => (bool) $group['items']));
    }

    /**
     * Returns the course that is open.
     *
     * @return stdClass|null Null if there is none, or if the person may not enter it.
     */
    private function get_course(): ?stdClass {
        global $DB;

        $course = $this->courseid ? $DB->get_record('course', ['id' => $this->courseid]) : false;
        return $course && can_access_course($course, null, '', true) ? $course : null;
    }

    /**
     * Tells how well a name fits.
     *
     * @param string $name The name as HTML.
     * @return int 3 if it starts with the text, 2 if the text is in it, 1 if all words are in it, otherwise 0.
     */
    public function rank(string $name): int {
        $name = core_text::strtolower(html_entity_decode(strip_tags($name), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        foreach ($this->words as $word) {
            if (!str_contains($name, $word)) {
                return 0;
            }
        }
        return match (true) {
            !$this->words => 0,
            str_starts_with($name, $this->query) => 3,
            str_contains($name, $this->query) => 2,
            default => 1,
        };
    }

    /**
     * Finds activities in the course that is open.
     *
     * @return array[]
     */
    private function find_activities(): array {
        $course = $this->get_course();
        if (!$course) {
            return [];
        }

        $found = [];
        foreach (get_fast_modinfo($course)->get_cms() as $cm) {
            $rank = $this->is_open($cm) ? $this->rank($cm->get_formatted_name()) : 0;
            if ($rank) {
                $found[] = [
                    'rank' => $rank,
                    'label' => $cm->get_formatted_name(),
                    'hint' => s($cm->get_module_type_name()),
                    'url' => $cm->url->out(false),
                    'icon' => 'i/folder',
                ];
            }
        }
        return self::get_best($found, self::LIMIT);
    }

    /**
     * Returns the results that fit best. Those that fit equally well stay in their order.
     *
     * @param array[] $found Results with their rank.
     * @param int $limit Largest number of results.
     * @return array[]
     */
    public static function get_best(array $found, int $limit): array {
        usort($found, fn(array $first, array $second) => $second['rank'] <=> $first['rank']);
        return array_slice($found, 0, $limit);
    }

    /**
     * Tells whether the person can see an activity on the course page and open it.
     *
     * @param cm_info $cm The activity.
     * @return bool
     */
    private function is_open(cm_info $cm): bool {
        return $cm->uservisible && $cm->url && $cm->is_visible_on_course_page();
    }

    /**
     * Finds courses: first those of the person, then all others that they can see.
     *
     * @return array[]
     */
    private function find_courses(): array {
        $mine = array_filter(
            enrol_get_my_courses([], 'ul.timeaccess DESC'),
            fn(stdClass $course) => $this->rank($this->get_course_name($course)) || $this->rank(s($course->shortname)),
        );
        $courses = array_slice($mine, 0, self::LIMIT, true);
        if (count($courses) < self::LIMIT) {
            // One more for each course that may be in both lists.
            $limit = self::LIMIT + count($courses);
            foreach (core_course_category::search_courses(['search' => $this->query], ['limit' => $limit]) as $id => $course) {
                $courses[$id] ??= $course;
            }
        }

        $courses = array_slice($courses, 0, self::LIMIT);
        $categories = core_course_category::get_many(array_unique(array_map(fn(object $course) => $course->category, $courses)));
        return array_map(function (object $course) use ($categories): array {
            $category = $categories[$course->category] ?? null;
            return [
                'label' => $this->get_course_name($course),
                'hint' => $category && $category->is_uservisible() ? $category->get_formatted_name() : '',
                'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
                'icon' => 'i/course',
            ];
        }, $courses);
    }

    /**
     * Returns the name of a course.
     *
     * @param object $course The course, as a record or as an element of a list.
     * @return string HTML.
     */
    private function get_course_name(object $course): string {
        $context = \context_course::instance($course->id, IGNORE_MISSING) ?: context_system::instance();
        return format_string($course->fullname, true, ['context' => $context]);
    }

    /**
     * Finds pages and settings of the site administration. Moodle builds the whole tree for that, so it needs three letters.
     *
     * @return array[]
     */
    private function find_administration(): array {
        return core_text::strlen($this->query) < 3 ? [] : (new admin_search($this->rank(...)))->find(self::LIMIT);
    }
}
