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

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use moodle_page;
use moodle_url;
use theme_kenda\local\celebration;
use theme_kenda\local\course_path;
use theme_kenda\local\path_step;

/**
 * One line with all steps of a course and the place of the person.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_line implements renderable, templatable {
    /** @var string[] Pages where the numbers of the questions take the place of the line. */
    private const ATTEMPT_PAGES = ['mod-quiz-attempt', 'mod-quiz-summary', 'mod-quiz-startattempt'];

    /**
     * Creates the line.
     *
     * @param course_path $path The way through the course.
     * @param int $cmid The activity that is open, 0 for none.
     * @param bool $hasnext Whether to offer the next step.
     */
    private function __construct(
        /** @var course_path The way through the course. */
        private readonly course_path $path,
        /** @var int The activity that is open. */
        private readonly int $cmid,
        /** @var bool Whether to offer the next step. */
        private readonly bool $hasnext = true,
    ) {
    }

    /**
     * Creates the line of a page.
     *
     * @param moodle_page $page The page.
     * @param bool $hasnext Whether to offer the next step.
     * @return self|null Null if the page is not about a step, or if there is nothing to show.
     */
    public static function create(moodle_page $page, bool $hasnext = true): ?self {
        if (!self::has_place($page)) {
            return null;
        }
        $path = new course_path($page->course);
        $cmid = (int) ($page->cm->id ?? 0);
        // Without progress, the place is all there is to tell.
        if (count($path->get_all_steps()) < 2 || (!$path->tracked && !$path->get_step($cmid))) {
            return null;
        }
        return new self($path, $cmid, $hasnext);
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $view = new path_view($this->path, $this->cmid);
        $next = $this->hasnext ? $this->get_next() : null;
        return [
            'place' => $view->get_place() ?: get_string('pathall', 'theme_kenda'),
            'done' => $view->get_done(),
            'units' => $view->export_units(),
            'more' => count($this->path->units) > path_view::MAX_UNITS,
            'courseurl' => (new moodle_url('/course/view.php', ['id' => $this->path->course->id]))->out(false),
            'next' => $next ? ['name' => $next->cm->get_formatted_name(), 'url' => $next->cm->url->out(false)] : null,
            'progress' => $this->path->tracked && celebration::is_enabled() ? $view->export_progress() : null,
        ];
    }

    /**
     * Returns the step to go on with.
     *
     * @return path_step|null Null as long as the open activity is not done.
     */
    private function get_next(): ?path_step {
        $next = $this->path->get_next();
        $here = $this->path->get_step($this->cmid);
        $isfree = !$here || in_array($here->state, [path_step::DONE, path_step::OPEN], true);
        return $next && $isfree ? $next : null;
    }

    /**
     * Tells whether a page belongs to a course, one of its activities or the results in it.
     *
     * @param moodle_page $page The page.
     * @return bool
     */
    private static function has_place(moodle_page $page): bool {
        if ((int) $page->course->id === (int) SITEID || $page->user_is_editing()) {
            return false;
        }
        if ($page->cm) {
            return in_array($page->pagelayout, ['incourse', 'report', 'standard'], true)
                && !in_array($page->pagetype, self::ATTEMPT_PAGES, true);
        }
        return str_starts_with($page->pagetype, 'course-view') || str_starts_with($page->pagetype, 'grade-report-user');
    }
}
