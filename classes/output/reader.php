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
use core\session\manager;
use core\url;
use moodle_page;
use theme_kenda\local\reading_comfort;
use theme_kenda\local\studios;

/**
 * Help for reading: a bar above pages, books, files and links, and the way to the next chapter below a book.
 *
 * The content stays as it is. What a person likes, such as larger text, is inherited from the element around it.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reader implements renderable, templatable {
    /** @var string[] Activities with text on the page. */
    private const TEXT = ['page', 'book'];

    /** @var string[] Activities that show something to read or watch, often in a frame. */
    private const MEDIA = ['resource', 'url'];

    /**
     * Creates the bar.
     *
     * @param moodle_page $page The page of an activity.
     * @param bool $hastext Whether there is text that the reader can work with.
     * @param bool $hasnotes Whether the person can take notes.
     * @param book_chapters|null $chapters The chapters, if this is a book.
     */
    private function __construct(
        /** @var moodle_page The page of an activity. */
        private readonly moodle_page $page,
        /** @var bool Whether there is text that the reader can work with. */
        public readonly bool $hastext,
        /** @var bool Whether the person can take notes. */
        public readonly bool $hasnotes,
        /** @var book_chapters|null The chapters, if this is a book. */
        public readonly ?book_chapters $chapters,
    ) {
    }

    /**
     * Creates the bar for a page.
     *
     * @param moodle_page $page The page.
     * @return self|null Null if there is nothing to read, or nothing to offer.
     */
    public static function create(moodle_page $page): ?self {
        $module = $page->cm?->modname;
        if (
            !in_array($module, [...self::TEXT, ...self::MEDIA], true)
            || $page->pagelayout !== 'incourse'
            || $page->pagetype !== "mod-{$module}-view"
            || $page->user_is_editing()
            || !studios::is_enabled(studios::READER)
        ) {
            return null;
        }
        // Notes stay in the browser. All guests are the same person, and an administrator is not the one they look as.
        $hasnotes = isloggedin() && !isguestuser() && !manager::is_loggedinas();
        $hastext = in_array($module, self::TEXT, true);
        return $hastext || $hasnotes ? new self($page, $hastext, $hasnotes, book_chapters::create($page)) : null;
    }

    /**
     * Returns the classes for the body.
     *
     * @return string[]
     */
    public function get_body_classes(): array {
        return $this->hastext ? reading_comfort::get_body_classes() : [];
    }

    /**
     * Returns the data for the bar.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        return [
            'hastext' => $this->hastext,
            'chapters' => $this->chapters?->export_for_template($output),
            'comfort' => $this->hastext ? $this->export_comfort() : [],
            'focus' => reading_comfort::get(reading_comfort::FOCUS) === '1',
            'focusname' => reading_comfort::FOCUS,
            'notes' => $this->hasnotes ? $this->export_notes() : null,
        ];
    }

    /**
     * Returns the data for the end of a chapter.
     *
     * @param renderer_base $output The renderer.
     * @return array|null Null if this is not a book.
     */
    public function export_end(renderer_base $output): ?array {
        if (!$this->chapters) {
            return null;
        }
        return $this->chapters->export_for_template($output) + [
            'courseurl' => (new url('/course/view.php', ['id' => $this->page->course->id]))->out(false),
            'keys' => (new keys(keys::BOOK))->export_for_template($output),
        ];
    }

    /**
     * Returns the choices for the text.
     *
     * @return array[]
     */
    private function export_comfort(): array {
        $groups = [];
        foreach ([reading_comfort::FONT, reading_comfort::SIZE, reading_comfort::LINES] as $preference) {
            $current = reading_comfort::get($preference);
            $groups[] = [
                'name' => $preference,
                'short' => reading_comfort::NAMES[$preference],
                'title' => get_string('read' . reading_comfort::NAMES[$preference], 'theme_kenda'),
                'choices' => array_map(fn(string $value) => [
                    'value' => $value,
                    'label' => reading_comfort::get_label($preference, $value),
                    'checked' => $value === $current,
                ], reading_comfort::CHOICES[$preference]),
            ];
        }
        return $groups;
    }

    /**
     * Returns what is saved with every note.
     *
     * @return array Plain text.
     */
    private function export_notes(): array {
        global $CFG, $USER;

        $course = $this->page->course;
        $coursecontext = context_course::instance($course->id);
        return [
            'site' => $CFG->wwwroot,
            'userid' => (int) $USER->id,
            'courseid' => (int) $course->id,
            'cmid' => (int) $this->page->cm->id,
            'course' => format_string($course->fullname, true, ['context' => $coursecontext, 'escape' => false]),
            'activity' => format_string($this->page->cm->name, true, ['context' => $this->page->context, 'escape' => false]),
            'section' => $this->chapters?->get_current_title() ?? '',
        ];
    }
}
