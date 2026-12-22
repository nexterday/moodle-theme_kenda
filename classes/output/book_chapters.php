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

use context_module;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core\url;
use moodle_page;
use stdClass;

/**
 * The chapters of a book that a person may read, and the place of the open one.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class book_chapters implements renderable, templatable {
    /**
     * Creates the list.
     *
     * @param stdClass[] $chapters What the person may read, prepared by the book, in their order.
     * @param int $position The place of the open chapter in the list, from 0 on.
     * @param stdClass $book The book.
     * @param int $cmid The activity.
     */
    private function __construct(
        /** @var stdClass[] What the person may read, prepared by the book, in their order. */
        private readonly array $chapters,
        /** @var int The place of the open chapter in the list, from 0 on. */
        private readonly int $position,
        /** @var stdClass The book. */
        private readonly stdClass $book,
        /** @var int The activity. */
        private readonly int $cmid,
    ) {
    }

    /**
     * Creates the list for the page of a chapter.
     *
     * @param moodle_page $page The page.
     * @return self|null Null if the page does not show a chapter.
     */
    public static function create(moodle_page $page): ?self {
        global $CFG;

        $chapterid = (int) $page->url->get_param('chapterid');
        if ($page->cm?->modname !== 'book' || !$chapterid) {
            return null;
        }
        require_once("{$CFG->dirroot}/mod/book/locallib.php");

        $viewhidden = has_capability('mod/book:viewhiddenchapters', $page->context);
        $chapters = array_filter(
            book_preload_chapters($page->activityrecord),
            fn(stdClass $chapter) => !$chapter->hidden || $viewhidden,
        );
        $position = array_search($chapterid, array_map('intval', array_keys($chapters)), true);
        return $position === false ? null : new self($chapters, $position, $page->activityrecord, (int) $page->cm->id);
    }

    /**
     * Returns the name of the open chapter.
     *
     * @return string Plain text.
     */
    public function get_current_title(): string {
        $chapter = array_values($this->chapters)[$this->position];
        return format_string($chapter->title, true, ['context' => context_module::instance($this->cmid), 'escape' => false]);
    }

    /**
     * Returns the data for the templates.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $context = context_module::instance($this->cmid);
        $items = [];
        foreach (array_values($this->chapters) as $index => $chapter) {
            $items[] = [
                'title' => $this->get_title($chapter, $context),
                'url' => (new url('/mod/book/view.php', ['id' => $this->cmid, 'chapterid' => $chapter->id]))->out(false),
                'sub' => (bool) $chapter->subchapter,
                'hidden' => (bool) $chapter->hidden,
                'current' => $index === $this->position,
            ];
        }
        $number = $this->position + 1;
        $count = count($items);
        return [
            'items' => $items,
            'number' => $number,
            'count' => $count,
            'place' => get_string('chapterplace', 'theme_kenda', ['number' => $number, 'count' => $count]),
            'previous' => $items[$this->position - 1] ?? null,
            'next' => $items[$this->position + 1] ?? null,
        ];
    }

    /**
     * Returns the title of a chapter as the book shows it.
     *
     * @param stdClass $chapter The chapter.
     * @param context_module $context The context of the book.
     * @return string HTML.
     */
    private function get_title(stdClass $chapter, context_module $context): string {
        // The number of the book needs the main chapter, which can be hidden from this person.
        if ($chapter->parent && !isset($this->chapters[$chapter->parent])) {
            return format_string($chapter->title, true, ['context' => $context]);
        }
        return book_get_chapter_title($chapter->id, $this->chapters, $this->book, $context);
    }
}
