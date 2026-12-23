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
use theme_kenda\local\features;

/**
 * The start of the home page of the site: its name, what it is about, and the way in.
 *
 * What comes below it is what the site has chosen in the settings of Moodle.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class front_page implements renderable, templatable {
    /** @var string[] Layouts of the pages with lists of courses. */
    private const CATALOGUE = ['frontpage', 'coursecategory'];

    /**
     * Tells whether a page is the home page of the site with this start.
     *
     * @param \moodle_page $page The page.
     * @return bool
     */
    public static function is_shown(\moodle_page $page): bool {
        global $CFG;

        // A site with a home page of its own making keeps it.
        return $page->pagelayout === 'frontpage' && $page->pagetype === 'site-index'
            && empty($CFG->customfrontpageinclude) && features::is_enabled('frontpage');
    }

    /**
     * Returns the classes for the body tag.
     *
     * @param \moodle_page $page The page.
     * @return string[]
     */
    public static function get_body_classes(\moodle_page $page): array {
        $classes = in_array($page->pagelayout, self::CATALOGUE, true) && features::is_enabled('frontpage')
            ? ['kenda-catalogue'] : [];
        return self::is_shown($page) ? [...$classes, 'kenda-front'] : $classes;
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $site = get_site();
        $context = \context_course::instance(SITEID);
        $summary = file_rewrite_pluginfile_urls((string) $site->summary, 'pluginfile.php', $context->id, 'course', 'summary', null);
        $summary = format_text($summary, $site->summaryformat, ['context' => $context]);
        return [
            'sitename' => format_string($site->fullname, true, ['context' => $context, 'escape' => false]),
            'summary' => html_is_blank($summary) ? '' : $summary,
            'way' => self::get_way(),
            'coursesurl' => (new url('/course/index.php'))->out(false),
        ];
    }

    /**
     * Returns the main button: the way in for visitors, and the way on for everybody else.
     *
     * @return array name and url
     */
    private static function get_way(): array {
        global $CFG;

        if (!isloggedin() || isguestuser()) {
            return ['name' => get_string('login'), 'url' => get_login_url()];
        }
        return !empty($CFG->enabledashboard)
            ? ['name' => get_string('myhome'), 'url' => (new url('/my/'))->out(false)]
            : ['name' => get_string('mycourses'), 'url' => (new url('/my/courses.php'))->out(false)];
    }
}
