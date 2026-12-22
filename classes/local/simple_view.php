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

use moodle_page;

/**
 * Simple view: the next step, a few fixed places, and help.
 *
 * It is a view of the same pages and never changes what a person may do. People who teach or manage keep the full navigation,
 * and can look at Simple view in a preview.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class simple_view {
    /**
     * Tells whether the site has Simple view for everybody who learns.
     *
     * @return bool
     */
    public static function is_site_default(): bool {
        return (bool) get_config('theme_kenda', 'simpleview');
    }

    /**
     * Tells whether a page is shown in Simple view.
     *
     * @param moodle_page $page The page.
     * @param shell_config $config What the site and plugins want.
     * @param string[] $spaces The spaces that the person is offered.
     * @return bool
     */
    public static function is_active(moodle_page $page, shell_config $config, array $spaces): bool {
        if (!$spaces || $page->pagelayout === 'admin' || $page->user_is_editing()) {
            return false;
        }
        return self::is_preview($config, $spaces) || ($config->simple && self::is_learning($page, $spaces));
    }

    /**
     * Tells whether the person looks at a preview.
     *
     * @param shell_config $config What the site and plugins want.
     * @param string[] $spaces The spaces that the person is offered.
     * @return bool
     */
    public static function is_preview(shell_config $config, array $spaces): bool {
        global $SESSION;

        return !empty($SESSION->theme_kenda_simplepreview) && self::can_preview($config, $spaces);
    }

    /**
     * Tells whether the person can open a preview.
     *
     * @param shell_config $config What the site and plugins want.
     * @param string[] $spaces The spaces that the person is offered.
     * @return bool
     */
    public static function can_preview(shell_config $config, array $spaces): bool {
        return ($config->simple || $config->simplepreview) && count($spaces) > 1;
    }

    /**
     * Starts or ends the preview.
     *
     * @param bool $on Whether to start it.
     */
    public static function set_preview(bool $on): void {
        global $SESSION;

        if ($on) {
            $SESSION->theme_kenda_simplepreview = true;
        } else {
            unset($SESSION->theme_kenda_simplepreview);
        }
    }

    /**
     * Tells whether the person is here to learn: in a course, if they do not teach it, and elsewhere if they teach nothing.
     *
     * @param moodle_page $page The page.
     * @param string[] $spaces The spaces that the person is offered.
     * @return bool
     */
    private static function is_learning(moodle_page $page, array $spaces): bool {
        if ((int) $page->course->id === (int) SITEID) {
            return $spaces === ['learning'];
        }
        return !(new course_list())->teaches($page->course);
    }
}
