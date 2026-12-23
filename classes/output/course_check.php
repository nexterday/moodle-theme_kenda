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

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core\url;
use theme_kenda\local\check\check;
use theme_kenda\local\check\completion_check;
use theme_kenda\local\check\course_facts;
use theme_kenda\local\check\dates_check;
use theme_kenda\local\check\finding;
use theme_kenda\local\check\hidden_check;
use theme_kenda\local\check\images_check;
use theme_kenda\local\check\sections_check;

/**
 * The page with what may need another look in a course.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_check implements renderable, templatable {
    /** @var int Largest number of findings that a check lists. */
    public const LIMIT = 50;

    /**
     * Creates the page.
     *
     * @param course_facts $facts The course.
     */
    public function __construct(
        /** @var course_facts The course. */
        private readonly course_facts $facts,
    ) {
    }

    /**
     * Returns the checks in their order.
     *
     * @return check[]
     */
    public static function get_checks(): array {
        return [new dates_check(), new sections_check(), new hidden_check(), new completion_check(), new images_check()];
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $checks = array_map($this->export_check(...), self::get_checks());
        $total = array_sum(array_column($checks, 'count'));
        return [
            'result' => match (true) {
                $total === 0 => get_string('checknothing', 'theme_kenda'),
                $total === 1 => get_string('checkone', 'theme_kenda'),
                default => get_string('checkmany', 'theme_kenda', $total),
            },
            'checks' => $checks,
            'courseurl' => (new url('/course/view.php', ['id' => $this->facts->course->id]))->out(false),
        ];
    }

    /**
     * Returns what a check found.
     *
     * @param check $check The check.
     * @return array
     */
    private function export_check(check $check): array {
        $findings = $check->find($this->facts);
        return [
            'id' => $check->get_name(),
            'name' => get_string("check{$check->get_name()}", 'theme_kenda'),
            'description' => get_string("check{$check->get_name()}_desc", 'theme_kenda'),
            'count' => count($findings),
            'hasfindings' => (bool) $findings,
            'findings' => array_map(fn(finding $finding) => [
                'name' => $finding->name,
                'detail' => $finding->detail,
                'url' => $finding->url?->out(false) ?? '',
            ], array_slice($findings, 0, self::LIMIT)),
            'more' => max(0, count($findings) - self::LIMIT),
        ];
    }
}
