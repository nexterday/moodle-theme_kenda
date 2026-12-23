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
use core\hook\navigation\primary_extend;
use moodle_page;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\hook\build_shell;
use theme_kenda\local\course_teachers;
use theme_kenda\local\simple_view;

/**
 * Tests for Simple view and its panel with help.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(simple_view::class)]
#[CoversClass(shell::class)]
#[CoversClass(help::class)]
#[CoversClass(course_teachers::class)]
#[CoversClass(core_renderer::class)]
final class simple_view_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
        $this->redirectHook(build_shell::class, fn() => null);
        $this->redirectHook(primary_extend::class, fn() => null);
    }

    /**
     * Creates the navigation of a page.
     *
     * @param \stdClass|null $course The course.
     * @param string $layout The layout.
     * @return shell
     */
    private function create_shell(?\stdClass $course = null, string $layout = 'standard'): shell {
        global $PAGE;

        $page = new moodle_page();
        $page->set_url(new moodle_url('/my/'));
        if ($course) {
            $page->set_course($course);
        } else {
            $page->set_context(context_system::instance());
        }
        $page->set_pagelayout($layout);
        $PAGE = $page;
        return shell::create($page);
    }

    /**
     * It is off until the site wants it.
     */
    public function test_off_by_default(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));

        $shell = $this->create_shell($course);
        $this->assertFalse($shell->simple);
        $this->assertFalse($shell->can_preview());
        $this->assertNotContains('kenda-simple', $shell->get_body_classes());
    }

    /**
     * People who learn get few places. Everything else is still there.
     */
    public function test_people_who_learn(): void {
        global $PAGE;

        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $full = $this->create_shell($course)->export_for_template($PAGE->get_renderer('core'));
        set_config('simpleview', 1, 'theme_kenda');

        $shell = $this->create_shell($course);
        $this->assertTrue($shell->simple);
        $this->assertContains('kenda-simple', $shell->get_body_classes());
        $data = $shell->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame(['home', 'text', 'help'], array_column($data['items'], 'id'));

        $names = fn(array $items) => array_column($items, 'title');
        $before = [...$names($full['items']), ...$names($full['more'])];
        $after = [...$names($data['items']), ...$names($data['more'])];
        $this->assertSame([], array_values(array_diff($before, $after)));
    }

    /**
     * People who teach keep the full navigation in their courses and on pages of the site, but not where they learn.
     */
    public function test_people_who_teach(): void {
        set_config('simpleview', 1, 'theme_kenda');
        $generator = $this->getDataGenerator();
        $taught = $generator->create_course();
        $studied = $generator->create_course();
        $user = $generator->create_and_enrol($taught, 'editingteacher');
        $generator->enrol_user($user->id, $studied->id, 'student');
        $this->setUser($user);

        $this->assertFalse($this->create_shell()->simple);
        $this->assertFalse($this->create_shell($taught)->simple);
        $this->assertTrue($this->create_shell($studied)->simple);

        $this->setAdminUser();
        $this->assertFalse($this->create_shell()->simple);
        $this->assertFalse($this->create_shell($taught)->simple);
    }

    /**
     * Visitors never get it.
     */
    public function test_visitors(): void {
        set_config('simpleview', 1, 'theme_kenda');
        $page = new moodle_page();
        $page->set_url(new moodle_url('/'));
        $page->set_context(context_system::instance());
        $this->assertNotTrue(shell::create($page)?->simple);
        $this->setGuestUser();
        $this->assertNotTrue(shell::create($page)?->simple);
    }

    /**
     * People with more than one space can look at a preview. Pages for administration stay as they are.
     */
    public function test_preview(): void {
        set_config('simpleview', 1, 'theme_kenda');
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $this->assertTrue($this->create_shell()->can_preview());

        simple_view::set_preview(true);
        $shell = $this->create_shell($course);
        $this->assertTrue($shell->simple);
        $this->assertTrue($shell->preview);
        $this->assertFalse($this->create_shell(null, 'admin')->simple);

        simple_view::set_preview(false);
        $this->assertFalse($this->create_shell($course)->simple);

        // Without Simple view there is nothing to look at.
        simple_view::set_preview(true);
        set_config('simpleview', 0, 'theme_kenda');
        $this->assertFalse($this->create_shell($course)->simple);

        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        set_config('simpleview', 1, 'theme_kenda');
        $this->assertFalse($this->create_shell()->can_preview());
    }

    /**
     * The people to ask are those who can grade, from the own groups if the course has separate ones.
     */
    public function test_teachers(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $everywhere = $generator->create_and_enrol($course, 'editingteacher');
        $mine = $generator->create_and_enrol($course, 'teacher');
        $others = $generator->create_and_enrol($course, 'teacher');
        $student = $generator->create_and_enrol($course);
        $group = $generator->create_group(['courseid' => $course->id]);
        $other = $generator->create_group(['courseid' => $course->id]);
        groups_add_member($group, $mine);
        groups_add_member($group, $student);
        groups_add_member($other, $others);

        $this->setUser($student);
        $ids = array_map('intval', array_column(course_teachers::get($course), 'id'));
        $this->assertContains((int) $everywhere->id, $ids);
        $this->assertContains((int) $mine->id, $ids);
        $this->assertNotContains((int) $others->id, $ids);
        $this->assertCount(1, course_teachers::get($course, 1));
    }

    /**
     * A group with hidden members still counts, and people whose profile is hidden have no name here.
     */
    public function test_teachers_who_are_hidden(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $teacher = $generator->create_and_enrol($course, 'teacher');
        $student = $generator->create_and_enrol($course);
        $group = $generator->create_group(['courseid' => $course->id, 'visibility' => GROUPS_VISIBILITY_NONE]);
        groups_add_member($group, $teacher);
        $this->setUser($student);
        $this->assertSame([], course_teachers::get($course));

        // Moodle hides the profile of somebody without a group in a course with separate groups, except for course contacts.
        groups_remove_member($group, $teacher);
        $this->assertSame([], course_teachers::get($course));

        $course = $generator->create_course();
        $generator->create_and_enrol($course, 'teacher');
        $generator->enrol_user($student->id, $course->id);
        $this->assertCount(1, course_teachers::get($course));
        set_config('coursecontact', '');
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('moodle/user:viewdetails', CAP_PROHIBIT, $roleid, \context_system::instance()->id, true);
        $this->assertSame([], course_teachers::get($course));
    }

    /**
     * Help offers the teachers and names the page.
     */
    public function test_help(): void {
        global $CFG;

        $course = $this->getDataGenerator()->create_course(['fullname' => 'Biology']);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher', ['firstname' => 'Terry']);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));

        $args = [
            'context' => context_course::instance($course->id),
            'title' => '<b>Cells</b>',
            'address' => "{$CFG->wwwroot}/course/view.php?id={$course->id}",
        ];
        $html = theme_kenda_output_fragment_help($args);
        $this->assertStringContainsString('Terry', $html);
        $this->assertStringContainsString("value=\"{$teacher->id}\"", $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString("/course/view.php?id={$course->id}", $html);

        // Addresses of other sites are not sent to anybody. On pages of the site, the last course counts.
        $args = ['context' => context_system::instance(), 'title' => 'Home', 'address' => 'https://example.com/trap'];
        $html = theme_kenda_output_fragment_help($args);
        $this->assertStringNotContainsString('example.com/trap', $html);
        $this->assertStringContainsString('Terry', $html);

        set_config('messaging', 0);
        $this->assertStringNotContainsString('<form', theme_kenda_output_fragment_help($args));
    }

    /**
     * Guests cannot ask for the teachers.
     */
    public function test_help_for_guests(): void {
        $this->setGuestUser();
        $this->expectException(\require_login_exception::class);
        theme_kenda_output_fragment_help(['context' => context_system::instance()]);
    }
}
