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
use stdClass;
use theme_kenda\hook_callbacks;
use theme_kenda\observer;
use theme_kenda\output\whats_new;

/**
 * Tests for what is new in a course.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(course_updates::class)]
#[CoversClass(observer::class)]
#[CoversClass(whats_new::class)]
#[CoversClass(hook_callbacks::class)]
final class course_updates_test extends \advanced_testcase {
    /** @var stdClass The course. */
    private stdClass $course;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
    }

    /**
     * Creates an activity that was added some time ago.
     *
     * @param string $name Its name.
     * @param int $days Number of days.
     * @param array $options More settings.
     * @return int Its id.
     */
    private function add(string $name, int $days, array $options = []): int {
        global $DB;

        $module = $options['module'] ?? 'page';
        unset($options['module']);
        $cmid = (int) $this->getDataGenerator()->create_module($module, [
            'course' => $this->course->id, 'name' => $name,
        ] + $options)->cmid;
        $DB->set_field('course_modules', 'added', time() - $days * DAYSECS, ['id' => $cmid]);
        rebuild_course_cache($this->course->id);
        return $cmid;
    }

    /**
     * Saves an activity as its form does.
     *
     * @param int $cmid The activity.
     */
    private function update(int $cmid): void {
        \core\event\course_module_updated::create_from_cm(get_coursemodule_from_id('', $cmid))->trigger();
    }

    /**
     * Returns the list of the course page.
     *
     * @param string $role The role of a new person.
     * @param int $days How long ago the last visit was, 0 for never.
     * @return array|null
     */
    private function export(string $role = 'student', int $days = 7): ?array {
        global $PAGE, $USER;

        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, $role));
        $USER->lastcourseaccess = $days ? [$this->course->id => time() - $days * DAYSECS] : [];
        $page = new moodle_page();
        $page->set_url('/course/view.php', ['id' => $this->course->id]);
        $page->set_course($this->course);
        $page->set_pagetype('course-view-topics');
        $PAGE = $page;
        return whats_new::create($page)?->export_for_template($page->get_renderer('core'));
    }

    /**
     * People see what was added and what was changed since their last visit, and only what they can open.
     */
    public function test_list(): void {
        $this->add('Old', 30);
        $changed = $this->add('Changed', 30);
        $this->add('New', 1);
        $hidden = $this->add('Hidden', 1, ['visible' => 0]);
        $this->add('Text', 1, ['module' => 'label']);
        $this->assertSame(['New'], array_column($this->export()['items'], 'name'));

        $this->update($changed);
        $this->update($changed);
        $this->update($hidden);
        $data = $this->export();
        $this->assertSame(['Changed', 'New'], array_column($data['items'], 'name'));
        $this->assertSame([false, true], array_column($data['items'], 'isnew'));
        $this->assertSame([2, 0], [$data['count'], $data['more']]);
    }

    /**
     * Nothing is marked on the first visit, for people who build the course, and if the feature is off.
     */
    public function test_nobody(): void {
        $this->add('New', 1);
        $this->assertNotNull($this->export('teacher'));
        $this->assertNull($this->export('student', 0));
        $this->assertNull($this->export('editingteacher'));
        $this->assertNull($this->export('student', 0));
        set_config('whatsnew', '0', 'theme_kenda');
        $this->assertNull($this->export());
    }

    /**
     * The list is short, and needs one query.
     */
    public function test_limits(): void {
        global $DB, $PAGE;

        for ($i = 0; $i < whats_new::LIMIT + 2; $i++) {
            $this->add("New {$i}", 1);
        }
        $data = $this->export();
        $this->assertSame([12, 10, 2], [$data['count'], count($data['items']), $data['more']]);

        $before = $DB->perf_get_reads();
        whats_new::create($PAGE);
        $this->assertSame(1, $DB->perf_get_reads() - $before);
    }

    /**
     * Times are only kept while the feature is on, and go with the activity and the course.
     */
    public function test_storage(): void {
        global $DB;

        [$first, $second] = [$this->add('First', 30), $this->add('Second', 30)];
        set_config('whatsnew', '0', 'theme_kenda');
        $this->update($first);
        $this->assertSame(0, $DB->count_records('theme_kenda_updates'));
        set_config('whatsnew', '1', 'theme_kenda');
        $this->update($first);
        $this->update($second);
        $this->assertSame(2, $DB->count_records('theme_kenda_updates'));

        \core\event\course_module_deleted::create([
            'context' => \context_module::instance($first),
            'courseid' => $this->course->id,
            'objectid' => $first,
            'other' => ['modulename' => 'page', 'instanceid' => 1],
        ])->trigger();
        $this->assertSame([(string) $second], $DB->get_fieldset_select('theme_kenda_updates', 'cmid', ''));
        delete_course($this->course, false);
        $this->assertSame(0, $DB->count_records('theme_kenda_updates'));
    }
}
