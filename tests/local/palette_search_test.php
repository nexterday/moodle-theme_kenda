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

use context_course;
use context_system;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the search of the navigation.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(palette_search::class)]
#[CoversClass(palette_actions::class)]
#[CoversClass(palette_people::class)]
#[CoversClass(palette_recent::class)]
#[CoversClass(admin_search::class)]
final class palette_search_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Searches and returns the names that were found.
     *
     * @param string $query The text.
     * @param int $courseid The course that is open.
     * @return string[][] The names by the label of their group.
     */
    private function find(string $query, int $courseid = 0): array {
        $groups = (new palette_search($query, $courseid))->get_groups();
        return array_map(fn(array $items) => array_column($items, 'label'), array_column($groups, 'items', 'label'));
    }

    /**
     * Activities are found in the course that is open, and only those that the person can open.
     */
    public function test_activities(): void {
        set_config('allowstealth', 1);
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Biology']);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Cells <b>& more</b>']);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Cells for later', 'visible' => 0]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Secret cells', 'visibleoncoursepage' => 0]);
        $generator->create_module('label', ['course' => $course->id, 'intro' => 'Cells in a text']);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');

        $this->setUser($student);
        $this->assertSame(['In this course' => ['Cells &amp; more']], $this->find('CELLS', (int) $course->id));
        $this->assertSame(['In this course' => ['Cells &amp; more']], $this->find(' more  & cel', (int) $course->id));
        $this->assertSame([], $this->find('cells more plants', (int) $course->id));
        $this->assertSame([], $this->find('cells'));
        $this->assertSame([], $this->find('c', (int) $course->id));
        $this->assertSame([], $this->find('cells', -1));

        $this->setUser($teacher);
        $this->assertContains('Cells for later', $this->find('cells', (int) $course->id)['In this course']);

        // People who may not enter the course do not hear about its activities.
        $this->setUser($generator->create_user());
        $this->assertSame([], $this->find('cells', (int) $course->id));
    }

    /**
     * The search offers what the person can do in the course that is open.
     */
    public function test_actions(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $generator->create_module('assign', ['course' => $course->id, 'name' => 'Lab report']);
        $student = $generator->create_and_enrol($course, 'student');
        $assistant = $generator->create_and_enrol($course, 'teacher');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $id = (int) $course->id;

        $this->setUser($teacher);
        $this->assertSame(['Do' => ['Add an activity']], $this->find('add act', $id));
        $this->assertSame(['Grade: Lab report'], $this->find('grade lab', $id)['Do']);
        $this->assertSame(
            [
                'Add an activity', 'Check this course', 'Open the gradebook', 'Change the settings of this course',
                'Write a message',
            ],
            $this->find('', $id)['Do'],
        );
        $this->assertSame(['Write a message'], $this->find('')['Do']);

        $this->setUser($assistant);
        $this->assertSame(['Open the gradebook', 'Write a message'], $this->find('', $id)['Do']);

        $this->setUser($student);
        $this->assertSame(['Write a message'], $this->find('', $id)['Do']);
        $this->assertArrayNotHasKey('Do', $this->find('grade lab', $id));

        set_config('messaging', 0);
        $this->assertSame([], $this->find('', $id));
        $this->setGuestUser();
        set_config('messaging', 1);
        $this->assertSame([], $this->find(''));
    }

    /**
     * People are found as the messaging of Moodle allows it.
     */
    public function test_people(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->setUser($generator->create_and_enrol($course));
        $mia = $generator->create_user(['firstname' => 'Mia', 'lastname' => 'Miller']);
        $generator->enrol_user($mia->id, $course->id);
        $generator->create_user(['firstname' => 'Mio', 'lastname' => 'Miller']);

        $this->assertSame(['People' => ['Write to Mia Miller']], $this->find('miller'));
        $this->assertSame([], $this->find('mi'));
        $groups = (new palette_search('miller'))->get_groups();
        $this->assertStringEndsWith("/message/index.php?id={$mia->id}", $groups[0]['items'][0]['url']);

        // Moodle may have to go through all accounts.
        set_config('messagingallusers', 1);
        $this->assertSame([], $this->find('miller'));
        set_config('messagingallusers', 0);
        set_config('messaging', 0);
        $this->assertSame([], $this->find('miller'));
    }

    /**
     * Without a text, the activities that were opened last are there, as long as they can still be opened.
     */
    public function test_recent(): void {
        global $DB, $USER;

        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['shortname' => 'BIO']);
        $left = $generator->create_course();
        $this->setUser($generator->create_and_enrol($course));
        $create = function (\stdClass $course, string $name, int $time, int $visible = 1) use ($generator, $DB, $USER): int {
            $cmid = (int) $generator->create_module('page', [
                'course' => $course->id,
                'name' => $name,
                'visible' => $visible,
            ])->cmid;
            $DB->insert_record('block_recentlyaccesseditems', [
                'userid' => $USER->id,
                'courseid' => $course->id,
                'cmid' => $cmid,
                'timeaccess' => $time,
            ]);
            return $cmid;
        };
        $create($course, 'Older', 100);
        $create($course, 'Newer', 200);
        $create($course, 'Hidden', 300, 0);
        $create($left, 'Elsewhere', 400);
        $open = $create($course, 'Open now', 500);

        $groups = (new palette_search('', (int) $course->id, $open))->get_groups();
        $this->assertSame('Opened last', $groups[0]['label']);
        $this->assertSame(['Newer', 'Older'], array_column($groups[0]['items'], 'label'));
        $this->assertSame('BIO', $groups[0]['items'][0]['hint']);
        $this->assertSame(['Open now', 'Newer', 'Older'], $this->find('')['Opened last']);
    }

    /**
     * Names that fit best come first.
     */
    public function test_order(): void {
        $course = $this->getDataGenerator()->create_course();
        foreach (['Cell of the heart', 'My heart cell', 'Lungs', 'Heart cell'] as $name) {
            $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => $name]);
        }
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));

        $names = $this->find('heart cell', (int) $course->id)['In this course'];
        $this->assertSame(['Heart cell', 'My heart cell', 'Cell of the heart'], $names);
    }

    /**
     * Courses of the person come first, and hidden ones are only found by people who can see them.
     */
    public function test_courses(): void {
        $generator = $this->getDataGenerator();
        $category = $generator->create_category(['name' => 'Science']);
        $generator->create_course(['fullname' => 'Art history', 'category' => $category->id]);
        $mine = $generator->create_course(['fullname' => 'History of art', 'shortname' => 'HOA', 'category' => $category->id]);
        $generator->create_course(['fullname' => 'Hidden history', 'visible' => 0, 'category' => $category->id]);
        $this->setUser($generator->create_and_enrol($mine));

        $this->assertSame(['Courses' => ['History of art', 'Art history']], $this->find('history'));
        $this->assertSame(['Courses' => ['History of art']], $this->find('hoa'));
        $groups = (new palette_search('hoa'))->get_groups();
        $this->assertSame('Science', $groups[0]['items'][0]['hint']);
        $this->assertStringEndsWith("/course/view.php?id={$mine->id}", $groups[0]['items'][0]['url']);

        $this->setAdminUser();
        $this->assertContains('Hidden history', $this->find('history')['Courses']);
    }

    /**
     * The list stays short, however many courses there are.
     */
    public function test_limit(): void {
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        for ($i = 0; $i < palette_search::LIMIT + 3; $i++) {
            $course = $generator->create_course(['fullname' => "Topic {$i}"]);
            if ($i < 3) {
                $generator->enrol_user($user->id, $course->id);
            }
        }
        $this->setUser($user);

        $names = $this->find('topic')['Courses'];
        $this->assertCount(palette_search::LIMIT, $names);
        $this->assertSame($names, array_unique($names));
    }

    /**
     * Administrators find pages and single settings, all others only what they may open.
     */
    public function test_administration(): void {
        $group = 'Site administration';
        $this->setAdminUser();
        $this->assertSame('Manage authentication', $this->find('manage authentication')[$group][0]);
        $groups = array_column((new palette_search('brand colour'))->get_groups(), 'items', 'label');
        $urls = implode(' ', array_column($groups[$group], 'url'));
        $this->assertStringContainsString('section=themesettingkenda#admin-brandcolor', $urls);

        $names = fn(string $query): array => array_merge([], ...array_values($this->find($query)));
        $actions = ['actionpurge', 'actionmaintenance', 'actionuser', 'actioncourse', 'actionupdates', 'actionplugin'];
        foreach ($actions as $action) {
            $label = get_string($action, 'theme_kenda');
            $this->assertContains($label, $names($label));
        }

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertArrayNotHasKey($group, $this->find('manage authentication'));
        foreach ($actions as $action) {
            $label = get_string($action, 'theme_kenda');
            $this->assertNotContains($label, $names($label));
        }

        // A role of the site's own making that may see the administration, but not change its settings.
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/site:configview', CAP_ALLOW, $roleid, context_system::instance());
        assign_capability('moodle/cohort:view', CAP_ALLOW, $roleid, context_system::instance());
        $user = $this->getDataGenerator()->create_user();
        role_assign($roleid, $user->id, context_system::instance());
        $this->setUser($user);
        $this->assertArrayNotHasKey($group, $this->find('manage authentication'));
        $this->assertContains('Cohorts', $this->find('cohorts')[$group]);
    }

    /**
     * A teacher who looks at the course as a student only finds what a student does.
     */
    public function test_switched_role(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Cells for later', 'visible' => 0]);
        $this->setUser($generator->create_and_enrol($course, 'editingteacher'));
        $this->assertNotSame([], $this->find('cells', (int) $course->id));

        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        role_switch($roleid, context_course::instance($course->id));
        // The next page would read the course again.
        get_fast_modinfo(0, 0, true);
        $this->assertSame([], $this->find('cells', (int) $course->id));
    }
}
