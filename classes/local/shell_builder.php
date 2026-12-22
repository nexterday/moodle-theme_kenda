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

namespace theme_kenda\local;

use core\di;
use core\hook\manager;
use core_course_category;
use core_reportbuilder\permission;
use moodle_page;
use moodle_url;
use theme_kenda\hook\build_shell;

/**
 * Collects the navigation around a page.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shell_builder {
    /**
     * Returns the navigation: the one of the theme, changed by the plugins that answer the hook.
     *
     * @param moodle_page $page The page.
     * @return shell_config
     */
    public function build(moodle_page $page): shell_config {
        $hook = new build_shell($page, $this->get_default($page));
        di::get(manager::class)->dispatch($hook);
        return $hook->get_config();
    }

    /**
     * Returns the navigation of the theme.
     *
     * @param moodle_page $page The page.
     * @return shell_config
     */
    private function get_default(moodle_page $page): shell_config {
        if (!isloggedin() || isguestuser()) {
            return new shell_config(simple: simple_view::is_site_default());
        }

        $courses = new shell_item('courses', get_string('mycourses'), course_list::get_url(), 'i/course', true);
        $calendar = new shell_item(
            'deadlines',
            get_string('calendar', 'calendar'),
            new moodle_url('/calendar/view.php'),
            'i/calendar',
        );
        $grades = new shell_item(
            'grades',
            get_string('grades'),
            new moodle_url('/grade/report/overview/index.php'),
            'i/grades',
        );
        $dashboard = new shell_item('dashboard', get_string('myhome'), new moodle_url('/my/'), 'i/dashboard');

        return new shell_config(items: [
            'learning' => [$dashboard, $courses, $calendar, $grades],
            'teaching' => [$courses, $calendar, $grades],
            'admin' => $this->get_admin_items($page),
        ], simple: simple_view::is_site_default());
    }

    /**
     * Returns the entries for administration that the person may use.
     *
     * @param moodle_page $page The page.
     * @return shell_item[]
     */
    private function get_admin_items(moodle_page $page): array {
        $node = $page->primarynav->get('siteadminnode');
        if (!$node) {
            return [];
        }

        $context = \context_system::instance();
        $items = [new shell_item('siteadmin', $node->text, new moodle_url($node->action()), 'i/settings')];
        if (has_any_capability(['moodle/user:update', 'moodle/user:delete'], $context)) {
            $items[] = new shell_item('users', get_string('users'), new moodle_url('/admin/user.php'), 'i/users');
        }
        if (core_course_category::has_capability_on_any(['moodle/category:manage', 'moodle/course:create'])) {
            $url = new moodle_url('/course/management.php');
            $items[] = new shell_item('managecourses', get_string('courses'), $url, 'i/course');
        }
        if (has_capability('moodle/site:config', $context)) {
            $items[] = new shell_item('plugins', get_string('plugins', 'admin'), new moodle_url('/admin/plugins.php'), 'i/folder');
        }
        if (permission::can_view_reports_list()) {
            $url = new moodle_url('/reportbuilder/index.php');
            $items[] = new shell_item('reports', get_string('reports'), $url, 'i/report');
        }
        return $items;
    }
}
