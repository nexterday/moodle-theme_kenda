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

use cm_info;
use completion_info;
use context_course;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core_calendar\local\api;
use core_completion\progress;
use course_modinfo;
use moodle_url;
use stdClass;

/**
 * A look into a course: what it is about, what is due and what is in it.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class peek implements renderable, templatable {
    /** @var int Largest number of activities. */
    private const MAX_ACTIVITIES = 100;

    /** @var int Largest number of dates. */
    private const MAX_DATES = 5;

    /** @var completion_info Completion in the course. */
    private readonly completion_info $completion;

    /** @var bool Whether the completion of the current person is tracked. */
    private readonly bool $tracked;

    /**
     * Prepares the look into the course. The caller checks that the current person may enter it.
     *
     * @param stdClass $course The course.
     * @param int $cmid The activity that is open, 0 for none.
     */
    public function __construct(
        /** @var stdClass The course. */
        private readonly stdClass $course,
        /** @var int The activity that is open. */
        private readonly int $cmid = 0,
    ) {
        global $CFG, $USER;

        require_once($CFG->libdir . '/completionlib.php');
        $this->completion = new completion_info($course);
        $this->tracked = $this->completion->is_enabled() && $this->completion->is_tracked_user($USER->id);
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $context = context_course::instance($this->course->id);
        $progress = $this->tracked ? progress::get_course_progress_percentage($this->course) : null;
        $dates = $this->get_dates();
        [$sections, $hasmore] = $this->get_sections();

        return [
            'name' => format_string($this->course->fullname, true, ['context' => $context]),
            'url' => (new moodle_url('/course/view.php', ['id' => $this->course->id]))->out(false),
            'summary' => $this->get_summary($context),
            'hasprogress' => $progress !== null,
            'progress' => (int) floor($progress ?? 0),
            'dates' => $dates,
            'hasdates' => (bool) $dates,
            'sections' => $sections,
            'hasmore' => $hasmore,
        ];
    }

    /**
     * Returns the description of the course.
     *
     * @param context_course $context The context of the course.
     * @return string HTML.
     */
    private function get_summary(context_course $context): string {
        global $CFG;

        require_once($CFG->libdir . '/filelib.php');
        $text = file_rewrite_pluginfile_urls(
            (string) $this->course->summary,
            'pluginfile.php',
            $context->id,
            'course',
            'summary',
            null,
        );
        return trim(format_text($text, (int) $this->course->summaryformat, ['context' => $context]));
    }

    /**
     * Returns what is due next.
     *
     * @return array
     */
    private function get_dates(): array {
        if (!isloggedin() || isguestuser()) {
            return [];
        }

        $dates = [];
        foreach (api::get_action_events_by_course($this->course, time(), null, null, self::MAX_DATES) as $event) {
            $module = $event->get_course_module();
            $time = $event->get_times()->get_sort_time()->getTimestamp();
            $dates[] = [
                'name' => $module ? get_fast_modinfo($this->course)->get_cm($module->get('id'))->get_formatted_name()
                    : format_string($event->get_name()),
                'url' => $event->get_action()->get_url()->out(false),
                'time' => userdate($time, get_string('strftimedatetimeshort', 'langconfig')),
            ];
        }
        return $dates;
    }

    /**
     * Returns the sections with the activities that the person can see on the course page.
     *
     * @return array The sections, and whether some activities were left out.
     */
    private function get_sections(): array {
        $modinfo = get_fast_modinfo($this->course);
        $count = 0;
        $sections = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            if (!$section->uservisible) {
                continue;
            }
            $visible = $this->get_visible_modules($modinfo, $section->section);
            $activities = array_map($this->export_activity(...), array_slice($visible, 0, self::MAX_ACTIVITIES - $count));
            $count += count($visible);
            if ($activities) {
                $sections[] = [
                    'name' => get_section_name($this->course, $section),
                    'activities' => $activities,
                    'open' => (bool) array_filter(array_column($activities, 'current')),
                ];
            }
            if ($count > self::MAX_ACTIVITIES) {
                break;
            }
        }
        if ($sections && !array_filter(array_column($sections, 'open'))) {
            $sections[0]['open'] = true;
        }
        return [$sections, $count > self::MAX_ACTIVITIES];
    }

    /**
     * Returns the activities of a section that the person can see on the course page and open.
     *
     * @param course_modinfo $modinfo The course.
     * @param int $number Number of the section.
     * @return cm_info[]
     */
    private function get_visible_modules(course_modinfo $modinfo, int $number): array {
        $modules = array_map($modinfo->get_cm(...), $modinfo->sections[$number] ?? []);
        return array_values(array_filter(
            $modules,
            fn(cm_info $cm) => $cm->uservisible && $cm->url && $cm->is_visible_on_course_page(),
        ));
    }

    /**
     * Returns the data of an activity.
     *
     * @param cm_info $cm The activity.
     * @return array
     */
    private function export_activity(cm_info $cm): array {
        $done = false;
        if ($this->tracked && $this->completion->is_enabled($cm)) {
            $state = (int) $this->completion->get_data($cm, true)->completionstate;
            $done = in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS], true);
        }
        return [
            'name' => $cm->get_formatted_name(),
            'url' => $cm->url->out(false),
            'type' => $cm->get_module_type_name(),
            'current' => (int) $cm->id === $this->cmid,
            'done' => $done,
        ];
    }
}
