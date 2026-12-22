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
use core\di;
use core\hook\manager;
use moodle_page;
use renderable;
use renderer_base;
use stdClass;
use templatable;
use theme_kenda\hook\build_exam;
use theme_kenda\local\exam_config;
use theme_kenda\local\text_size;

/**
 * The page around a quiz attempt in Safe Exam Browser or in a full-screen window.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class exam_page implements renderable, templatable {
    /**
     * Creates the page.
     *
     * @param moodle_page $page The current page.
     * @param stdClass $user The person taking the exam.
     */
    public function __construct(
        /** @var moodle_page The current page. */
        protected moodle_page $page,
        /** @var stdClass The person taking the exam. */
        protected stdClass $user,
    ) {
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The core renderer.
     * @return array
     */
    #[\Override]
    public function export_for_template(renderer_base $output): array {
        global $SITE;

        $blocks = $output->blocks('side-pre');
        $config = $this->get_config();
        $logo = $output->should_display_navbar_logo() ? $output->get_compact_logo_url() : null;

        $data = [
            'output' => $output,
            'bodyattributes' => $output->body_attributes(),
            'sitename' => format_string($SITE->shortname, true, [
                'context' => context_course::instance(SITEID),
                'escape' => false,
            ]),
            'logourl' => $logo ? $logo->out(false) : '',
            'sidepreblocks' => $blocks,
            'hasblocks' => str_contains($blocks, 'data-block='),
            'calmtimer' => $config->calmtimer,
            'expandcanvas' => $config->expandcanvas,
            'textsizes' => json_encode(text_size::SIZES),
            'languagemenu' => $output->secure_layout_language_menu(),
            'logininfo' => $output->secure_layout_login_info(),
        ];
        $data += $this->export_person();

        if (empty($this->page->layout_options['noactivityheader'])) {
            $data['headercontent'] = $this->page->activityheader->export_for_template($output);
        }

        return $data;
    }

    /**
     * Returns what the page offers. A plugin that fails here must not get in the way of an exam.
     *
     * @return exam_config
     */
    protected function get_config(): exam_config {
        $hook = new build_exam($this->page);
        try {
            di::get(manager::class)->dispatch($hook);
        } catch (\Throwable $e) {
            debugging("Kenda uses its own options for this exam: {$e->getMessage()}", DEBUG_DEVELOPER, $e->getTrace());
            return new exam_config();
        }
        return $hook->get_config();
    }

    /**
     * Returns who is taking the exam, so that an invigilator can compare it with an identity card.
     *
     * The username is never shown: it may be an email address or half of a login.
     *
     * @return array
     */
    protected function export_person(): array {
        if (empty($this->user->id) || isguestuser($this->user)) {
            return ['hasperson' => false, 'fullname' => '', 'idnumber' => ''];
        }

        return [
            'hasperson' => true,
            'fullname' => fullname($this->user),
            'idnumber' => trim((string) ($this->user->idnumber ?? '')),
        ];
    }
}
