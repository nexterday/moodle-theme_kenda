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

use core\activity_dates;
use core\output\renderer_base;
use theme_kenda\local\course_path;
use theme_kenda\local\path_step;
use theme_kenda\local\path_unit;

/**
 * Turns the way through a course into data for templates.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class path_view {
    /** @var int Largest number of units next to each other. */
    public const MAX_UNITS = 6;

    /** @var int Largest number of marks in a unit. Longer ones have a single bar. */
    private const MAX_TICKS = 20;

    /** @var string[] Icons of the states. */
    private const ICONS = [
        path_step::DONE => 'i/checked',
        path_step::NOW => 'i/next',
        path_step::LATER => 'i/scheduled',
        path_step::LOCKED => 'i/lock',
    ];

    /**
     * Creates the view.
     *
     * @param course_path $path The way through the course.
     * @param int $cmid The activity that is open, 0 for none.
     */
    public function __construct(
        /** @var course_path The way through the course. */
        private readonly course_path $path,
        /** @var int The activity that is open. */
        private readonly int $cmid = 0,
    ) {
    }

    /**
     * Returns the activity that the view is about: the open one, or else the next step.
     *
     * @return int 0 if there is none.
     */
    public function get_focus(): int {
        if ($this->cmid && $this->path->get_step($this->cmid)) {
            return $this->cmid;
        }
        return (int) ($this->path->get_next()?->cm->id ?? 0);
    }

    /**
     * Returns the text that says where the person is.
     *
     * @return string Empty if that is not known.
     */
    public function get_place(): string {
        $position = $this->path->get_position($this->get_focus());
        if (!$position) {
            return '';
        }
        [$unit, $step] = $position;
        $steps = count($this->path->units[$unit - 1]->steps);
        if (count($this->path->units) === 1) {
            return get_string('pathstep', 'theme_kenda', ['step' => $step, 'steps' => $steps]);
        }
        return get_string('pathplace', 'theme_kenda', [
            'unit' => $unit,
            'units' => count($this->path->units),
            'step' => $step,
            'steps' => $steps,
        ]);
    }

    /**
     * Returns the text that says how much is done.
     *
     * @return string Empty if nobody keeps track of it.
     */
    public function get_done(): string {
        return $this->path->tracked ? get_string('pathdone', 'theme_kenda', [
            'done' => $this->path->count_done(),
            'total' => $this->path->count_tracked(),
        ]) : '';
    }

    /**
     * Returns the units, at most MAX_UNITS around the one that the person is in.
     *
     * @return array[]
     */
    public function export_units(): array {
        $current = ($this->path->get_position($this->get_focus())[0] ?? 1) - 1;
        $start = max(0, min($current - intdiv(self::MAX_UNITS, 2), count($this->path->units) - self::MAX_UNITS));
        $units = array_slice($this->path->units, $start, self::MAX_UNITS, true);
        return array_values(array_map(
            fn(int $index, path_unit $unit) => $this->export_unit($unit, $index === $current),
            array_keys($units),
            $units,
        ));
    }

    /**
     * Returns the steps of the unit that the person is in.
     *
     * @param renderer_base $output The renderer.
     * @return array[]
     */
    public function export_steps(renderer_base $output): array {
        $unit = $this->path->units[($this->path->get_position($this->get_focus())[0] ?? 1) - 1] ?? null;
        return array_values(array_map(fn(path_step $step) => $this->export_step($step, $output), $unit->steps ?? []));
    }

    /**
     * Returns a step.
     *
     * @param path_step $step The step.
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_step(path_step $step, renderer_base $output): array {
        $isopen = $step->state === path_step::OPEN;
        return [
            'name' => $step->cm->get_formatted_name(),
            'type' => $step->cm->get_module_type_name(),
            'date' => $this->get_date($step),
            'url' => $step->state === path_step::LOCKED ? '' : $step->cm->url->out(false),
            'state' => $step->state,
            'label' => $isopen ? '' : get_string("step{$step->state}", 'theme_kenda'),
            'icon' => $isopen ? '' : $output->pix_icon(self::ICONS[$step->state], ''),
            'reason' => $this->path->get_reason($step),
            'now' => $step->state === path_step::NOW,
        ];
    }

    /**
     * Returns the next date of a step, such as when it is due.
     *
     * @param path_step $step The step.
     * @return string Empty if there is none, if it is done or locked, or if the course does not show dates.
     */
    public function get_date(path_step $step): string {
        global $USER;

        $isclosed = in_array($step->state, [path_step::DONE, path_step::LOCKED], true);
        if ($isclosed || empty($this->path->course->showactivitydates)) {
            return '';
        }
        foreach (activity_dates::get_dates_for_module($step->cm, (int) $USER->id) as $date) {
            if ($date['timestamp'] > time()) {
                return $date['label'] . ' ' . userdate($date['timestamp'], get_string('strftimedayshort', 'langconfig'));
            }
        }
        return '';
    }

    /**
     * Returns the marks of a unit: one for each step, or a single bar if there are too many.
     *
     * @param path_unit $unit The unit.
     * @return array
     */
    public function export_marks(path_unit $unit): array {
        $tracked = $unit->count_tracked();
        $toolong = count($unit->steps) > self::MAX_TICKS;
        return [
            'ticks' => $toolong ? [] : array_values(array_map(fn(path_step $step) => [
                'state' => $step->state,
                'here' => (int) $step->cm->id === $this->get_focus(),
            ], $unit->steps)),
            'bar' => $toolong,
            'percent' => $tracked ? (int) floor($unit->count_done() / $tracked * 100) : 0,
        ];
    }

    /**
     * Returns what the script needs to notice progress.
     *
     * @return array
     */
    public function export_progress(): array {
        global $USER;

        return [
            'key' => "{$USER->id}-{$this->path->course->id}",
            'done' => $this->path->count_done(),
            'units' => count(array_filter($this->path->units, fn(path_unit $unit) => $unit->is_done())),
        ];
    }

    /**
     * Returns a unit.
     *
     * @param path_unit $unit The unit.
     * @param bool $current Whether the person is in it.
     * @return array
     */
    private function export_unit(path_unit $unit, bool $current): array {
        $tracked = $unit->count_tracked();
        return [
            'name' => $this->path->get_unit_name($unit),
            'url' => $this->path->get_unit_url($unit)->out(false),
            'current' => $current,
            'done' => $tracked ? get_string('pathunitdone', 'theme_kenda', [
                'done' => $unit->count_done(),
                'total' => $tracked,
            ]) : '',
        ] + $this->export_marks($unit);
    }
}
