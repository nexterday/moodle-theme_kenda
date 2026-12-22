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

use mod_assign\output\assign_submission_status;
use mod_assign\output\grading_app;
use theme_kenda\local\studios;

/**
 * Renderer of assignments. It adds to what the assignment shows.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_assign_renderer extends \mod_assign\output\renderer {
    use enhancement;

    #[\Override]
    public function render_assign_submission_status(assign_submission_status $status) {
        $html = parent::render_assign_submission_status($status);
        if ($status->view !== assign_submission_status::STUDENT_VIEW) {
            return $html;
        }
        return $this->enhance(studios::ASSIGN, function () use ($status, $html): string {
            $steps = new assign_steps($status, $this->has_grade($status));
            return $this->render_from_template('theme_kenda/assign_steps', $steps->export_for_template($this)) . $html;
        }, fn() => $html);
    }

    #[\Override]
    public function render_assign_form(\assign_form $form) {
        $html = parent::render_assign_form($form);
        if ($form->classname !== 'editsubmissionform') {
            return $html;
        }
        return $this->enhance(studios::ASSIGN, function () use ($html): string {
            $checklist = assign_checklist::create($this->page->context);
            return $checklist
                ? $this->render_from_template('theme_kenda/assign_checklist', $checklist->export_for_template($this)) . $html
                : $html;
        }, fn() => $html);
    }

    #[\Override]
    public function render_grading_app(grading_app $app) {
        $html = parent::render_grading_app($app);
        return $this->enhance(studios::ASSIGN, fn() => $html . $this->render_from_template(
            'theme_kenda/keys',
            (new keys(keys::GRADER))->export_for_template($this),
        ), fn() => $html);
    }

    /**
     * Tells whether an assignment is graded.
     *
     * @param assign_submission_status $status The status of a submission.
     * @return bool
     */
    private function has_grade(assign_submission_status $status): bool {
        global $DB;

        $cm = get_fast_modinfo($status->courseid)->get_cm($status->coursemoduleid);
        return (int) $DB->get_field('assign', 'grade', ['id' => $cm->instance], MUST_EXIST) !== GRADE_TYPE_NONE;
    }
}
