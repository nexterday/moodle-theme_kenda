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

use context;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use gradingform_controller;

/**
 * The criteria of a rubric or marking guide as a list to check before handing in.
 *
 * Only if the teacher shows the criteria before grading. Ticks stay in the page and are never sent.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_checklist implements renderable, templatable {
    /**
     * Creates the list.
     *
     * @param gradingform_controller $controller The rubric or marking guide.
     * @param string $method Name of the grading method, such as rubric.
     */
    public function __construct(
        /** @var gradingform_controller The rubric or marking guide. */
        private readonly gradingform_controller $controller,
        /** @var string Name of the grading method, such as rubric. */
        private readonly string $method,
    ) {
    }

    /**
     * Creates the list for an assignment.
     *
     * @param context $context The context of the assignment.
     * @return self|null Null if the assignment is graded without criteria.
     */
    public static function create(context $context): ?self {
        global $CFG;

        require_once($CFG->dirroot . '/grade/grading/lib.php');
        $manager = get_grading_manager($context, 'mod_assign', 'submissions');
        $controller = $manager->get_active_controller();
        return $controller?->is_form_available() ? new self($controller, $manager->get_active_method()) : null;
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $criteria = $this->is_visible() ? array_values(array_filter(array_map(
            $this->export_criterion(...),
            array_values($this->get_criteria()),
        ))) : [];
        return ['criteria' => $criteria, 'hascriteria' => (bool) $criteria];
    }

    /**
     * Tells whether the teacher shows the criteria before grading.
     *
     * @return bool
     */
    private function is_visible(): bool {
        return is_callable([$this->controller, 'get_options']) && !empty($this->controller->get_options()['alwaysshowdefinition']);
    }

    /**
     * Returns the criteria. Rubrics, marking guides and methods made after them keep them under the same kind of name.
     *
     * @return array[]
     */
    private function get_criteria(): array {
        $criteria = $this->controller->get_definition()->{"{$this->method}_criteria"} ?? [];
        return is_array($criteria) ? $criteria : [];
    }

    /**
     * Returns the data of a criterion. The notes of a marking guide for graders are left out.
     *
     * @param array $criterion The criterion.
     * @return array|null Null if it has no text.
     */
    private function export_criterion(array $criterion): ?array {
        $description = $this->to_text((string) ($criterion['description'] ?? ''));
        $name = trim((string) ($criterion['shortname'] ?? ''));
        if ($name === '') {
            return $description === '' ? null : ['name' => $description, 'hint' => $this->get_best_level($criterion)];
        }
        return ['name' => $name, 'hint' => $description];
    }

    /**
     * Returns the text of the level with the highest score.
     *
     * @param array $criterion The criterion.
     * @return string
     */
    private function get_best_level(array $criterion): string {
        $levels = $criterion['levels'] ?? [];
        usort($levels, fn(array $a, array $b) => $b['score'] <=> $a['score']);
        return $this->to_text((string) ($levels[0]['definition'] ?? ''));
    }

    /**
     * Returns text without markup. The template escapes it.
     *
     * @param string $text The text.
     * @return string
     */
    private function to_text(string $text): string {
        return trim(html_to_text($text, 0, false));
    }
}
