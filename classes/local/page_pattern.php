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
 * What kind of page something is, so that pages of the same kind look alike.
 *
 * It only depends on the layout and the type that a page has in Moodle, never on a list of plugins. A page of a kind that is
 * not known is a tool, and tools are left alone.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page_pattern {
    /** @var string A page that nothing is known about. */
    public const TOOL = 'tool';

    /** @var string[] Patterns by the beginning of the page type. The first match counts. */
    private const TYPES = [
        'my-' => 'overview',
        'site-index' => 'overview',
        'course-view' => 'list',
        'course-index' => 'list',
        'mod-page-view' => 'reading',
        'mod-book-view' => 'reading',
        'mod-quiz-attempt' => 'answer',
        'mod-forum-discuss' => 'conversation',
        'message-' => 'conversation',
        'calendar-' => 'calendar',
        'grade-report-grader' => 'table',
        'user-index' => 'table',
        'grade-' => 'report',
        'report-' => 'report',
        'reportbuilder-' => 'report',
    ];

    /** @var string[] Patterns by layout, for pages whose type does not say it. */
    private const LAYOUTS = [
        'admin' => 'settings',
        'report' => 'report',
        'mypublic' => 'overview',
        'coursecategory' => 'list',
        'login' => 'signin',
        'redirect' => 'message',
    ];

    /**
     * Returns the kind of a page.
     *
     * @param moodle_page $page The page.
     * @return string
     */
    public static function get(moodle_page $page): string {
        if (preg_match('/^mod-[a-z0-9]+-(mod|edit)$/', $page->pagetype) || $page->pagetype === 'course-edit') {
            return 'form';
        }
        foreach (self::TYPES as $start => $pattern) {
            if (str_starts_with($page->pagetype, $start)) {
                return $pattern;
            }
        }
        return self::LAYOUTS[$page->pagelayout] ?? self::TOOL;
    }
}
