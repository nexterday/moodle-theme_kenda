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

use context_course;
use context_system;
use core_external\external_api;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use theme_kenda\local\course_list;

/**
 * Tests for the panels of the navigation.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(course_drawer::class)]
#[CoversClass(peek::class)]
#[CoversFunction('theme_kenda_output_fragment_courses')]
#[CoversFunction('theme_kenda_output_fragment_palette')]
#[CoversFunction('theme_kenda_output_fragment_peek')]
final class panels_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        $this->resetAfterTest();
        $CFG->enablecompletion = true;
        require_once($CFG->dirroot . '/theme/kenda/lib.php');
    }

    /**
     * Calls the web service that the panels use.
     *
     * @param string $name Name of the panel.
     * @param int $contextid The context.
     * @param array $args More arguments.
     * @return array
     */
    private function call(string $name, int $contextid, array $args = []): array {
        global $OUTPUT, $PAGE;

        // Every call to a web service starts with a new page.
        $PAGE = new \moodle_page();
        $OUTPUT = new \core\output\bootstrap_renderer();
        $_POST['sesskey'] = sesskey();
        return external_api::call_external_function('core_get_fragment', [
            'component' => 'theme_kenda',
            'callback' => $name,
            'contextid' => $contextid,
            'args' => array_map(
                fn(string $key, mixed $value) => ['name' => $key, 'value' => $value],
                array_keys($args),
                $args,
            ),
        ], true);
    }

    /**
     * The list has the courses of the person, with names that are safe to show.
     */
    public function test_courses(): void {
        global $PAGE;

        $output = $PAGE->get_renderer('core');
        $generator = $this->getDataGenerator();
        $category = $generator->create_category(['name' => 'Science']);
        $course = $generator->create_course(['fullname' => 'Cells <b>& more</b>', 'category' => $category->id]);
        $generator->create_course(['fullname' => 'Not mine']);
        $this->setUser($generator->create_and_enrol($course));

        $data = (new course_drawer())->export_for_template($output);
        $this->assertSame(['Cells &amp; more'], array_column($data['courses'], 'name'));
        $this->assertSame(['Science'], array_column($data['courses'], 'category'));
        $this->assertFalse($data['filter']);
        $this->assertFalse((new course_drawer(true))->export_for_template($output)['hascourses']);
    }

    /**
     * With many courses, the list has the last ones and a field to search them.
     */
    public function test_many_courses(): void {
        global $PAGE;

        $output = $PAGE->get_renderer('core');
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        for ($i = 0; $i <= course_list::LIMIT; $i++) {
            $generator->enrol_user($user->id, $generator->create_course()->id);
        }
        $this->setUser($user);

        $data = (new course_drawer())->export_for_template($output);
        $this->assertCount(course_list::LIMIT, $data['courses']);
        $this->assertTrue($data['hasmore']);
        $this->assertTrue($data['filter']);
    }

    /**
     * A look into a course shows what the person can see there, and where they are.
     */
    public function test_peek(): void {
        global $PAGE;

        $output = $PAGE->get_renderer('core');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['summary' => 'All about cells', 'enablecompletion' => 1]);
        $page = $generator->create_module('page', ['course' => $course->id, 'name' => 'Open'], ['completion' => 1]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Secret', 'visible' => 0]);
        $generator->create_module('label', ['course' => $course->id, 'intro' => 'Only a text']);
        $generator->create_module('assign', ['course' => $course->id, 'name' => 'Draw', 'duedate' => time() + DAYSECS]);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');

        $this->setUser($student);
        $data = (new peek($course, (int) $page->cmid))->export_for_template($output);
        $activities = array_merge(...array_column($data['sections'], 'activities'));
        $this->assertSame(['Open', 'Draw'], array_column($activities, 'name'));
        $this->assertSame([true, false], array_column($activities, 'current'));
        $this->assertSame([false, false], array_column($activities, 'done'));
        $this->assertSame(['Draw'], array_column($data['dates'], 'name'));
        $this->assertSame(0, $data['progress']);
        $this->assertTrue($data['hasprogress']);
        $this->assertStringContainsString('All about cells', $data['summary']);

        $completion = new \completion_info($course);
        $completion->update_state(get_fast_modinfo($course)->get_cm($page->cmid), COMPLETION_COMPLETE);
        $data = (new peek($course))->export_for_template($output);
        $this->assertSame(100, $data['progress']);
        $this->assertTrue($data['sections'][0]['activities'][0]['done']);
        $this->assertTrue($data['sections'][0]['open']);

        $this->setUser($teacher);
        $data = (new peek($course))->export_for_template($output);
        $activities = array_merge(...array_column($data['sections'], 'activities'));
        $this->assertContains('Secret', array_column($activities, 'name'));
        $this->assertFalse($data['hasprogress']);
    }

    /**
     * The search returns links that are safe to show.
     */
    public function test_palette(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Cells <b>& more</b>']);
        $this->setUser($generator->create_and_enrol($course));

        $result = $this->call('palette', context_system::instance()->id, ['query' => 'cells', 'courseid' => $course->id]);
        $this->assertFalse($result['error'], $result['exception']->message ?? '');
        $this->assertStringContainsString('Cells &amp; more', $result['data']['html']);
        $this->assertStringContainsString("/course/view.php?id={$course->id}", $result['data']['html']);
        $result = $this->call('palette', context_system::instance()->id, ['query' => '<script>', 'courseid' => 0]);
        $this->assertSame('', trim($result['data']['html']));
    }

    /**
     * The web service refuses courses that the person may not enter, and contexts that are not courses.
     */
    public function test_access(): void {
        $generator = $this->getDataGenerator();
        $mine = $generator->create_course(['fullname' => 'Mine']);
        $other = $generator->create_course(['fullname' => 'Other']);
        $this->setUser($generator->create_and_enrol($mine));

        $result = $this->call('peek', context_course::instance($mine->id)->id, ['cmid' => 0]);
        $this->assertFalse($result['error']);
        $this->assertStringContainsString('Mine', $result['data']['html']);
        $this->assertTrue($this->call('peek', context_course::instance($other->id)->id)['error']);
        $this->assertTrue($this->call('peek', context_system::instance()->id)['error']);
        $result = $this->call('courses', context_system::instance()->id, ['teaching' => 0, 'peek' => 1]);
        $this->assertFalse($result['error'], $result['exception']->message ?? '');
    }
}
