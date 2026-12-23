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

use completion_info;
use core\hook\navigation\primary_extend;
use moodle_page;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use theme_kenda\hook\build_shell;
use theme_kenda\local\course_layout;
use theme_kenda\local\shell_config;

/**
 * Tests for the start of a course page, and for the tools on it.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(course_start::class)]
#[CoversClass(course_tools::class)]
#[CoversClass(core_renderer::class)]
final class course_page_test extends \advanced_testcase {
    /** @var stdClass The course. */
    private stdClass $course;

    /** @var int[] The activities by their names. */
    private array $cmids = [];

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
        $this->redirectHook(build_shell::class, fn() => null);
        $this->redirectHook(primary_extend::class, fn() => null);
        $this->course = $this->getDataGenerator()->create_course(['enablecompletion' => 1, 'numsections' => 2]);
    }

    /**
     * Fills the course with two units.
     *
     * @param int $completion One of the constants for completion.
     */
    private function add_steps(int $completion = COMPLETION_TRACKING_MANUAL): void {
        foreach (['First' => 1, 'Second' => 1, 'Third' => 2] as $name => $section) {
            $this->cmids[$name] = (int) $this->getDataGenerator()->create_module('page', [
                'course' => $this->course->id,
                'name' => $name,
                'section' => $section,
                'completion' => $completion,
            ])->cmid;
        }
    }

    /**
     * Signs a person with a role in.
     *
     * @param string $role Short name of the role.
     */
    private function sign_in(string $role): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, $role));
    }

    /**
     * Prepares the page of the course.
     *
     * @param bool $editing Whether it is edited.
     * @param string $type The type of the page.
     * @param array $params More parameters of the address.
     * @return moodle_page
     */
    private function create_page(bool $editing = false, string $type = 'course-view-topics', array $params = []): moodle_page {
        global $PAGE, $USER;

        $page = new moodle_page();
        $page->set_url(new moodle_url('/course/view.php', ['id' => $this->course->id] + $params));
        $page->set_course($this->course);
        $page->set_pagetype($type);
        $page->set_pagelayout('course');
        $USER->editing = $editing;
        $PAGE = $page;
        return $page;
    }

    /**
     * Returns the data for the start of the page.
     *
     * @param string $layout The layout.
     * @param moodle_page|null $page The page.
     * @return array|null
     */
    private function export(string $layout, ?moodle_page $page = null): ?array {
        course_layout::set_choice((int) $this->course->id, $layout);
        $page ??= $this->create_page();
        return course_start::create($page, shell::create($page))?->export_for_template($this->get_output($page));
    }

    /**
     * Returns the renderer of a page.
     *
     * @param moodle_page $page The page.
     * @return core_renderer
     */
    private function get_output(moodle_page $page): core_renderer {
        return $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
    }

    /**
     * Returns the names of steps.
     *
     * @param array $list A unit or a column.
     * @return string[]
     */
    private function get_names(array $list): array {
        return array_column($list['steps'], 'name');
    }

    /**
     * The units follow the next step, and the one with the next step is open.
     */
    public function test_units(): void {
        $this->add_steps();
        $this->sign_in('student');
        $completion = new completion_info($this->course);
        foreach (['First', 'Second'] as $name) {
            $completion->update_state(get_fast_modinfo($this->course)->get_cm($this->cmids[$name]), COMPLETION_COMPLETE);
        }

        $data = $this->export(course_layout::SYLLABUS);
        $this->assertSame('Third', $data['hero']['title']);
        $this->assertSame('Continue', $data['hero']['button']);
        $this->assertStringContainsString("id={$this->cmids['Third']}", $data['hero']['url']);
        $this->assertSame([false, true], array_column($data['units'], 'open'));
        $this->assertSame([['First', 'Second'], ['Third']], array_map($this->get_names(...), $data['units']));
        $this->assertSame([], $data['columns']);

        $data = $this->export(course_layout::PLAYLIST);
        $this->assertTrue($data['playlist']);
        $this->assertCount(2, $data['units']);

        $data = $this->export(course_layout::BOARD);
        $this->assertSame([['Third'], [], ['First', 'Second']], array_map($this->get_names(...), $data['columns']));
    }

    /**
     * The start has the line with all steps, so the page does not have a second one. Steps say when they are due.
     */
    public function test_line_and_dates(): void {
        $this->add_steps();
        $this->getDataGenerator()->create_module('assign', [
            'course' => $this->course->id,
            'name' => 'Report',
            'section' => 2,
            'duedate' => time() + WEEKSECS,
        ], ['completion' => COMPLETION_TRACKING_MANUAL]);
        $this->sign_in('student');

        $data = $this->export(course_layout::SYLLABUS);
        $this->assertTrue($data['hero']['line']);
        $this->assertCount(2, $data['hero']['units']);
        $this->assertNotSame('', $data['hero']['place']);
        $this->assertCount(2, $data['units'][0]['marks'][0]['ticks']);
        $dates = array_column($data['units'][1]['steps'], 'date', 'name');
        $this->assertSame('', $dates['Third']);
        $this->assertStringContainsString(userdate(time() + WEEKSECS, '%A'), $dates['Report']);
        $this->assertStringNotContainsString('kenda-line', $this->get_output($this->create_page())->full_header());

        // The list beside the next step has the line above the page.
        $this->assertFalse($this->export(course_layout::PLAYLIST)['hero']['line']);
        $this->assertStringContainsString('kenda-line', $this->get_output($this->create_page())->full_header());

        // A course can hide its dates.
        $this->course->showactivitydates = 0;
        update_course($this->course);
        $this->course = get_course($this->course->id);
        $data = $this->export(course_layout::SYLLABUS);
        $this->assertSame(['', ''], array_column($data['units'][1]['steps'], 'date'));
    }

    /**
     * Before the first step the button says so, and after the last one there is no button.
     */
    public function test_start_and_end(): void {
        $this->add_steps();
        $this->sign_in('student');
        $this->assertSame('Start', $this->export(course_layout::SYLLABUS)['hero']['button']);

        foreach ($this->cmids as $cmid) {
            $cm = get_fast_modinfo($this->course)->get_cm($cmid);
            (new completion_info($this->course))->update_state($cm, COMPLETION_COMPLETE);
        }
        $this->assertSame('', $this->export(course_layout::SYLLABUS)['hero']['url']);
    }

    /**
     * Without completion there is no next step, and the board has the units as columns.
     */
    public function test_untracked(): void {
        $this->add_steps(COMPLETION_TRACKING_NONE);
        $this->sign_in('student');
        $data = $this->export(course_layout::BOARD);
        $this->assertNull($data['hero']);
        $this->assertSame('', $data['warning']);
        $this->assertSame([['First', 'Second'], ['Third']], array_map($this->get_names(...), $data['columns']));
        $this->assertStringContainsString('Third', $this->get_output($this->create_page())->render_from_template(
            'theme_kenda/course_start',
            $data,
        ));
    }

    /**
     * Some pages stay as they are.
     */
    public function test_pages_without(): void {
        $this->sign_in('editingteacher');
        // Nothing to go through yet.
        $this->assertNull($this->export(course_layout::BOARD));

        $this->add_steps();
        $this->assertNotNull($this->export(course_layout::BOARD));
        $this->assertNull($this->export(course_layout::PLAIN));
        $this->assertNull($this->export(course_layout::BOARD, $this->create_page(true)));
        $this->assertNull($this->export(course_layout::BOARD, $this->create_page(false, 'course-view-section-topics')));
        $this->assertNull($this->export(course_layout::BOARD, $this->create_page(false, 'mod-page-view')));
        $this->assertNull($this->export(course_layout::BOARD, $this->create_page(params: ['section' => 1])));
    }

    /**
     * A long course does not list everything twice.
     */
    public function test_limit(): void {
        $this->add_steps();
        $this->sign_in('student');
        $data = $this->export(course_layout::SYLLABUS);
        $this->assertFalse($data['units'][1]['more']);

        $path = new \theme_kenda\local\course_path($this->course);
        $start = new course_start($path, course_layout::SYLLABUS);
        (new \ReflectionProperty($start, 'left'))->setValue($start, 2);
        $units = $start->export_for_template($this->get_output($this->create_page()))['units'];
        $this->assertSame([false, true], array_column($units, 'more'));
        $this->assertSame([true, false], array_column($units, 'hassteps'));
    }

    /**
     * The page has the start before the content, and the next step only once.
     */
    public function test_rendering(): void {
        $this->add_steps();
        $this->sign_in('student');
        course_layout::set_choice((int) $this->course->id, course_layout::SYLLABUS);
        $renderer = $this->get_output($this->create_page());
        $this->assertStringContainsString('kenda-start-syllabus', $renderer->course_content_header());
        $this->assertStringNotContainsString('kenda-line-next', $renderer->full_header());

        course_layout::set_choice((int) $this->course->id, course_layout::PLAIN);
        $renderer = $this->get_output($this->create_page());
        $this->assertStringNotContainsString('kenda-start', $renderer->course_content_header());
        $this->assertStringContainsString('kenda-line-next', $renderer->full_header());
    }

    /**
     * A preset can go without the line and without the next step.
     */
    public function test_features(): void {
        $this->add_steps();
        $this->sign_in('student');
        $features = [];
        $this->redirectHook(build_shell::class, function (build_shell $hook) use (&$features): void {
            $hook->set_config(new shell_config(items: $hook->get_config()->items, features: $features));
        });
        $features = ['coursenext' => false];
        $header = $this->get_output($this->create_page())->full_header();
        $this->assertStringContainsString('kenda-line', $header);
        $this->assertStringNotContainsString('kenda-line-next', $header);

        $hero = $this->export(course_layout::SYLLABUS)['hero'];
        $this->assertTrue($hero['line']);
        $this->assertSame('0 of 3 steps done', $hero['done']);

        $features = ['courseline' => false, 'quickadd' => false];
        $hero = $this->export(course_layout::SYLLABUS)['hero'];
        $this->assertFalse($hero['line']);
        $this->assertSame('0 of 3 steps done', $hero['done']);
        $this->assertStringNotContainsString('kenda-line', $this->get_output($this->create_page())->full_header());
        $this->sign_in('editingteacher');
        $page = $this->create_page(true);
        $data = course_tools::create($page, shell::create($page))->export_for_template($this->get_output($page));
        $this->assertFalse($data['quickadd']);
    }

    /**
     * Who gets the tools: the role, whether the course is edited, whether it has content, and what to expect.
     *
     * @return array[]
     */
    public static function tools_provider(): array {
        return [
            'teacher edits' => ['editingteacher', true, true, ['editing' => true, 'empty' => false]],
            'teacher edits an empty course' => ['editingteacher', true, false, ['editing' => true, 'empty' => true]],
            'teacher looks at an empty course' => ['editingteacher', false, false, ['editing' => false, 'empty' => true]],
            'teacher looks' => ['editingteacher', false, true, null],
            'non-editing teacher' => ['teacher', true, false, null],
            'student' => ['student', true, false, null],
        ];
    }

    /**
     * Only people who can build the course get the tools.
     *
     * @param string $role Short name of the role.
     * @param bool $editing Whether the course is edited.
     * @param bool $hassteps Whether it has content.
     * @param array|null $expected Some of the data, null for no tools.
     */
    #[DataProvider('tools_provider')]
    public function test_tools(string $role, bool $editing, bool $hassteps, ?array $expected): void {
        if ($hassteps) {
            $this->add_steps();
        }
        $this->sign_in($role);
        $page = $this->create_page($editing);
        $tools = course_tools::create($page, shell::create($page));
        if ($expected === null) {
            $this->assertNull($tools);
            return;
        }
        $data = $tools->export_for_template($this->get_output($page));
        $this->assertSame($expected, array_intersect_key($data, $expected));
        $this->assertSame($editing, $data['quickadd']);
        $this->assertStringContainsString('#kenda-add', $data['addurl']);
        $this->assertStringContainsString('editbulkcompletion', $data['completionurl']);

        set_config('studio_course', '0', 'theme_kenda');
        $this->assertNull(course_tools::create($page, shell::create($page)));
    }

    /**
     * A course with only its forum for news counts as empty.
     */
    public function test_empty_course(): void {
        $this->sign_in('editingteacher');
        $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id, 'type' => 'news', 'section' => 0]);
        $page = $this->create_page();
        $this->assertNotNull(course_tools::create($page, shell::create($page)));

        $this->getDataGenerator()->create_module('label', ['course' => $this->course->id]);
        $page = $this->create_page();
        $this->assertNull(course_tools::create($page, shell::create($page)));
    }
}
