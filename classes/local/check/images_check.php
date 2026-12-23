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

namespace theme_kenda\local\check;

use core\url;
use DOMDocument;

/**
 * Looks for pictures without a description for people who do not see them.
 *
 * It looks at the texts of the course, its sections and activities, and at the content of pages and books. An empty description
 * says that a picture is only decoration, so it counts as one.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class images_check implements check {
    #[\Override]
    public function get_name(): string {
        return 'images';
    }

    #[\Override]
    public function find(course_facts $facts): array {
        $findings = [];
        $count = self::count_missing((string) $facts->course->summary);
        if ($count) {
            $findings[] = $facts->create_for_course(self::get_detail($count));
        }
        foreach ($facts->get_sections() as $section) {
            $count = self::count_missing((string) $section->summary);
            if ($count) {
                $findings[] = $facts->create_for_section($section, self::get_detail($count));
            }
        }
        return [...$findings, ...$this->find_in_activities($facts), ...$this->find_in_books($facts)];
    }

    /**
     * Looks at the descriptions of activities and the content of pages.
     *
     * @param course_facts $facts The course.
     * @return finding[]
     */
    private function find_in_activities(course_facts $facts): array {
        global $DB;

        $findings = [];
        $activities = $facts->get_activities();
        foreach (array_unique(array_map(fn($cm) => $cm->modname, $activities)) as $module) {
            $fields = array_intersect(['intro', $module === 'page' ? 'content' : 'intro'], array_keys($DB->get_columns($module)));
            if (!$fields) {
                continue;
            }
            $fields = array_unique($fields);
            // Most texts have no pictures, and stay in the database.
            $like = implode(' OR ', array_map(fn($field) => $DB->sql_like($field, ":{$field}", false), $fields));
            $records = $DB->get_records_select(
                $module,
                "course = :course AND ({$like})",
                ['course' => $facts->course->id] + array_fill_keys($fields, '%<img%'),
                'id',
                'id, ' . implode(', ', $fields),
            );
            foreach ($records as $record) {
                $cm = $facts->modinfo->instances[$module][$record->id] ?? null;
                $count = array_sum(array_map(fn($field) => self::count_missing((string) $record->$field), $fields));
                if ($count && $cm && isset($activities[$cm->id])) {
                    $findings[] = $facts->create_for_activity($cm, self::get_detail($count));
                }
            }
        }
        return $findings;
    }

    /**
     * Looks at the chapters of books.
     *
     * @param course_facts $facts The course.
     * @return finding[]
     */
    private function find_in_books(course_facts $facts): array {
        global $DB;

        $books = array_filter($facts->get_activities(), fn($cm) => $cm->modname === 'book');
        if (!$books) {
            return [];
        }
        $chapters = $DB->get_records_sql(
            "SELECT c.id, c.bookid, c.title, c.content
               FROM {book_chapters} c
               JOIN {book} b ON b.id = c.bookid
              WHERE b.course = :course AND " . $DB->sql_like('c.content', ':image', false) . "
           ORDER BY c.bookid, c.pagenum",
            ['course' => $facts->course->id, 'image' => '%<img%'],
        );
        $findings = [];
        foreach ($chapters as $chapter) {
            $cm = $facts->modinfo->instances['book'][$chapter->bookid] ?? null;
            $count = self::count_missing($chapter->content);
            if (!$count || !$cm || !isset($books[$cm->id]) || !has_capability('mod/book:edit', $cm->context)) {
                continue;
            }
            $findings[] = $facts->create_for_activity(
                $cm,
                get_string('checkimages_chapter', 'theme_kenda', [
                    'chapter' => format_string($chapter->title, true, ['context' => $cm->context, 'escape' => false]),
                    'found' => self::get_detail($count),
                ]),
                new url('/mod/book/edit.php', ['cmid' => $cm->id, 'id' => $chapter->id]),
            );
        }
        return $findings;
    }

    /**
     * Counts the pictures in a text that say nothing about a description.
     *
     * @param string $html The text.
     * @return int
     */
    public static function count_missing(string $html): int {
        if (stripos($html, '<img') === false) {
            return 0;
        }
        $document = new DOMDocument();
        $before = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($before);
        $count = 0;
        foreach ($document->getElementsByTagName('img') as $image) {
            $hasdescription = $image->hasAttribute('alt') || trim($image->getAttribute('aria-label')) !== ''
                || $image->getAttribute('aria-hidden') === 'true'
                || in_array($image->getAttribute('role'), ['presentation', 'none'], true);
            $count += $hasdescription ? 0 : 1;
        }
        return $count;
    }

    /**
     * Says how many pictures have no description.
     *
     * @param int $count The number.
     * @return string
     */
    private static function get_detail(int $count): string {
        return $count === 1
            ? get_string('checkimages_one', 'theme_kenda')
            : get_string('checkimages_many', 'theme_kenda', $count);
    }
}
