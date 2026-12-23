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
use theme_kenda\local\features;

/**
 * The page around the form for signing in: the name of the site on a dark panel, and the form beside it.
 *
 * The form itself is the one of Moodle, so that everything that plugins add to it stays.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class door implements renderable, templatable {
    /**
     * Creates the page.
     *
     * @param \moodle_page $page The page.
     */
    public function __construct(
        /** @var \moodle_page The page. */
        private readonly \moodle_page $page,
    ) {
    }

    /**
     * Tells whether the site uses this page, and not the one of Boost.
     *
     * @return bool
     */
    public static function is_shown(): bool {
        return !during_initial_install() && features::is_enabled('signinpage');
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $CFG;

        $instructions = '';
        // Since it has a panel of its own, Moodle leaves the instructions out of the form on a wide screen.
        if (!empty($CFG->auth_instructions) && file_exists("{$CFG->dirroot}/theme/boost/templates/core/login_layout.mustache")) {
            $instructions = format_text($CFG->auth_instructions, FORMAT_MOODLE, ['context' => \context_system::instance()]);
        }
        return [
            'output' => $output,
            'bodyattributes' => $output->body_attributes(),
            'sitename' => format_string(get_site()->fullname, true, [
                'context' => \context_course::instance(SITEID),
                'escape' => false,
            ]),
            'instructions' => $instructions,
            'imageurl' => (string) $this->page->theme->setting_file_url('loginbackgroundimage', 'loginbackgroundimage'),
        ];
    }
}
