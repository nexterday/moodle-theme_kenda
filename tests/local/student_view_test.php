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

use core\hook\navigation\primary_extend;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use theme_kenda\hook\build_shell;
use theme_kenda\output\core_renderer;

/**
 * Tests for seeing a course as a student.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(student_view::class)]
#[CoversClass(core_renderer::class)]
final class student_view_test extends \advanced_testcase {
    /** @var stdClass The course. */
    private stdClass $course;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
        $this->redirectHook(build_shell::class, fn() => null);
        $this->redirectHook(primary_extend::class, fn() => null);
        $this->course = $this->getDataGenerator()->create_course();
    }

    /**
     * Creates a page of the course.
     *
     * @param string $type The type of the page.
     * @return moodle_page
     */
    private function create_page(string $type = 'course-view-topics'): moodle_page {
        global $PAGE;

        $page = new moodle_page();
        $page->set_url('/course/view.php', ['id' => $this->course->id]);
        $page->set_course($this->course);
        $page->set_pagetype($type);
        $page->set_pagelayout('course');
        $PAGE = $page;
        return $page;
    }

    /**
     * Only people who may switch their role have the button, on the pages of the course and its activities.
     *
     * @param string $role The role.
     * @param bool $expected Whether there is the button.
     */
    #[DataProvider('roles_provider')]
    public function test_button(string $role, bool $expected): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, $role));
        $this->assertSame($expected, student_view::has_button($this->create_page()));
        $this->assertFalse(student_view::has_button($this->create_page('course-edit')));
        $this->assertFalse(student_view::has_button($this->create_page('mod-quiz-view')));
        set_config('studentview', '0', 'theme_kenda');
        $this->assertFalse(student_view::has_button($this->create_page()));
    }

    /**
     * Roles.
     *
     * @return array[]
     */
    public static function roles_provider(): array {
        return [
            'editing teacher' => ['editingteacher', true],
            'manager' => ['manager', true],
            'teacher without editing' => ['teacher', false],
            'student' => ['student', false],
        ];
    }

    /**
     * One click there, a bar, and one click back.
     */
    public function test_switch(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $context = \context_course::instance($this->course->id);
        $page = $this->create_page();
        $html = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL)->navbar();
        $this->assertStringContainsString('See it as a student', $html);
        $this->assertStringContainsString('coursecheck.php', $html);
        $this->assertSame('', student_view::get_role_name($this->course));

        $this->assertTrue(student_view::start($this->course));
        $this->assertFalse(has_capability('moodle/course:manageactivities', $context));
        $this->assertSame('Student', student_view::get_role_name($this->course));
        $page = $this->create_page();
        $output = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringNotContainsString('See it as a student', $output->navbar());
        $this->assertStringNotContainsString('coursecheck.php', $output->navbar());
        $header = $output->full_header();
        $this->assertStringContainsString('You see this course as: Student', $header);
        $this->assertStringContainsString('Back to my own role', $header);

        student_view::end($this->course);
        $this->assertTrue(has_capability('moodle/course:manageactivities', $context));
        $this->assertStringNotContainsString('kenda-student-view', $output->full_header());
    }

    /**
     * Nobody gets a role this way that Moodle does not let them switch to.
     */
    public function test_refused(): void {
        global $DB;

        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $this->assertFalse(student_view::start($this->course));

        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $roles = $DB->get_records_menu('role', null, '', 'shortname, id');
        $DB->delete_records('role_allow_switch', ['roleid' => $roles['editingteacher'], 'allowswitch' => $roles['student']]);
        $this->assertFalse(student_view::start($this->course));
        $this->assertFalse(is_role_switched($this->course->id));
    }

    /**
     * After the switch, the person is on the activity if students can open it, or else on the page of the course.
     */
    public function test_target(): void {
        $generator = $this->getDataGenerator();
        $shown = $generator->create_module('page', ['course' => $this->course->id]);
        $hidden = $generator->create_module('page', ['course' => $this->course->id, 'visible' => 0]);
        $this->setUser($generator->create_and_enrol($this->course, 'editingteacher'));
        $get = fn(stdClass $page) => student_view::get_target($this->course, (int) $page->cmid)->out_as_local_url(false);

        $this->assertSame("/mod/page/view.php?id={$hidden->cmid}", $get($hidden));
        student_view::start($this->course);
        $this->assertSame("/mod/page/view.php?id={$shown->cmid}", $get($shown));
        $this->assertSame("/course/view.php?id={$this->course->id}", $get($hidden));
        $this->assertSame("/course/view.php?id={$this->course->id}", $get((object) ['cmid' => 0]));
    }
}
