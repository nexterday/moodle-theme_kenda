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
use moodle_page;
use moodle_url;
use theme_kenda\local\studios;

/**
 * Help for people who build a course: adding something from the keyboard, undo, and a way to start with an empty course.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_tools implements renderable, templatable {
    /**
     * Creates the tools.
     *
     * @param moodle_page $page The page.
     * @param bool $quickadd Whether there is the window for adding something.
     * @param bool $empty Whether the course has no content yet.
     */
    private function __construct(
        /** @var moodle_page The page. */
        private readonly moodle_page $page,
        /** @var bool Whether there is the window for adding something. */
        private readonly bool $quickadd,
        /** @var bool Whether the course has no content yet. */
        private readonly bool $empty,
    ) {
    }

    /**
     * Creates the tools of a page.
     *
     * @param moodle_page $page The page.
     * @param shell $shell The navigation around the page.
     * @return self|null Null if there is nothing that the person can do here.
     */
    public static function create(moodle_page $page, shell $shell): ?self {
        $iscourse = (int) $page->course->id !== (int) SITEID && str_starts_with($page->pagetype, 'course-view-');
        if (
            !$iscourse || !studios::is_enabled(studios::COURSE)
            || !has_capability('moodle/course:manageactivities', context_course::instance($page->course->id))
        ) {
            return null;
        }
        $isempty = course_start::is_course_page($page) && self::is_empty($page->course);
        // The page of a format without components does not tell the script what is on it.
        $canchange = $page->user_is_editing() && course_get_format($page->course)->supports_components();
        return $isempty || $canchange
            ? new self($page, $canchange && $shell->config->features['quickadd'], $isempty)
            : null;
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $CFG;

        require_once($CFG->libdir . '/completionlib.php');
        $context = context_course::instance($this->page->course->id);
        $id = ['id' => $this->page->course->id];
        $editing = $this->page->user_is_editing() && course_get_format($this->page->course)->supports_components();
        $hascompletion = (new \completion_info($this->page->course))->is_enabled();
        return [
            'editing' => $editing,
            'quickadd' => $this->quickadd,
            'courseid' => (int) $this->page->course->id,
            'contextid' => $context->id,
            'completionurl' => $hascompletion ? (new moodle_url('/course/editbulkcompletion.php', $id))->out(false) : '',
            'keys' => $editing ? (new keys(keys::COURSE, $this->quickadd))->export_for_template($output) : null,
            'empty' => $this->empty,
            'addurl' => self::get_add_url((int) $this->page->course->id)->out(false),
            'importurl' => has_capability('moodle/restore:restoretargetimport', $context)
                ? (new moodle_url('/backup/import.php', $id))->out(false) : '',
            'settingsurl' => has_capability('moodle/course:update', $context)
                ? (new moodle_url('/course/edit.php', $id))->out(false) : '',
        ];
    }

    /**
     * Returns the address that turns editing on and opens the window for adding something.
     *
     * @param int $courseid The course.
     * @return moodle_url
     */
    public static function get_add_url(int $courseid): moodle_url {
        $params = ['id' => $courseid, 'edit' => 1, 'sesskey' => sesskey()];
        return new moodle_url('/course/view.php', $params, 'kenda-add');
    }

    /**
     * Tells whether nobody has added anything to a course. The forum for news is there from the start.
     *
     * @param \stdClass $course The course.
     * @return bool
     */
    private static function is_empty(\stdClass $course): bool {
        $modinfo = get_fast_modinfo($course);
        foreach ($modinfo->get_cms() as $cm) {
            if ($cm->modname !== 'forum' || $cm->sectionnum > 0) {
                return false;
            }
        }
        return count($modinfo->get_cms()) < 2;
    }
}
