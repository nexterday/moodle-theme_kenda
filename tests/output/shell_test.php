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
use core\url;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_kenda\hook\build_logo;
use theme_kenda\hook\build_shell;
use theme_kenda\local\course_list;
use theme_kenda\local\shell_builder;
use theme_kenda\local\shell_config;
use theme_kenda\local\shell_item;
use theme_kenda\local\spaces;

/**
 * Tests for the navigation around a page.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(shell::class)]
#[CoversClass(shell_builder::class)]
#[CoversClass(shell_config::class)]
#[CoversClass(shell_item::class)]
#[CoversClass(spaces::class)]
#[CoversClass(course_list::class)]
#[CoversClass(primary_menu::class)]
#[CoversClass(breadcrumbs::class)]
#[CoversClass(core_renderer::class)]
#[CoversClass(build_shell::class)]
#[CoversClass(build_logo::class)]
final class shell_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
        // The tests are about the theme alone, whatever else is installed.
        $this->redirectHook(build_shell::class, fn() => null);
        $this->redirectHook(primary_extend::class, fn() => null);
        $this->redirectHook(build_logo::class, fn() => null);
    }

    /**
     * Prepares a page.
     *
     * @param string $path The address.
     * @param \stdClass|null $course The course.
     * @param string $layout The page layout.
     * @return moodle_page
     */
    private function create_page(string $path = '/my/', ?\stdClass $course = null, string $layout = 'standard'): moodle_page {
        global $PAGE;

        $page = new moodle_page();
        $page->set_url(new url($path));
        if ($course) {
            $page->set_course($course);
        } else {
            $page->set_context(context_system::instance());
        }
        $page->set_pagelayout($layout);
        // Parts of the core navigation look at the global page.
        $PAGE = $page;
        return $page;
    }

    /**
     * Returns the data of the navigation.
     *
     * @param moodle_page $page The page.
     * @return array
     */
    private function export(moodle_page $page): array {
        return shell::create($page)->export_for_template($page->get_renderer('core', null, RENDERER_TARGET_GENERAL));
    }

    /**
     * Creates a person with a role in a new course.
     *
     * @param string $role Short name of the role.
     * @return array The person and the course.
     */
    private function create_person(string $role): array {
        $course = $this->getDataGenerator()->create_course();
        return [$this->getDataGenerator()->create_and_enrol($course, $role), $course];
    }

    /**
     * The spaces that people with different roles are offered.
     *
     * @return array
     */
    public static function spaces_provider(): array {
        return [
            'student' => ['student', ['learning']],
            'non-editing teacher' => ['teacher', ['learning', 'teaching']],
            'editing teacher' => ['editingteacher', ['learning', 'teaching']],
        ];
    }

    /**
     * People are offered the spaces that are of use to them.
     *
     * @param string $role Short name of the role.
     * @param string[] $expected The spaces.
     */
    #[DataProvider('spaces_provider')]
    public function test_spaces(string $role, array $expected): void {
        [$user] = $this->create_person($role);
        $this->setUser($user);

        $this->assertSame($expected, shell::create($this->create_page())->get_spaces());
    }

    /**
     * Administrators and managers get the space for administration, with only the entries they may use.
     */
    public function test_admin_space(): void {
        $this->setAdminUser();
        $page = $this->create_page();
        $this->assertSame(['learning', 'admin'], shell::create($page)->get_spaces());
        (new spaces())->choose('admin');
        $ids = array_column($this->export($page)['items'], 'id');
        $this->assertSame(['siteadmin', 'users', 'managecourses', 'plugins', 'reports'], $ids);

        $manager = $this->getDataGenerator()->create_user();
        role_assign($this->get_role_id('manager'), $manager->id, context_system::instance());
        $this->setUser($manager);
        (new spaces())->choose('admin');
        $ids = array_column($this->export($this->create_page())['items'], 'id');
        $this->assertContains('users', $ids);
        $this->assertNotContains('plugins', $ids);
    }

    /**
     * Plugins can show something between the header and the content, and choose the logo.
     */
    public function test_plugins(): void {
        $this->setAdminUser();
        $above = '';
        $this->redirectHook(build_shell::class, function (build_shell $hook) use (&$above): void {
            $hook->set_config(new shell_config(above: $above));
        });
        $header = function (): string {
            $page = $this->create_page();
            return $page->get_renderer('core', null, RENDERER_TARGET_GENERAL)->full_header();
        };
        $before = $header();
        $above = '<p>Above</p>';
        $this->assertStringEndsWith($above, $header());
        $this->assertStringNotContainsString($above, $before);

        $output = $this->create_page()->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertFalse($output->get_logo_url());
        $this->redirectHook(build_logo::class, fn(build_logo $hook) => $hook->set_url(new url('/own.png')));
        $output = $this->create_page()->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringEndsWith('/own.png', $output->get_logo_url()->out(false));
        $this->assertStringEndsWith('/own.png', $output->get_compact_logo_url()->out(false));
        $this->assertTrue($output->should_display_navbar_logo());
    }

    /**
     * Permissions decide who teaches, so a role of the site's own making counts as well.
     */
    public function test_custom_role(): void {
        $generator = $this->getDataGenerator();
        $roleid = $generator->create_role();
        $course = $generator->create_course();
        assign_capability('moodle/grade:viewall', CAP_ALLOW, $roleid, context_system::instance());
        $user = $generator->create_user();
        $generator->enrol_user($user->id, $course->id, $roleid);
        $this->setUser($user);

        $this->assertSame(['learning', 'teaching'], shell::create($this->create_page())->get_spaces());
    }

    /**
     * Someone who teaches one course and studies in another sees both, or only the taught one in the space for teaching.
     */
    public function test_two_roles(): void {
        [$user, $taught] = $this->create_person('editingteacher');
        $studied = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($user->id, $studied->id, 'student');
        $this->setUser($user);
        $list = new course_list();

        $this->assertEqualsCanonicalizing([$taught->id, $studied->id], array_column($list->get(), 'id'));
        $this->assertEquals([$taught->id], array_column($list->get(true), 'id'));
    }

    /**
     * A teacher who looks at the course as a student only gets the space for learning there.
     */
    public function test_switched_role(): void {
        [$user, $course] = $this->create_person('editingteacher');
        $this->setUser($user);
        role_switch($this->get_role_id('student'), context_course::instance($course->id));

        $inside = shell::create($this->create_page("/course/view.php?id={$course->id}", $course, 'course'));
        $this->assertSame(['learning'], $inside->get_spaces());
        // This is the only course that they teach, so there is nothing to teach until they switch back.
        $this->assertSame(['learning'], shell::create($this->create_page())->get_spaces());
        role_switch(0, context_course::instance($course->id));
        $this->assertSame(['learning', 'teaching'], shell::create($this->create_page())->get_spaces());
    }

    /**
     * The choice of a space is kept, but only counts as long as the space is offered.
     */
    public function test_choice(): void {
        [$user] = $this->create_person('editingteacher');
        $this->setUser($user);
        $spaces = new spaces();
        $this->assertSame('learning', $spaces->get_current(['learning', 'teaching']));

        $spaces->choose('teaching');
        $data = $this->export($this->create_page());
        $this->assertSame('teaching', shell::create($this->create_page())->get_space());
        $this->assertTrue($data['teaching']);
        $this->assertSame([false, true], array_column($data['spaces'], 'current'));
        $this->assertSame('learning', $spaces->get_current(['learning', 'admin']));
    }

    /**
     * Visitors and guests get the main menu of Moodle and no spaces. A page without any menu stays as it is in Boost.
     */
    public function test_visitors(): void {
        set_config('custommenuitems', "Help|/help.php\nContact|/contact.php");
        $this->setGuestUser();
        $data = $this->export($this->create_page('/'));
        $this->assertFalse($data['hasspaces']);
        $this->assertContains('Calendar', array_column($data['items'], 'label'));
        $this->assertSame(['Help', 'Contact'], array_column($data['menu'], 'label'));
        $this->assertNotContains('dashboard', array_column($data['items'], 'id'));

        set_config('custommenuitems', '');
        $this->setUser(null);
        $this->assertNull(shell::create($this->create_page('/')));
    }

    /**
     * What plugins and administrators add to the main menu is not lost, and nothing is listed twice.
     */
    public function test_main_menu(): void {
        set_config('custommenuitems', "Help\n-Phone & mail|/help.php\nLibrary|https://example.com/library?a=1&b=2");
        $this->redirectHook(primary_extend::class, function (primary_extend $hook): void {
            $hook->get_primaryview()->add('Plugin page', new url('/local/plugin/index.php'));
        });
        [$user] = $this->create_person('student');
        $this->setUser($user);
        $data = $this->export($this->create_page());

        $more = array_column($data['more'], 'url', 'label');
        $menu = array_column($data['menu'], 'url', 'label');
        $this->assertStringEndsWith('/local/plugin/index.php', $more['Plugin page']);
        $this->assertStringEndsWith('/help.php', $menu['Help: Phone &amp; mail'] ?? $menu['Help: Phone & mail'] ?? '');
        $this->assertSame('https://example.com/library?a=1&b=2', $menu['Library']);
        $this->assertEmpty(array_intersect(array_column($data['items'], 'url'), [...$more, ...$menu]));
        $this->assertEmpty(array_intersect($menu, $more));
        $this->assertSame(['dashboard', 'courses', 'deadlines', 'grades'], array_column($data['items'], 'id'));
    }

    /**
     * Returns the entries of the bar at the top, as the page of Boost gets them.
     *
     * @param moodle_page $page The page.
     * @return array[] Data of the entries.
     */
    private function get_header(moodle_page $page): array {
        $output = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $data = shell::create($page)->export_menu($output);
        return json_decode(json_encode($data['nodecollection'] ?? $data['nodearray'] ?? []), true);
    }

    /**
     * The bar at the top has the custom menu of the site with its lists, and then the links of plugins.
     */
    public function test_header_menu(): void {
        set_config('custommenuitems', "Help\n-Phone|/help.php\nLibrary|https://example.com/library");
        $links = [
            new shell_item('a', 'Campus', new url('https://example.com/campus'), newtab: true),
            new shell_item('b', 'Rooms', new url('/rooms.php'), children: [new shell_item('c', 'Lab', new url('/lab.php'))]),
        ];
        $this->redirectHook(build_shell::class, fn(build_shell $hook) => $hook->set_config(
            new shell_config(items: $hook->get_config()->items, menu: $links),
        ));
        [$user] = $this->create_person('student');
        $this->setUser($user);
        $page = $this->create_page();

        $this->assertContains('kenda-has-menu', shell::create($page)->get_body_classes());
        $header = $this->get_header($page);
        $this->assertSame(['Help', 'Library', 'Campus', 'Rooms'], array_column($header, 'text'));
        $this->assertSame(['Phone'], array_column($header[0]['children'], 'text'));
        $this->assertSame(['Lab'], array_column($header[3]['children'], 'text'));
        $this->assertContains(['name' => 'target', 'value' => '_blank'], $header[2]['actionattributes']);

        $menu = array_column($this->export($page)['menu'], null, 'label');
        $this->assertSame(['Help: Phone', 'Library', 'Campus', 'Rooms', 'Rooms: Lab'], array_keys($menu));
        $this->assertTrue($menu['Campus']['newtab']);
        $this->assertFalse($menu['Rooms']['newtab']);
        $this->assertSame(['https://example.com/campus'], $this->export($page)['newtabs']);
    }

    /**
     * Without links of the site, the bar at the top has no menu. Simple view has the links in the panel "More".
     */
    public function test_no_header_menu(): void {
        [$user] = $this->create_person('student');
        $this->setUser($user);
        $page = $this->create_page();
        $this->assertSame([], $this->get_header($page));
        $this->assertNotContains('kenda-has-menu', shell::create($page)->get_body_classes());

        set_config('custommenuitems', 'Library|https://example.com/library');
        set_config('simpleview', 1, 'theme_kenda');
        $page = $this->create_page();
        $this->assertSame([], $this->get_header($page));
        $data = $this->export($page);
        $this->assertSame([], $data['menu']);
        $this->assertContains('https://example.com/library', array_column($data['more'], 'url'));
    }

    /**
     * A plugin that replaces the dashboard in the main menu replaces it here as well.
     */
    public function test_replaced_dashboard(): void {
        $this->redirectHook(primary_extend::class, function (primary_extend $hook): void {
            $hook->get_primaryview()->get('myhome')->remove();
            $hook->get_primaryview()->add(get_string('myhome'), new url('/local/plugin/index.php'));
        });
        [$user] = $this->create_person('student');
        $this->setUser($user);
        $page = $this->create_page('/local/plugin/index.php');
        $data = $this->export($page);

        $this->assertStringEndsWith('/local/plugin/index.php', $data['items'][0]['url']);
        $this->assertSame('page', $data['items'][0]['current']);
        $this->assertNotContains($data['items'][0]['url'], array_column($data['more'], 'url'));
        $this->assertStringEndsWith('/local/plugin/index.php', shell::create($page)->get_start_url('learning')->out(false));
    }

    /**
     * Entries for parts of Moodle that are switched off are left out.
     */
    public function test_switched_off(): void {
        [$user] = $this->create_person('student');
        $this->setUser($user);
        set_config('enabledashboard', 0);
        $this->assertNotContains('dashboard', array_column($this->export($this->create_page('/calendar/view.php'))['items'], 'id'));

        $badges = new shell_item('badges', 'Badges', new url('/badges/mybadges.php'));
        $plans = new shell_item('plans', 'Plans', new url('/admin/tool/lp/plans.php'));
        $outside = new shell_item('outside', 'Outside', new url('https://example.com/badges/'));
        $this->assertTrue($badges->is_available());
        set_config('enablebadges', 0);
        set_config('enabled', 0, 'core_competency');
        $this->assertFalse($badges->is_available());
        $this->assertFalse($plans->is_available());
        $courses = new shell_item('courses', 'Courses', new url('/my/courses.php'));
        unset_config('enablemycourses');
        $this->assertTrue($courses->is_available());
        set_config('enablemycourses', 0);
        $this->assertFalse($courses->is_available());
        // The entry that opens the drawer stays, and leads elsewhere.
        $drawer = new shell_item('courses', 'Courses', new url('/my/courses.php'), 'i/course', true);
        $this->assertTrue($drawer->is_available());
        $this->assertStringEndsWith('/course/index.php', $drawer->url->out());
        $this->assertTrue($outside->is_available());
    }

    /**
     * One entry at most is marked as the current one.
     */
    public function test_current(): void {
        [$user, $course] = $this->create_person('student');
        $this->setUser($user);

        $current = fn(moodle_page $page) => array_filter(array_column($this->export($page)['items'], 'current', 'id'));
        $this->assertSame(['dashboard' => 'page'], $current($this->create_page('/my/')));
        $this->assertSame(['deadlines' => 'page'], $current($this->create_page('/calendar/view.php?view=month')));
        $this->assertSame(
            ['courses' => 'true'],
            $current($this->create_page("/course/view.php?id={$course->id}", $course, 'course')),
        );
        $this->assertSame([], $current($this->create_page('/user/preferences.php')));
    }

    /**
     * A plugin can replace the navigation. Its bar at the top has the entries, and the rest goes to "More".
     */
    public function test_hook(): void {
        $items = array_map(fn(int $i) => new shell_item("i{$i}", "Entry {$i}", new url("/i{$i}.php")), range(1, 6));
        $this->redirectHook(build_shell::class, fn(build_shell $hook) => $hook->set_config(new shell_config(
            variant: shell_config::TOP,
            items: ['learning' => $items],
            features: ['breadcrumbs' => false],
        )));
        [$user] = $this->create_person('student');
        $this->setUser($user);
        $page = $this->create_page();
        $output = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);

        $this->assertStringContainsString('kenda-shell-top', $output->body_attributes());
        $menu = $output->page_heading_menu();
        $this->assertStringContainsString('Entry 4', $menu);
        $this->assertStringNotContainsString('Entry 5', $menu);
        $this->assertStringNotContainsString('kenda-gps', $output->navbar());
        $body = $output->standard_top_of_body_html();
        $this->assertStringNotContainsString('kenda-rail', $body);
        $this->assertStringContainsString('Entry 6', $body);
    }

    /**
     * If a plugin breaks the navigation, the page is shown with the one of Boost.
     */
    public function test_fallback(): void {
        $this->redirectHook(build_shell::class, fn() => throw new \RuntimeException('Broken plugin'));
        [$user] = $this->create_person('student');
        $this->setUser($user);
        $output = $this->create_page()->get_renderer('core', null, RENDERER_TARGET_GENERAL);

        $attributes = $output->body_attributes();
        $this->assertDebuggingCalled('Kenda could not show its navigation: Broken plugin');
        $this->assertStringNotContainsString('kenda-shell', $attributes);
        $this->assertStringNotContainsString('kenda-rail', $output->standard_top_of_body_html());
        $this->assertStringNotContainsString('kenda-gps', $output->navbar());
    }

    /**
     * Pages with a layout of Boost and exams do not have the navigation.
     */
    public function test_other_layouts(): void {
        [$user] = $this->create_person('student');
        $this->setUser($user);
        foreach (['secure', 'embedded', 'popup', 'login', 'maintenance'] as $layout) {
            $output = $this->create_page('/my/', null, $layout)->get_renderer('core', null, RENDERER_TARGET_GENERAL);
            $this->assertStringNotContainsString('kenda-shell', $output->body_attributes(), $layout);
        }
    }

    /**
     * The search is in the bar at the top and knows the course, unless a plugin switches it off. Exams never have it.
     */
    public function test_palette(): void {
        [$user, $course] = $this->create_person('student');
        $this->setUser($user);
        $data = $this->export($this->create_page("/course/view.php?id={$course->id}", $course, 'course'));
        $this->assertTrue($data['palette']);
        $this->assertTrue($data['search']);
        $this->assertSame((int) $course->id, $data['courseid']);
        $this->assertSame(0, $this->export($this->create_page())['courseid']);

        $output = $this->create_page()->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringContainsString('data-kenda-panel="palette"', $output->navbar_plugin_output());
        $this->assertStringContainsString('kenda-panel-palette', $output->standard_top_of_body_html());

        $output = $this->create_page('/my/', null, 'secure')->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringNotContainsString('palette', $output->navbar_plugin_output());
        $this->assertStringNotContainsString('palette', $output->standard_top_of_body_html());

        $this->redirectHook(build_shell::class, fn(build_shell $hook) => $hook->set_config(
            new shell_config(items: $hook->get_config()->items, features: ['commandpalette' => false]),
        ));
        $output = $this->create_page()->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringNotContainsString('palette', $output->navbar_plugin_output());
        $this->assertStringNotContainsString('palette', $output->standard_top_of_body_html());
    }

    /**
     * The breadcrumbs lead back to the course from an activity, and to the courses from a course.
     */
    public function test_breadcrumbs(): void {
        [$user, $course] = $this->create_person('student');
        $module = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => 'Cells']);
        $this->setUser($user);

        $page = $this->create_page("/mod/page/view.php?id={$module->cmid}", $course, 'incourse');
        $page->set_cm(get_fast_modinfo($course)->get_cm($module->cmid));
        $output = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $data = (new breadcrumbs($page, shell::create($page)))->export_for_template($output);
        $this->assertTrue($data['haspath']);
        // Newer versions of Moodle lead to the section instead of the course.
        $this->assertMatchesRegularExpression('~/course/(view|section)\.php\?id=~', $data['back']['url']);
        $this->assertStringEndsWith('/my/', $data['homeurl']);
        $this->assertEquals($module->cmid, $data['peek']['cmid']);

        $page = $this->create_page("/course/view.php?id={$course->id}", $course, 'course');
        $data = (new breadcrumbs($page, shell::create($page)))->export_for_template($output);
        $this->assertSame(course_list::get_url()->out(false), $data['back']['url']);

        $page = $this->create_page('/calendar/view.php');
        $data = (new breadcrumbs($page, shell::create($page)))->export_for_template($output);
        $this->assertNull($data['peek']);
    }

    /**
     * Returns the id of a role.
     *
     * @param string $shortname Its short name.
     * @return int
     */
    private function get_role_id(string $shortname): int {
        global $DB;

        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }
}
