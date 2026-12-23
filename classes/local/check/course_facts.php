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

use cm_info;
use context_course;
use core\url;
use course_modinfo;
use section_info;
use stdClass;

/**
 * What the checks need to know about a course. It only has what the current person can see.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_facts {
    /** @var course_modinfo The activities and sections. */
    public readonly course_modinfo $modinfo;

    /** @var context_course The context of the course. */
    public readonly context_course $context;

    /**
     * Prepares the course.
     *
     * @param stdClass $course The course.
     */
    public function __construct(
        /** @var stdClass The course. */
        public readonly stdClass $course,
    ) {
        $this->modinfo = get_fast_modinfo($course);
        $this->context = context_course::instance($course->id);
    }

    /**
     * Returns the activities that can be on the page of the course.
     *
     * @return cm_info[] By id.
     */
    public function get_activities(): array {
        return array_filter(
            $this->modinfo->get_cms(),
            fn(cm_info $cm) => $cm->uservisible && !$cm->deletioninprogress
                && plugin_supports('mod', $cm->modname, FEATURE_CAN_DISPLAY, true),
        );
    }

    /**
     * Returns the sections.
     *
     * @return section_info[]
     */
    public function get_sections(): array {
        return array_filter($this->modinfo->get_section_info_all(), fn(section_info $section) => $section->uservisible);
    }

    /**
     * Creates a finding about an activity.
     *
     * @param cm_info $cm The activity.
     * @param string $detail What was found.
     * @param url|null $url Where to change it, null for the settings of the activity.
     * @return finding
     */
    public function create_for_activity(cm_info $cm, string $detail, ?url $url = null): finding {
        $canchange = has_capability('moodle/course:manageactivities', $cm->context);
        $url ??= new url('/course/modedit.php', ['update' => $cm->id]);
        return new finding($cm->get_formatted_name(), $detail, $canchange ? $url : null);
    }

    /**
     * Creates a finding about a section.
     *
     * @param section_info $section The section.
     * @param string $detail What was found.
     * @return finding
     */
    public function create_for_section(section_info $section, string $detail): finding {
        $url = $this->can_update() ? new url('/course/editsection.php', ['id' => $section->id]) : null;
        return new finding(get_section_name($this->course, $section), $detail, $url);
    }

    /**
     * Creates a finding about the course itself.
     *
     * @param string $detail What was found.
     * @return finding
     */
    public function create_for_course(string $detail): finding {
        return new finding(
            format_string($this->course->fullname, true, ['context' => $this->context]),
            $detail,
            $this->can_update() ? new url('/course/edit.php', ['id' => $this->course->id]) : null,
        );
    }

    /**
     * Tells whether the person may change the settings of the course and of its sections.
     *
     * @return bool
     */
    private function can_update(): bool {
        return has_capability('moodle/course:update', $this->context);
    }
}
