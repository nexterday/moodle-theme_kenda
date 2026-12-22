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
use theme_boost\boostnavbar;
use theme_kenda\local\course_list;

/**
 * Shows where a page is, with a way back and a look at the course.
 *
 * The path itself is the one of Boost, with everything that plugins add to it.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class breadcrumbs implements renderable, templatable {
    /**
     * Creates the breadcrumbs.
     *
     * @param moodle_page $page The page.
     * @param shell $shell The navigation around the page.
     */
    public function __construct(
        /** @var moodle_page The page. */
        private readonly moodle_page $page,
        /** @var shell The navigation around the page. */
        private readonly shell $shell,
    ) {
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $navbar = new boostnavbar($this->page);
        $haspath = (bool) $navbar->get_items();
        $course = $this->page->course;
        $incourse = (int) $course->id !== (int) SITEID;

        return [
            'homeurl' => $this->shell->get_start_url($this->shell->get_space())->out(false),
            'path' => $haspath ? $output->render_from_template('core/navbar', $navbar) : '',
            'haspath' => $haspath,
            'back' => $this->get_back($navbar, $incourse),
            'peek' => $incourse && $this->shell->config->features['peek'] ? [
                'contextid' => context_course::instance($course->id)->id,
                'cmid' => $this->page->cm->id ?? 0,
                'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            ] : null,
        ];
    }

    /**
     * Returns the step before this page.
     *
     * @param boostnavbar $navbar The path.
     * @param bool $incourse Whether the page belongs to a course.
     * @return array|null
     */
    private function get_back(boostnavbar $navbar, bool $incourse): ?array {
        $item = $navbar->get_penultimate_item();
        if ($item && $item->has_action()) {
            $url = $item->action instanceof moodle_url ? $item->action : $item->action->url;
            return ['label' => $item->get_content(), 'url' => $url->out(false)];
        }
        if ($incourse && isloggedin() && !isguestuser()) {
            $url = course_list::get_url();
            return ['label' => $this->shell->config->terms['courses'], 'url' => $url->out(false)];
        }
        return null;
    }
}
