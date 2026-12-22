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
use completion_info;
use core_availability\info;
use course_modinfo;
use moodle_url;
use section_info;
use stdClass;

/**
 * The way of the current person through a course, step by step.
 *
 * Which steps there are, their order and their locks come from the course. How far the person is comes from the completion of
 * activities. If nobody keeps track of it, there are steps, but no progress.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_path {
    /** @var path_unit[] The sections with steps, in the order of the course. */
    public readonly array $units;

    /** @var bool Whether there is any progress to show. */
    public readonly bool $tracked;

    /** @var completion_info Completion in the course. */
    private readonly completion_info $completion;

    /** @var course_modinfo The activities of the course. */
    private readonly course_modinfo $modinfo;

    /**
     * Reads the way through a course. The caller checks that the current person may enter it.
     *
     * @param stdClass $course The course.
     */
    public function __construct(
        /** @var stdClass The course. */
        public readonly stdClass $course,
    ) {
        global $CFG, $USER;

        require_once($CFG->libdir . '/completionlib.php');
        $this->completion = new completion_info($course);
        $this->modinfo = get_fast_modinfo($course);

        $istracked = $this->completion->is_enabled() && $this->completion->is_tracked_user($USER->id);
        $units = [];
        foreach ($this->modinfo->get_section_info_all() as $section) {
            // Sections in sections are part of the one around them.
            if ($section->is_delegated() || !$section->uservisible) {
                continue;
            }
            $steps = $this->get_steps($section, $istracked);
            if ($steps) {
                $units[] = new path_unit($section, $steps);
            }
        }

        $next = $this->find_next($units);
        $this->units = $next ? $this->mark_next($units, $next) : $units;
        $this->tracked = (bool) array_filter($units, fn(path_unit $unit) => $unit->count_tracked() > 0);
    }

    /**
     * Returns the next step.
     *
     * @return path_step|null Null if everything that is open is done, or if there is no progress.
     */
    public function get_next(): ?path_step {
        foreach ($this->get_all_steps() as $step) {
            if ($step->state === path_step::NOW) {
                return $step;
            }
        }
        return null;
    }

    /**
     * Returns the first step that is not open yet.
     *
     * @return path_step|null
     */
    public function get_first_locked(): ?path_step {
        foreach ($this->get_all_steps() as $step) {
            if ($step->state === path_step::LOCKED) {
                return $step;
            }
        }
        return null;
    }

    /**
     * Returns a step.
     *
     * @param int $cmid The activity.
     * @return path_step|null
     */
    public function get_step(int $cmid): ?path_step {
        return $this->get_all_steps()[$cmid] ?? null;
    }

    /**
     * Returns all steps.
     *
     * @return path_step[] By the id of the activity.
     */
    public function get_all_steps(): array {
        return array_reduce($this->units, fn(array $all, path_unit $unit) => $all + $unit->steps, []);
    }

    /**
     * Returns how many steps are done.
     *
     * @return int
     */
    public function count_done(): int {
        return array_sum(array_map(fn(path_unit $unit) => $unit->count_done(), $this->units));
    }

    /**
     * Returns how many steps can be done.
     *
     * @return int
     */
    public function count_tracked(): int {
        return array_sum(array_map(fn(path_unit $unit) => $unit->count_tracked(), $this->units));
    }

    /**
     * Returns where a step is.
     *
     * @param int $cmid The activity.
     * @return int[]|null Number of the unit and of the step in it, both from 1. Null if it is not on the way.
     */
    public function get_position(int $cmid): ?array {
        foreach ($this->units as $index => $unit) {
            $place = array_search($cmid, array_keys($unit->steps), true);
            if ($place !== false) {
                return [$index + 1, $place + 1];
            }
        }
        return null;
    }

    /**
     * Returns the name of a unit.
     *
     * @param path_unit $unit The unit.
     * @return string HTML.
     */
    public function get_unit_name(path_unit $unit): string {
        return get_section_name($this->course, $unit->section);
    }

    /**
     * Returns the address of a unit.
     *
     * @param path_unit $unit The unit.
     * @return moodle_url
     */
    public function get_unit_url(path_unit $unit): moodle_url {
        return course_get_format($this->course)->get_view_url($unit->section)
            ?? new moodle_url('/course/view.php', ['id' => $this->course->id]);
    }

    /**
     * Returns what has to happen before a step opens.
     *
     * @param path_step $step The step.
     * @return string HTML, empty if it is open.
     */
    public function get_reason(path_step $step): string {
        return $step->state === path_step::LOCKED ? info::format_info($step->cm->availableinfo, $this->course) : '';
    }

    /**
     * Returns the steps of a section, with those of the sections in it.
     *
     * @param section_info $section The section.
     * @param bool $istracked Whether the completion of the person is tracked.
     * @return path_step[] By the id of the activity.
     */
    private function get_steps(section_info $section, bool $istracked): array {
        $steps = [];
        foreach ($this->modinfo->sections[$section->section] ?? [] as $cmid) {
            $cm = $this->modinfo->get_cm($cmid);
            $inner = $cm->get_delegated_section_info();
            if ($inner) {
                $steps += $cm->uservisible && $inner->uservisible ? $this->get_steps($inner, $istracked) : [];
                continue;
            }
            $step = $this->create_step($cm, $istracked);
            if ($step) {
                $steps[(int) $cm->id] = $step;
            }
        }
        return $steps;
    }

    /**
     * Creates the step of an activity.
     *
     * @param cm_info $cm The activity.
     * @param bool $istracked Whether the completion of the person is tracked.
     * @return path_step|null Null if it is not on the way, such as text on the course page.
     */
    private function create_step(cm_info $cm, bool $istracked): ?path_step {
        if (!$cm->url || !$cm->is_visible_on_course_page()) {
            return null;
        }
        $counts = $istracked && $this->completion->is_enabled($cm) != COMPLETION_TRACKING_NONE;
        if (!$cm->uservisible) {
            return $cm->availableinfo ? new path_step($cm, path_step::LOCKED, $counts) : null;
        }
        if (!$counts) {
            return new path_step($cm, path_step::OPEN, false);
        }
        $state = (int) $this->completion->get_data($cm, true)->completionstate;
        return match ($state) {
            COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS => new path_step($cm, path_step::DONE, true),
            COMPLETION_INCOMPLETE => new path_step($cm, path_step::LATER, true),
            default => new path_step($cm, path_step::LATER, true, true),
        };
    }

    /**
     * Finds the next step. What the person tried without passing comes after everything that is new.
     *
     * @param path_unit[] $units The units.
     * @return path_step|null
     */
    private function find_next(array $units): ?path_step {
        $tried = null;
        foreach ($units as $unit) {
            foreach ($unit->steps as $step) {
                if ($step->is_waiting() && !$step->tried) {
                    return $step;
                }
                $tried ??= $step->is_waiting() ? $step : null;
            }
        }
        return $tried;
    }

    /**
     * Marks the next step.
     *
     * @param path_unit[] $units The units.
     * @param path_step $next The step.
     * @return path_unit[]
     */
    private function mark_next(array $units, path_step $next): array {
        return array_map(fn(path_unit $unit) => new path_unit($unit->section, array_map(
            fn(path_step $step) => $step === $next ? $step->with_state(path_step::NOW) : $step,
            $unit->steps,
        )), $units);
    }
}
