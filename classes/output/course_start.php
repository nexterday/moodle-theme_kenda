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
use theme_kenda\local\course_layout;
use theme_kenda\local\course_path;
use theme_kenda\local\path_step;
use theme_kenda\local\path_unit;

/**
 * The start of a course page in one of the layouts: what comes next, and all steps in order.
 *
 * It comes before the page of the course format, which stays complete.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_start implements renderable, templatable {
    /** @var int Largest number of steps that are listed. Units after that only have a link. */
    public const MAX_STEPS = 150;

    /** @var string[] The columns of the board and the steps in them. */
    private const COLUMNS = [
        'stepnow' => [path_step::NOW],
        'steplater' => [path_step::LATER, path_step::LOCKED],
        'stepdone' => [path_step::DONE],
        'stepopen' => [path_step::OPEN],
    ];

    /** @var path_view The steps as data. */
    private readonly path_view $view;

    /** @var int Steps that can still be listed. */
    private int $left = self::MAX_STEPS;

    /**
     * Prepares the start of the page.
     *
     * @param course_path $path The way through the course.
     * @param string $layout One of the constants of course_layout.
     * @param bool $hasplace Whether to say how far the person is. Usually the line above the page does.
     */
    public function __construct(
        /** @var course_path The way through the course. */
        private readonly course_path $path,
        /** @var string One of the constants of course_layout. */
        private readonly string $layout,
        /** @var bool Whether to say how far the person is. */
        private readonly bool $hasplace = false,
    ) {
        $this->view = new path_view($path);
    }

    /**
     * Creates the start of a page.
     *
     * @param moodle_page $page The page.
     * @param shell $shell The navigation around the page.
     * @return self|null Null if this is not the main page of a course, while it is edited, or without steps.
     */
    public static function create(moodle_page $page, shell $shell): ?self {
        if (!self::is_course_page($page) || $page->user_is_editing()) {
            return null;
        }
        $layout = course_layout::get((int) $page->course->id, $shell->config->courselayout);
        if ($layout === course_layout::PLAIN) {
            return null;
        }
        $path = new course_path($page->course);
        return $path->units ? new self($path, $layout, !$shell->config->features['courseline']) : null;
    }

    /**
     * Tells whether the start has the line with all steps, so that the page does not need another one.
     *
     * @return bool
     */
    public function has_line(): bool {
        return !$this->hasplace && $this->path->tracked && $this->layout !== course_layout::PLAYLIST
            && count($this->path->get_all_steps()) > 1;
    }

    /**
     * Tells whether a page is the main page of a course, with all of its sections.
     *
     * @param moodle_page $page The page.
     * @return bool
     */
    public static function is_course_page(moodle_page $page): bool {
        return (int) $page->course->id !== (int) SITEID
            && str_starts_with($page->pagetype, 'course-view-')
            && !str_starts_with($page->pagetype, 'course-view-section-')
            && (!$page->has_set_url() || $page->url->get_param('section') === null);
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $isboard = $this->layout === course_layout::BOARD;
        return [
            'hero' => $this->export_hero(),
            'warning' => $this->get_warning(),
            'syllabus' => $this->layout === course_layout::SYLLABUS,
            'playlist' => $this->layout === course_layout::PLAYLIST,
            'board' => $isboard,
            'units' => $isboard ? [] : $this->export_units($output),
            'columns' => $isboard ? $this->export_columns($output) : [],
        ];
    }

    /**
     * Says to people who can change it that the course does not keep track of the progress.
     *
     * @return string HTML, empty if there is nothing to say.
     */
    private function get_warning(): string {
        $context = \context_course::instance($this->path->course->id);
        if ($this->path->tracked || !has_capability('moodle/course:update', $context)) {
            return '';
        }
        $link = \html_writer::link(
            new moodle_url('/course/edit.php', ['id' => $this->path->course->id]),
            get_string('actionsettings', 'theme_kenda'),
        );
        return warning::render(warning::WARNING, get_string('completionmissing', 'theme_kenda') . " {$link}", 'completion');
    }

    /**
     * Returns the step to go on with.
     *
     * @return array|null Null if nobody keeps track of the progress.
     */
    private function export_hero(): ?array {
        if (!$this->path->tracked) {
            return null;
        }
        $next = $this->path->get_next();
        $locked = $this->path->get_first_locked();
        $hasplace = $this->hasplace || $this->has_line();
        return [
            'title' => match (true) {
                (bool) $next => $next->cm->get_formatted_name(),
                (bool) $locked => get_string('homewaiting', 'theme_kenda'),
                default => get_string('homealldone', 'theme_kenda'),
            },
            'text' => match (true) {
                (bool) $next => $next->cm->get_module_type_name(),
                (bool) $locked => get_string('homewaiting_desc', 'theme_kenda', $locked->cm->get_formatted_name()),
                default => '',
            },
            'reason' => !$next && $locked ? $this->path->get_reason($locked) : '',
            'place' => $next && $hasplace ? $this->view->get_place() : '',
            'done' => $hasplace ? $this->view->get_done() : '',
            'date' => $next ? $this->view->get_date($next) : '',
            'line' => $this->has_line(),
            'units' => $this->has_line() ? $this->view->export_units() : [],
            'progress' => $this->has_line() && celebration::is_enabled() ? $this->view->export_progress() : null,
            'url' => $next ? $next->cm->url->out(false) : '',
            'button' => $this->path->count_done() ? get_string('continue') : get_string('coursestart', 'theme_kenda'),
        ];
    }

    /**
     * Returns the units with their steps. The one that the person is in is open.
     *
     * @param renderer_base $output The renderer.
     * @return array[]
     */
    private function export_units(renderer_base $output): array {
        $current = ($this->path->get_position($this->view->get_focus())[0] ?? 1) - 1;
        $units = [];
        foreach ($this->path->units as $index => $unit) {
            $units[] = $this->export_unit($unit, $output) + ['open' => $index === $current];
        }
        return $units;
    }

    /**
     * Returns the columns of the board: by progress, or by unit if nobody keeps track of it.
     *
     * @param renderer_base $output The renderer.
     * @return array[]
     */
    private function export_columns(renderer_base $output): array {
        if (!$this->path->tracked) {
            return array_map(fn(path_unit $unit) => $this->export_unit($unit, $output), $this->path->units);
        }
        $columns = [];
        foreach (self::COLUMNS as $string => $states) {
            $steps = array_filter(
                $this->path->get_all_steps(),
                fn(path_step $step) => in_array($step->state, $states, true),
            );
            // The last column is only for steps without progress, which many courses do not have.
            if ($steps || $string !== 'stepopen') {
                $columns[] = ['name' => get_string($string, 'theme_kenda')] + $this->export_steps($steps, $output);
            }
        }
        return $columns;
    }

    /**
     * Returns a unit.
     *
     * @param path_unit $unit The unit.
     * @param renderer_base $output The renderer.
     * @return array
     */
    private function export_unit(path_unit $unit, renderer_base $output): array {
        $tracked = $unit->count_tracked();
        return [
            'name' => $this->path->get_unit_name($unit),
            'url' => $this->path->get_unit_url($unit)->out(false),
            'done' => $tracked ? get_string('pathunitdone', 'theme_kenda', [
                'done' => $unit->count_done(),
                'total' => $tracked,
            ]) : '',
            'marks' => $tracked ? [$this->view->export_marks($unit)] : [],
        ] + $this->export_steps($unit->steps, $output);
    }

    /**
     * Returns steps, as long as there is room for them.
     *
     * @param path_step[] $steps The steps.
     * @param renderer_base $output The renderer.
     * @return array
     */
    private function export_steps(array $steps, renderer_base $output): array {
        $listed = array_slice($steps, 0, $this->left);
        $this->left -= count($listed);
        return [
            'steps' => array_values(array_map(fn(path_step $step) => $this->view->export_step($step, $output), $listed)),
            'count' => count($steps),
            'more' => count($listed) < count($steps),
            'hassteps' => (bool) $listed,
        ];
    }
}
