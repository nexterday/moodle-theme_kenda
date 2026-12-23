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

use completion_info;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\output\path_view;

/**
 * Tests for the way through a course.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(course_path::class)]
#[CoversClass(path_unit::class)]
#[CoversClass(path_step::class)]
#[CoversClass(path_view::class)]
final class course_path_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Creates a course and signs a student in.
     *
     * @param array $options Settings of the course.
     * @return \stdClass The course.
     */
    private function create_course(array $options = []): \stdClass {
        $course = $this->getDataGenerator()->create_course($options + ['enablecompletion' => 1, 'numsections' => 3]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        return $course;
    }

    /**
     * Creates a page in a course.
     *
     * @param \stdClass $course The course.
     * @param string $name Name of the page.
     * @param int $section Number of the section.
     * @param array $options Settings of the page.
     * @return int Id of the activity.
     */
    private function create_page(\stdClass $course, string $name, int $section, array $options = []): int {
        $page = $this->getDataGenerator()->create_module('page', $options + [
            'course' => $course->id,
            'name' => $name,
            'section' => $section,
            'completion' => COMPLETION_TRACKING_MANUAL,
        ]);
        return (int) $page->cmid;
    }

    /**
     * Marks an activity as done.
     *
     * @param \stdClass $course The course.
     * @param int $cmid The activity.
     * @param int $state One of the constants for completion.
     */
    private function complete(\stdClass $course, int $cmid, int $state = COMPLETION_COMPLETE): void {
        (new completion_info($course))->update_state(get_fast_modinfo($course)->get_cm($cmid), $state);
    }

    /**
     * Returns the states of all steps.
     *
     * @param course_path $path The way.
     * @return string[] By the id of the activity.
     */
    private function get_states(course_path $path): array {
        return array_map(fn(path_step $step) => $step->state, $path->get_all_steps());
    }

    /**
     * The first step that is not done is the next one. Empty sections and text on the course page are no part of the way.
     */
    public function test_steps_in_order(): void {
        $course = $this->create_course();
        $first = $this->create_page($course, 'First', 1);
        $second = $this->create_page($course, 'Second', 1);
        $third = $this->create_page($course, 'Third', 3);
        $this->getDataGenerator()->create_module('label', ['course' => $course->id, 'section' => 1]);
        $this->complete($course, $first);

        $path = new course_path($course);
        $this->assertTrue($path->tracked);
        $this->assertCount(2, $path->units);
        $this->assertSame(
            [$first => path_step::DONE, $second => path_step::NOW, $third => path_step::LATER],
            $this->get_states($path),
        );
        $this->assertSame($second, (int) $path->get_next()->cm->id);
        $this->assertSame([1, 3], [$path->count_done(), $path->count_tracked()]);
        $this->assertSame([2, 1], $path->get_position($third));
        $this->assertNull($path->get_position(0));
    }

    /**
     * Without completion there are steps, but no progress and no next step.
     */
    public function test_without_completion(): void {
        $course = $this->create_course(['enablecompletion' => 0]);
        $page = $this->create_page($course, 'Page', 1, ['completion' => COMPLETION_TRACKING_NONE]);

        $path = new course_path($course);
        $this->assertFalse($path->tracked);
        $this->assertNull($path->get_next());
        $this->assertSame([$page => path_step::OPEN], $this->get_states($path));
        $this->assertSame('', (new path_view($path))->get_done());
    }

    /**
     * Activities that nobody tracks are open, and do not count.
     */
    public function test_untracked_activity(): void {
        $course = $this->create_course();
        $extra = $this->create_page($course, 'Extra', 1, ['completion' => COMPLETION_TRACKING_NONE]);
        $this->create_page($course, 'Page', 1);

        $path = new course_path($course);
        $this->assertSame(path_step::OPEN, $path->get_step($extra)->state);
        $this->assertSame(1, $path->count_tracked());
    }

    /**
     * What is locked says why. What is hidden does not show at all.
     */
    public function test_locked_and_hidden(): void {
        $course = $this->create_course();
        $first = $this->create_page($course, 'First', 1);
        $locked = $this->create_page($course, 'Locked', 2, ['availability' => json_encode([
            'op' => '&',
            'c' => [['type' => 'completion', 'cm' => $first, 'e' => COMPLETION_COMPLETE]],
            'showc' => [true],
        ])]);
        $secret = $this->create_page($course, 'Secret', 2, ['availability' => json_encode([
            'op' => '&',
            'c' => [['type' => 'completion', 'cm' => $first, 'e' => COMPLETION_COMPLETE]],
            'showc' => [false],
        ])]);
        $hidden = $this->create_page($course, 'Hidden', 2, ['visible' => 0]);

        $path = new course_path($course);
        $this->assertSame($locked, (int) $path->get_first_locked()->cm->id);
        $this->assertStringContainsString('First', $path->get_reason($path->get_step($locked)));
        $this->assertSame('', $path->get_reason($path->get_step($first)));
        $this->assertNull($path->get_step($secret));
        $this->assertNull($path->get_step($hidden));

        $this->complete($course, $first);
        $path = new course_path($course);
        $this->assertSame($locked, (int) $path->get_next()->cm->id);
        $this->assertNotNull($path->get_step($secret));
    }

    /**
     * What was tried without passing comes after everything that is new, and is never forgotten.
     */
    public function test_failed_step_comes_last(): void {
        $course = $this->create_course();
        $generator = $this->getDataGenerator();
        $quiz = (int) $generator->create_module('assign', [
            'course' => $course->id,
            'section' => 1,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionusegrade' => 1,
            'completionpassgrade' => 1,
            'gradepass' => 50,
        ])->cmid;
        $page = $this->create_page($course, 'Page', 1);
        global $DB, $USER;
        $DB->insert_record('course_modules_completion', [
            'coursemoduleid' => $quiz,
            'userid' => $USER->id,
            'completionstate' => COMPLETION_COMPLETE_FAIL,
            'timemodified' => time(),
        ]);
        \cache::make('core', 'completion')->purge();

        $this->assertSame($page, (int) (new course_path($course))->get_next()->cm->id);
        $this->complete($course, $page);
        $path = new course_path($course);
        $this->assertSame($quiz, (int) $path->get_next()->cm->id);
        $this->assertSame(1, $path->count_done());
    }

    /**
     * Teachers see the steps without progress of their own.
     */
    public function test_teacher(): void {
        $course = $this->create_course();
        $this->create_page($course, 'Page', 1);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));

        $path = new course_path($course);
        $this->assertFalse($path->tracked);
        $this->assertCount(1, $path->get_all_steps());
    }

    /**
     * The view has the units around the next step, with short texts.
     */
    public function test_view(): void {
        global $PAGE;

        $course = $this->create_course(['numsections' => 9]);
        $cmids = array_map(fn(int $section) => $this->create_page($course, "Page {$section}", $section), range(1, 9));
        foreach (array_slice($cmids, 0, 6) as $cmid) {
            $this->complete($course, $cmid);
        }

        $view = new path_view(new course_path($course));
        $this->assertSame($cmids[6], $view->get_focus());
        $this->assertSame('Unit 7 of 9, step 1 of 1', $view->get_place());
        $this->assertSame('6 of 9 steps done', $view->get_done());
        $units = $view->export_units();
        $this->assertCount(path_view::MAX_UNITS, $units);
        $current = array_values(array_filter($units, fn(array $unit) => $unit['current']));
        $this->assertCount(1, $current);
        $this->assertSame([['state' => path_step::NOW, 'here' => true]], $current[0]['ticks']);
        $this->assertSame(6, $view->export_progress()['units']);
        $steps = $view->export_steps($PAGE->get_renderer('core'));
        $this->assertSame(['Page 7', 'Now', true], [$steps[0]['name'], $steps[0]['label'], $steps[0]['now']]);

        $view = new path_view(new course_path($course), $cmids[0]);
        $this->assertSame('Unit 1 of 9, step 1 of 1', $view->get_place());
        $this->assertTrue($view->export_units()[0]['current']);
    }

    /**
     * A unit with a lot of steps gets a bar.
     */
    public function test_long_unit(): void {
        $course = $this->create_course();
        foreach (range(1, 30) as $number) {
            $cmid = $this->create_page($course, "Page {$number}", 1);
        }
        $this->complete($course, $cmid);

        $view = new path_view(new course_path($course));
        $unit = $view->export_units()[0];
        $this->assertTrue($unit['bar']);
        $this->assertSame([[], 3], [$unit['ticks'], $unit['percent']]);
        $this->assertSame('Step 1 of 30', $view->get_place());
    }

    /**
     * Steps say when they are due. Those that are locked or done do not, and neither do courses that hide dates.
     */
    public function test_dates(): void {
        global $PAGE;

        $course = $this->create_course(['showactivitydates' => 1]);
        $due = time() + 3 * DAYSECS;
        $locked = json_encode(\core_availability\tree::get_root_json([
            \availability_date\condition::get_json(\availability_date\condition::DIRECTION_FROM, $due),
        ]));
        $create = fn(string $name, array $more = []) => (int) $this->getDataGenerator()->create_module('assign', $more + [
            'course' => $course->id,
            'name' => $name,
            'section' => 1,
            'duedate' => $due,
            'completion' => COMPLETION_TRACKING_MANUAL,
        ])->cmid;
        $cmids = [$create('Done'), $create('Next'), $create('Locked', ['availability' => $locked])];
        $this->complete($course, $cmids[0]);

        $export = fn(\stdClass $course) => array_column(
            (new path_view(new course_path($course)))->export_steps($PAGE->get_renderer('core')),
            null,
            'name',
        );
        $steps = $export($course);
        $this->assertSame([path_step::DONE, path_step::NOW, path_step::LOCKED], array_column($steps, 'state'));
        $this->assertStringContainsString(
            userdate($due, get_string('strftimedayshort', 'langconfig')),
            $steps['Next']['date'],
        );
        $this->assertSame(['', ''], [$steps['Done']['date'], $steps['Locked']['date']]);
        $this->assertSame('Assignment', $steps['Next']['type']);

        $course->showactivitydates = 0;
        $this->assertSame('', $export($course)['Next']['date']);
    }
}
