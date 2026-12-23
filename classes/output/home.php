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
use core_courseformat\base as course_format;
use moodle_page;
use moodle_url;
use stdClass;
use theme_kenda\local\celebration;
use theme_kenda\local\course_list;
use theme_kenda\local\course_path;
use theme_kenda\local\features;

/**
 * The top of the dashboard for people who learn: the next step, and one button to go on.
 *
 * Dates, courses and feedback are loaded later, into places that already have their size.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class home implements renderable, templatable {
    /** @var int Number of courses in which to look for a next step. */
    private const MAX_TRIES = 3;

    /** @var int Largest number of other courses in Simple view. */
    private const MAX_COURSES = 12;

    /**
     * Creates the page.
     *
     * @param stdClass[] $courses The courses, the last one that was visited first.
     * @param course_path|null $path The way through the course to go on with, null if there is no course.
     * @param bool $simple Whether this is for Simple view.
     * @param string[] $cards What comes below the next step.
     */
    private function __construct(
        /** @var stdClass[] The courses. */
        private readonly array $courses,
        /** @var course_path|null The way through the course to go on with. */
        private readonly ?course_path $path,
        /** @var bool Whether this is for Simple view. */
        private readonly bool $simple,
        /** @var string[] What comes below the next step. */
        private readonly array $cards,
    ) {
    }

    /**
     * Creates the top of a dashboard.
     *
     * @param moodle_page $page The page.
     * @param shell $shell The navigation around the page.
     * @return self|null Null if this is another page, or if the person has nothing to learn.
     */
    public static function create(moodle_page $page, shell $shell): ?self {
        global $CFG;

        // Sites without a dashboard start with the courses.
        $layout = empty($CFG->enabledashboard) ? 'mycourses' : 'mydashboard';
        if ($page->pagelayout !== $layout || $page->user_is_editing() || !self::is_wanted($page, $shell)) {
            return null;
        }
        // In a preview, people see their own courses, whatever they do there.
        $courses = (new course_list())->get_studied($shell->preview);
        // People who only teach or manage have no use for this.
        if (!$courses && count($shell->get_spaces()) > 1) {
            return null;
        }
        return new self($courses, self::find_path($courses), $shell->simple, $shell->config->cards);
    }

    /**
     * Tells whether the start of the space for learning gets this. In Simple view it always does.
     *
     * Some plugins have a dashboard of their own, which already tells people what to do.
     *
     * @param moodle_page $page The page.
     * @param shell $shell The navigation of the page.
     * @return bool
     */
    private static function is_wanted(moodle_page $page, shell $shell): bool {
        if ($shell->get_space() !== 'learning') {
            return false;
        }
        return $shell->simple || ($page->pagetype === 'my-index' && features::is_enabled('home'));
    }

    /**
     * Finds the course to go on with: the last one that was visited and has something to do.
     *
     * @param stdClass[] $courses The courses, the last one that was visited first.
     * @return course_path|null Null if there is no course.
     */
    public static function find_path(array $courses): ?course_path {
        $first = null;
        foreach (array_slice($courses, 0, self::MAX_TRIES) as $course) {
            // The format reads the whole record anyway, to tell which sections exist. Asking it saves reading that twice.
            $path = new course_path(course_format::instance($course)->get_course());
            if ($path->get_next()) {
                return $path;
            }
            $first ??= $path;
        }
        return $first;
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $courses = $this->simple ? $this->export_courses() : [];
        return $this->export_step() + $this->export_path($output) + [
            'picture' => features::is_enabled('pictures')
                ? $output->image_url('pictures/' . $this->get_picture(), 'theme_kenda')->out(false) : '',
            'simple' => $this->simple,
            'courses' => $courses,
            'hascourses' => (bool) $courses,
            'lists' => !$this->simple && $this->courses && $this->cards,
            'args' => json_encode(['cards' => implode(',', $this->cards)]),
            'contextid' => \context_system::instance()->id,
            'calendarurl' => (new moodle_url('/calendar/view.php', ['view' => 'upcoming']))->out(false),
            'coursesurl' => course_list::get_url()->out(false),
        ];
    }

    /**
     * Returns the picture that goes with what there is to say.
     *
     * @return string Name of a file in pix/pictures.
     */
    private function get_picture(): string {
        return match (true) {
            !$this->path => 'start',
            (bool) $this->path->get_next(), !$this->path->tracked => 'next',
            (bool) $this->path->get_first_locked() => 'wait',
            default => 'done',
        };
    }

    /**
     * Returns the way through the course.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    private function export_path(renderer_base $output): array {
        if (!$this->path) {
            return ['units' => [], 'hasunits' => false, 'done' => '', 'progress' => null, 'steps' => [], 'hassteps' => false];
        }
        $view = new path_view($this->path);
        $steps = $this->simple ? $view->export_steps($output) : [];
        return [
            'units' => $this->path->tracked ? $view->export_units() : [],
            'hasunits' => $this->path->tracked,
            'done' => $view->get_done(),
            'progress' => $this->path->tracked && celebration::is_enabled() ? $view->export_progress() : null,
            'steps' => $steps,
            'hassteps' => (bool) $steps,
        ];
    }

    /**
     * Returns what the person can do next.
     *
     * @return array
     */
    private function export_step(): array {
        if (!$this->path) {
            return [
                'title' => get_string('homenocourse', 'theme_kenda'),
                'text' => get_string('homenocourse_desc', 'theme_kenda'),
                'button' => get_string('homefindcourse', 'theme_kenda'),
                'url' => (new moodle_url('/course/index.php'))->out(false),
            ];
        }

        $course = $this->path->course;
        $name = format_string($course->fullname, true, ['context' => context_course::instance($course->id)]);
        $url = (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
        $next = $this->path->get_next();
        if ($next) {
            return [
                'course' => $name,
                'place' => (new path_view($this->path))->get_place(),
                'title' => $next->cm->get_formatted_name(),
                'text' => $next->get_type(),
                'button' => get_string('continue'),
                'url' => $next->cm->url->out(false),
            ];
        }
        $button = ['button' => get_string('opencourse', 'theme_kenda'), 'url' => $url];
        if (!$this->path->tracked) {
            return ['title' => $name, 'text' => get_string('homelastcourse', 'theme_kenda')] + $button;
        }
        $locked = $this->path->get_first_locked();
        return $button + [
            'course' => $name,
            'title' => get_string($locked ? 'homewaiting' : 'homealldone', 'theme_kenda'),
            'text' => $locked ? get_string('homewaiting_desc', 'theme_kenda', $locked->cm->get_formatted_name()) : '',
            'reason' => $locked ? $this->path->get_reason($locked) : '',
        ];
    }

    /**
     * Returns the other courses.
     *
     * @return array[]
     */
    private function export_courses(): array {
        $others = array_filter($this->courses, fn(stdClass $course) => $course->id != $this->path?->course->id);
        return array_values(array_map(fn(stdClass $course) => [
            'name' => format_string($course->fullname, true, ['context' => context_course::instance($course->id)]),
            'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
        ], array_slice($others, 0, self::MAX_COURSES)));
    }
}
