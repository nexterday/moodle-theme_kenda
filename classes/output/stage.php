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
use theme_kenda\local\stage_modes;

/**
 * The focus view of an activity: everything around the content makes room, and a slim bar leads back.
 *
 * The content stays where it is in the page, so tools in frames are not loaded again.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class stage implements renderable, templatable {
    /**
     * Creates the view.
     *
     * @param moodle_page $page The page of an activity.
     * @param string $mode One of the modes that offer the view.
     * @param bool $peek Whether the bar offers a look at the course.
     * @param bool $palette Whether the bar offers the search.
     */
    private function __construct(
        /** @var moodle_page The page of an activity. */
        private readonly moodle_page $page,
        /** @var string One of the modes that offer the view. */
        public readonly string $mode,
        /** @var bool Whether the bar offers a look at the course. */
        private readonly bool $peek,
        /** @var bool Whether the bar offers the search. */
        private readonly bool $palette,
    ) {
    }

    /**
     * Creates the view for a page.
     *
     * Exams have a layout of their own without the navigation of Kenda, so they never get here.
     *
     * @param moodle_page $page The page.
     * @param shell $shell The navigation around the page.
     * @return self|null Null if the page does not have such a view.
     */
    public static function create(moodle_page $page, shell $shell): ?self {
        if (!$page->cm || $page->pagelayout !== 'incourse' || $page->user_is_editing()) {
            return null;
        }
        $mode = stage_modes::get($page->cm->modname, $shell->config->stagemodes);
        if ($mode === stage_modes::OFF) {
            return null;
        }
        // Tabs such as the results or the questions of a quiz are not what the mode is about.
        $tab = $page->has_secondary_navigation() ? $page->secondarynav?->activenode : null;
        if ($tab && $tab->key !== 'modulepage') {
            $mode = stage_modes::BUTTON;
        }
        $features = $shell->config->features;
        return new self($page, $mode, $features['peek'], $features['commandpalette']);
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $course = $this->page->course;
        $context = context_course::instance($course->id);
        return [
            'name' => $this->page->cm->get_formatted_name(),
            'course' => format_string($course->shortname, true, ['context' => $context]),
            'courseurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'contextid' => $context->id,
            'cmid' => (int) $this->page->cm->id,
            'peek' => $this->peek,
            'palette' => $this->palette,
            'searchurl' => (new moodle_url('/course/search.php'))->out(false),
            'mode' => $this->mode,
        ];
    }
}
