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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the kinds of pages and blocks.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(page_pattern::class)]
#[CoversClass(small_blocks::class)]
#[CoversClass(celebration::class)]
final class page_pattern_test extends \advanced_testcase {
    /**
     * Pages and their kinds.
     *
     * @return array
     */
    public static function pages_provider(): array {
        return [
            'dashboard' => ['my-index', 'mydashboard', 'overview'],
            'course' => ['course-view-topics', 'course', 'list'],
            'page to read' => ['mod-page-view', 'incourse', 'reading'],
            'discussion' => ['mod-forum-discuss', 'incourse', 'conversation'],
            'grader report' => ['grade-report-grader-index', 'report', 'table'],
            'report of a plugin' => ['report-unknown-index', 'report', 'report'],
            'settings of an activity' => ['mod-unknown-mod', 'admin', 'form'],
            'settings of the site' => ['admin-setting-unknown', 'admin', 'settings'],
            'activity of an unknown plugin' => ['mod-unknown-view', 'incourse', page_pattern::TOOL],
            'page of an unknown plugin' => ['local-unknown-index', 'standard', page_pattern::TOOL],
        ];
    }

    /**
     * The kind of a page comes from its type and its layout.
     *
     * @param string $type The page type.
     * @param string $layout The layout.
     * @param string $expected The kind.
     */
    #[DataProvider('pages_provider')]
    public function test_patterns(string $type, string $layout, string $expected): void {
        $page = new moodle_page();
        $page->set_pagetype($type);
        $page->set_pagelayout($layout);

        $this->assertSame($expected, page_pattern::get($page));
    }

    /**
     * Blocks that nobody knows get the whole width, unless the site says otherwise.
     */
    public function test_small_blocks(): void {
        $this->resetAfterTest();
        $this->assertTrue(small_blocks::has('calendar_upcoming'));
        $this->assertFalse(small_blocks::has('unknown'));

        set_config('smallblocks', ' unknown , tags', 'theme_kenda');
        $this->assertTrue(small_blocks::has('unknown'));
        $this->assertTrue(small_blocks::has('tags'));
        $this->assertFalse(small_blocks::has('calendar_upcoming'));

        set_config('smallblocks', '', 'theme_kenda');
        $this->assertFalse(small_blocks::has('tags'));
        $this->assertFalse(small_blocks::has(''));
    }

    /**
     * The site can turn the short messages off.
     */
    public function test_celebration(): void {
        $this->resetAfterTest();
        unset_config('celebrate', 'theme_kenda');
        $this->assertTrue(celebration::is_enabled());
        set_config('celebrate', 0, 'theme_kenda');
        $this->assertFalse(celebration::is_enabled());
    }
}
