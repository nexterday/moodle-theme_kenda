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
use context_system;
use core\hook\navigation\primary_extend;
use grade_item;
use moodle_page;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\hook\build_home;
use theme_kenda\hook\build_shell;
use theme_kenda\local\latest_feedback;
use theme_kenda\local\spaces;
use theme_kenda\local\weekly_goal;

/**
 * Tests for the top of the dashboard and the line in a course.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(home::class)]
#[CoversClass(home_lists::class)]
#[CoversClass(course_line::class)]
#[CoversClass(latest_feedback::class)]
#[CoversClass(core_renderer::class)]
#[CoversClass(build_home::class)]
#[CoversClass(weekly_goal::class)]
final class home_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
        $this->redirectHook(build_shell::class, fn() => null);
        $this->redirectHook(primary_extend::class, fn() => null);
    }

    /**
     * Prepares a page.
     *
     * @param string $layout The layout.
     * @param string $type The type.
     * @param \stdClass|null $course The course.
     * @param int $cmid The activity.
     * @return moodle_page
     */
    private function create_page(string $layout, string $type, ?\stdClass $course = null, int $cmid = 0): moodle_page {
        global $PAGE;

        $page = new moodle_page();
        $page->set_url(new moodle_url('/my/'));
        if ($cmid) {
            $page->set_cm(get_fast_modinfo($course)->get_cm($cmid));
        } else if ($course) {
            $page->set_course($course);
        } else {
            $page->set_context(context_system::instance());
        }
        $page->set_pagetype($type);
        $page->set_pagelayout($layout);
        $PAGE = $page;
        return $page;
    }

    /**
     * Returns the data for the top of the dashboard.
     *
     * @return array|null
     */
    private function export_home(): ?array {
        $page = $this->create_page('mydashboard', 'my-index');
        return home::create($page, shell::create($page))?->export_for_template($page->get_renderer('core'));
    }

    /**
     * Creates a course with two steps and signs a student in.
     *
     * @param string $name Name of the course.
     * @return array The course and the ids of the activities.
     */
    private function create_course(string $name = 'Biology'): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => $name, 'enablecompletion' => 1]);
        $cmids = array_map(fn(string $page) => (int) $generator->create_module('page', [
            'course' => $course->id,
            'name' => $page,
            'section' => 1,
            'completion' => COMPLETION_TRACKING_MANUAL,
        ])->cmid, ['First', 'Second']);
        return [$course, ...$cmids];
    }

    /**
     * Marks activities as done.
     *
     * @param \stdClass $course The course.
     * @param int[] $cmids The activities.
     */
    private function complete(\stdClass $course, array $cmids): void {
        foreach ($cmids as $cmid) {
            (new completion_info($course))->update_state(get_fast_modinfo($course)->get_cm($cmid), COMPLETION_COMPLETE);
        }
    }

    /**
     * Notes when a course was last visited.
     *
     * @param \stdClass $course The course.
     * @param int $time The time.
     */
    private function visit(\stdClass $course, int $time): void {
        global $DB, $USER;

        $DB->insert_record('user_lastaccess', ['userid' => $USER->id, 'courseid' => $course->id, 'timeaccess' => $time]);
    }

    /**
     * The next step of the course that was visited last comes first.
     */
    public function test_next_step(): void {
        [$old] = $this->create_course('Chemistry');
        [$course, $first, $second] = $this->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course);
        $this->getDataGenerator()->enrol_user($user->id, $old->id);
        $this->setUser($user);
        $this->visit($old, time() - DAYSECS);
        $this->visit($course, time() - HOURSECS);
        $this->complete($course, [$first]);

        $data = $this->export_home();
        $this->assertSame(['Biology', 'Second', '1 of 2 steps done'], [$data['course'], $data['title'], $data['done']]);
        $this->assertStringContainsString("id={$second}", $data['url']);
        $this->assertTrue($data['lists']);
        $this->assertFalse($data['hassteps']);

        // If that course is finished, the other one is next.
        $this->complete($course, [$second]);
        $this->assertSame('Chemistry', $this->export_home()['course']);
    }

    /**
     * When everything is done, it says so.
     */
    public function test_all_done(): void {
        [$course, $first, $second] = $this->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $this->complete($course, [$first, $second]);

        $data = $this->export_home();
        $this->assertSame('Everything is done', $data['title']);
        $this->assertStringContainsString("/course/view.php?id={$course->id}", $data['url']);
    }

    /**
     * The picture fits what the page says. It is not there unless the site wants it.
     */
    public function test_pictures(): void {
        [$course, $first, $second] = $this->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $this->assertSame('', $this->export_home()['picture']);

        set_config('pictures', '1', 'theme_kenda');
        $this->assertStringContainsString('next', $this->export_home()['picture']);
        $this->complete($course, [$first, $second]);
        $this->assertStringContainsString('done', $this->export_home()['picture']);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertStringContainsString('start', $this->export_home()['picture']);
    }

    /**
     * Pictures are small, and contain nothing that runs or comes from somewhere else.
     */
    public function test_picture_files(): void {
        $files = glob(__DIR__ . '/../../pix/pictures/*.svg');
        $this->assertCount(4, $files);
        foreach ($files as $file) {
            $svg = file_get_contents($file);
            $this->assertLessThan(2048, strlen($svg), $file);
            $this->assertDoesNotMatchRegularExpression('~<(script|style|image|text|foreign)|\\son|href|url\\(~i', $svg);
        }
    }

    /**
     * If the next step is locked, it says why.
     */
    public function test_waiting(): void {
        [$course, $first, $second] = $this->create_course();
        $this->getDataGenerator()->create_module('page', [
            'course' => $course->id,
            'name' => 'Third',
            'completion' => COMPLETION_TRACKING_MANUAL,
            'section' => 2,
            'availability' => json_encode([
                'op' => '&',
                'c' => [['type' => 'date', 'd' => '>=', 't' => time() + WEEKSECS]],
                'showc' => [true],
            ]),
        ]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $this->complete($course, [$first, $second]);

        $data = $this->export_home();
        $this->assertStringContainsString('Third', $data['text']);
        set_config('pictures', '1', 'theme_kenda');
        $this->assertStringContainsString('wait', $this->export_home()['picture']);
        $this->assertStringContainsString('Available from', $data['reason']);
    }

    /**
     * Courses without completion are offered as they are.
     */
    public function test_course_without_completion(): void {
        $course = $this->getDataGenerator()->create_course(['fullname' => 'History']);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));

        $data = $this->export_home();
        $this->assertSame(['History', []], [$data['title'], $data['units']]);
        $this->assertNull($data['progress']);
    }

    /**
     * People without a course can look for one. People who only teach or manage have no use for this.
     */
    public function test_people_without_courses(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $data = $this->export_home();
        $this->assertStringContainsString('/course/index.php', $data['url']);
        $this->assertFalse($data['lists']);

        [$course] = $this->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $this->assertNull($this->export_home());
        $this->setAdminUser();
        $this->assertNull($this->export_home());
    }

    /**
     * The site can turn it off, and it does not get in the way of editing.
     */
    public function test_home_is_optional(): void {
        [$course] = $this->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $page = $this->create_page('mydashboard', 'my-index');
        $this->assertNotNull(home::create($page, shell::create($page)));

        $courses = $this->create_page('mycourses', 'my-index');
        $this->assertNull(home::create($courses, shell::create($courses)));

        // A plugin with a dashboard of its own.
        $plugin = $this->create_page('mydashboard', 'local-unknown-index');
        $this->assertNull(home::create($plugin, shell::create($plugin)));

        set_config('home', 0, 'theme_kenda');
        $this->assertNull(home::create($page, shell::create($page)));
    }

    /**
     * The lists have dates of this week, the courses with progress, and the last grade.
     */
    public function test_lists(): void {
        [$course, $first] = $this->create_course();
        $generator = $this->getDataGenerator();
        $assign = $generator->create_module('assign', [
            'course' => $course->id,
            'name' => 'Cells & more',
            'duedate' => time() + DAYSECS,
        ]);
        $user = $generator->create_and_enrol($course);
        $this->setUser($user);
        $this->complete($course, [$first]);

        $html = theme_kenda_output_fragment_home([]);
        $this->assertStringContainsString('Cells &amp; more', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringContainsString('50%', $html);

        $item = grade_item::fetch(['itemmodule' => 'assign', 'iteminstance' => $assign->id, 'courseid' => $course->id]);
        $item->update_final_grade($user->id, 80);
        $feedback = latest_feedback::get([$course]);
        $this->assertSame(['Cells &amp; more', '80.00'], [$feedback['name'], $feedback['grade']]);
    }

    /**
     * Overdue things and later dates are kept apart from this week, and the line of days says when something is due.
     */
    public function test_dates(): void {
        [$course] = $this->create_course();
        $day = usergetmidnight(time());
        $names = ['Late' => -2, 'Next' => 1, 'Soon' => 2, 'Then' => 3, 'Fourth' => 4, 'Far' => 20, 'Too far' => 40];
        foreach ($names as $name => $days) {
            $this->getDataGenerator()->create_module('assign', [
                'course' => $course->id,
                'name' => $name,
                'duedate' => $day + $days * DAYSECS + 12 * HOURSECS,
            ]);
        }

        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $data = (new home_lists())->export_for_template($this->create_page('mydashboard', 'my-index')->get_renderer('core'));
        $this->assertSame(['Next', 'Soon', 'Then'], array_column($data['dates'], 'name'));
        $this->assertSame('Tomorrow', $data['dates'][0]['day']);
        $this->assertSame(['Fourth', 'Far'], array_column($data['later'], 'name'));
        $this->assertSame(['Late'], array_column($data['overdue'], 'name'));
        $this->assertSame([false, true, true, true, true, false, false], array_column($data['days'], 'busy'));
        $this->assertSame([true, false, false, false, false, false, false], array_column($data['days'], 'today'));
    }

    /**
     * A person can have a goal for the week. Without completion there is nothing to count.
     */
    public function test_goal(): void {
        [$course, $first, $second] = $this->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course);
        $this->setUser($user);
        $this->complete($course, [$first]);
        $this->assertStringContainsString('Steps done this week: 1', theme_kenda_output_fragment_home([]));

        set_user_preference(weekly_goal::PREFERENCE, 3);
        $html = theme_kenda_output_fragment_home([]);
        $this->assertStringContainsString('1 of 3 steps done', $html);
        $this->assertStringContainsString('width: 33%', $html);
        $this->complete($course, [$second, $this->getDataGenerator()->create_module('page', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_MANUAL,
        ])->cmid]);
        $this->assertStringContainsString('Goal reached: 3 of 3 steps done', theme_kenda_output_fragment_home([]));

        set_config('weeklygoal', 0, 'theme_kenda');
        $this->assertStringNotContainsString('kenda-goal', theme_kenda_output_fragment_home([]));
        set_config('weeklygoal', 1, 'theme_kenda');
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->getDataGenerator()->create_course()));
        $this->assertStringNotContainsString('kenda-goal', theme_kenda_output_fragment_home([]));
    }

    /**
     * A plugin can choose what comes below the next step.
     */
    public function test_cards(): void {
        [$course] = $this->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $this->assertSame('{"cards":"deadlines,grades,courses,goal"}', $this->export_home()['args']);

        $html = theme_kenda_output_fragment_home(['cards' => 'courses,unknown']);
        $this->assertStringContainsString('kenda-home-courses', $html);
        foreach (['dates', 'feedback', 'goal'] as $name) {
            $this->assertStringNotContainsString("kenda-home-{$name}", $html);
        }
    }

    /**
     * Plugins can add an overview for people who teach. Those who learn, and those who edit the page, do not get it.
     */
    public function test_overview(): void {
        [$course] = $this->create_course();
        $this->redirectHook(build_home::class, fn(build_home $hook) => $hook->add_html("<p>Overview {$hook->space}</p>"));
        $render = function (): string {
            $page = $this->create_page('mydashboard', 'my-index');
            return $page->get_renderer('core', null, RENDERER_TARGET_GENERAL)->course_content_header();
        };

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $this->assertStringNotContainsString('Overview', $render());
        (new spaces())->choose('teaching');
        $this->assertStringContainsString('Overview teaching', $render());
        set_config('home', 0, 'theme_kenda');
        $this->assertStringNotContainsString('Overview', $render());

        // The choice does not count for people who do not teach.
        set_config('home', 1, 'theme_kenda');
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        (new spaces())->choose('teaching');
        $this->assertStringNotContainsString('Overview', $render());
    }

    /**
     * Hidden grades, old grades and grades of others stay out.
     */
    public function test_feedback_keeps_secrets(): void {
        global $DB;

        [$course] = $this->create_course();
        $generator = $this->getDataGenerator();
        $assign = $generator->create_module('assign', ['course' => $course->id]);
        $user = $generator->create_and_enrol($course);
        $other = $generator->create_and_enrol($course);
        $item = grade_item::fetch(['itemmodule' => 'assign', 'iteminstance' => $assign->id, 'courseid' => $course->id]);
        $item->update_final_grade($other->id, 90);
        $this->setUser($user);
        $this->assertNull(latest_feedback::get([$course]));

        $item->update_final_grade($user->id, 70);
        $this->assertNotNull(latest_feedback::get([$course]));
        $item->set_hidden(1, true);
        $this->assertNull(latest_feedback::get([$course]));
        $item->set_hidden(0, true);
        // The user report shows the feedback without the grade.
        grade_set_setting($course->id, 'report_user_showgrade', 0);
        $this->assertNull(latest_feedback::get([$course]));
        grade_set_setting($course->id, 'report_user_showgrade', 1);
        $this->assertNotNull(latest_feedback::get([$course]));
        $DB->set_field('course', 'showgrades', 0, ['id' => $course->id]);
        rebuild_course_cache($course->id);
        $this->assertNull(latest_feedback::get([$DB->get_record('course', ['id' => $course->id])]));

        $DB->set_field('course', 'showgrades', 1, ['id' => $course->id]);
        rebuild_course_cache($course->id);
        $DB->set_field('grade_grades', 'timemodified', time() - 30 * DAYSECS, ['userid' => $user->id]);
        $this->assertNull(latest_feedback::get([$course]));
    }

    /**
     * Whether courses show grades is read for all courses at once.
     */
    public function test_feedback_of_many_courses(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $courses = [];
        for ($i = 0; $i < 12; $i++) {
            $courses[] = $course = $generator->create_course();
            $generator->enrol_user($user->id, $course->id, 'student');
        }
        $this->setUser($user);
        $count = function (array $courses) use ($DB): int {
            \cache_helper::purge_all();
            // The contexts and rights are there already, as on the dashboard.
            foreach ($courses as $course) {
                has_capability('moodle/grade:view', \context_course::instance($course->id));
            }
            $reads = $DB->perf_get_reads();
            latest_feedback::get($courses);
            return $DB->perf_get_reads() - $reads;
        };
        $few = $count(array_slice($courses, 0, 2));
        $this->assertGreaterThan(0, $few);
        $this->assertLessThanOrEqual($few, $count($courses));
    }

    /**
     * An activity shows its place. The next step is offered as soon as this one is done.
     */
    public function test_line(): void {
        [$course, $first, $second] = $this->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $create = function () use ($course, $first): array {
            $page = $this->create_page('incourse', 'mod-page-view', $course, $first);
            return course_line::create($page)->export_for_template($page->get_renderer('core'));
        };

        $data = $create();
        $this->assertSame(['Step 1 of 2', '0 of 2 steps done'], [$data['place'], $data['done']]);
        $this->assertNull($data['next']);

        $this->complete($course, [$first]);
        $this->assertStringContainsString("id={$second}", $create()['next']['url']);
        set_config('celebrate', 0, 'theme_kenda');
        $this->assertNull($create()['progress']);
    }

    /**
     * Pages where the line would be in the way, or would say nothing, do not have it.
     */
    public function test_pages_without_line(): void {
        [$course, $first] = $this->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));

        $this->assertNotNull(course_line::create($this->create_page('course', 'course-view-topics', $course)));
        $this->assertNotNull(course_line::create($this->create_page('report', 'grade-report-user-index', $course)));
        $this->assertNull(course_line::create($this->create_page('mydashboard', 'my-index')));
        $this->assertNull(course_line::create($this->create_page('standard', 'user-index', $course)));
        $this->assertNull(course_line::create($this->create_page('incourse', 'mod-quiz-attempt', $course, $first)));
        $this->assertNull(course_line::create($this->create_page('secure', 'mod-quiz-view', $course, $first)));
        // A course without completion has nothing to say on its own page.
        $other = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_module('page', ['course' => $other->id]);
        $this->getDataGenerator()->create_module('page', ['course' => $other->id]);
        $this->assertNull(course_line::create($this->create_page('course', 'course-view-topics', $other)));
    }

    /**
     * Blocks are cards. Those that nobody knows get the whole width.
     */
    public function test_blocks_are_cards(): void {
        $this->setAdminUser();
        $page = $this->create_page('mydashboard', 'my-index');
        $renderer = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $render = function (string $name) use ($renderer): string {
            $block = new \core_block\output\block_contents(['class' => "block_{$name} block", 'data-block' => $name]);
            $block->title = 'Title';
            $block->content = 'Content';
            $html = $renderer->block($block, 'content');
            // The block of the caller stays as it is.
            $this->assertSame("block_{$name} block", $block->attributes['class']);
            return $html;
        };

        $this->assertStringContainsString('kenda-card kenda-card-small', $render('tags'));
        $this->assertStringContainsString('kenda-card kenda-card-wide', $render('unknown'));
    }

    /**
     * Finding the next step reads the course only once, and no list of activity types.
     */
    public function test_reads(): void {
        global $DB;

        [$course] = $this->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $this->visit($course, 1000);
        $this->export_home();

        // What a second visit still finds in the caches of the site, but not in this request.
        \core_courseformat\base::reset_course_cache();
        $courses = (new \theme_kenda\local\course_list())->get_studied();
        $before = $DB->perf_get_reads();
        $path = home::find_path($courses);
        $this->assertSame('Page', $path->get_next()->get_type());
        $this->assertLessThanOrEqual(2, $DB->perf_get_reads() - $before);
    }
}
