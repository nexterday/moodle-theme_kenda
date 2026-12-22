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

use core\context\course as context_course;
use core\url;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use theme_kenda\hook\build_exam;
use theme_kenda\local\exam_config;
use theme_kenda\local\text_size;

/**
 * Tests for the exam page and the renderer.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(exam_page::class)]
#[CoversClass(core_renderer::class)]
#[CoversClass(build_exam::class)]
#[CoversClass(exam_config::class)]
#[CoversClass(text_size::class)]
#[CoversFunction('theme_kenda_user_preferences')]
final class exam_page_test extends \advanced_testcase {
    /**
     * Prepares a page with this theme.
     *
     * @param string $layout The page layout.
     * @return moodle_page
     */
    private function create_page(string $layout): moodle_page {
        global $PAGE;

        set_config('theme', 'kenda');
        $page = new moodle_page();
        $page->set_context(context_course::instance(SITEID));
        $page->set_url(new url('/mod/quiz/attempt.php'));
        $page->set_pagelayout($layout);
        $page->blocks->load_blocks();
        // Parts of the core navigation look at the global page.
        $PAGE = $page;
        return $page;
    }

    /**
     * Returns the data of an exam page for a person.
     *
     * @param \stdClass $user The person.
     * @return array
     */
    private function export(\stdClass $user): array {
        $this->setUser($user);
        $page = $this->create_page('secure');
        return (new exam_page($page, $user))->export_for_template($page->get_renderer('core', null, RENDERER_TARGET_GENERAL));
    }

    /**
     * The bar shows the name and the ID number.
     */
    public function test_person(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user([
            'firstname' => 'Sam',
            'lastname' => 'Student',
            'idnumber' => '2026-0042',
        ]);
        $data = $this->export($user);

        $this->assertTrue($data['hasperson']);
        $this->assertSame('Sam Student', $data['fullname']);
        $this->assertSame('2026-0042', $data['idnumber']);
        $this->assertSame('', $data['languagemenu']);
        $this->assertSame('', $data['logininfo']);
    }

    /**
     * Without an ID number nothing takes its place, least of all the username.
     */
    public function test_username_is_never_shown(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user(['username' => 'secretlogin', 'idnumber' => '']);
        $data = $this->export($user);

        $this->assertSame('', $data['idnumber']);
        $this->assertStringNotContainsString('secretlogin', $data['fullname']);
    }

    /**
     * Guests have no name to show.
     */
    public function test_guest(): void {
        $this->resetAfterTest();
        $data = $this->export(guest_user());

        $this->assertFalse($data['hasperson']);
        $this->assertSame('', $data['fullname']);
    }

    /**
     * The body tells which layout is shown, and inherited layouts only get the general class.
     */
    public function test_body_classes(): void {
        $this->resetAfterTest();
        $expected = [
            'course' => ['kenda', 'kenda-workspace'],
            'secure' => ['kenda', 'kenda-exam'],
            'login' => ['kenda'],
        ];

        foreach ($expected as $layout => $classes) {
            $renderer = $this->create_page($layout)->get_renderer('core', null, RENDERER_TARGET_GENERAL);
            $attributes = $renderer->body_attributes('one two');
            preg_match('/class="([^"]*)"/', $attributes, $matches);
            $found = explode(' ', $matches[1]);

            $this->assertContains('one', $found);
            $this->assertContains('two', $found);
            $kenda = array_filter($found, fn($class) => str_starts_with($class, 'kenda'));
            // The kind of the page does not depend on the layout.
            $this->assertEqualsCanonicalizing([...$classes, 'kenda-pattern-answer'], $kenda, $layout);
        }
    }

    /**
     * A plugin can switch parts of the page off, and one that fails does not get in the way of the exam.
     */
    public function test_options(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $this->redirectHook(build_exam::class, fn() => null);
        $data = $this->export($user);
        $this->assertTrue($data['calmtimer']);
        $this->assertTrue($data['expandcanvas']);

        $this->redirectHook(build_exam::class, fn(build_exam $hook) => $hook->set_config(new exam_config(false, false)));
        $data = $this->export($user);
        $this->assertFalse($data['calmtimer']);
        $this->assertFalse($data['expandcanvas']);

        $this->redirectHook(build_exam::class, function (build_exam $hook): void {
            $hook->set_config(new exam_config(false, false));
            throw new \coding_exception('Broken plugin');
        });
        $data = $this->export($user);
        $this->assertDebuggingCalled();
        $this->assertTrue($data['calmtimer']);
        $this->assertTrue($data['expandcanvas']);
    }

    /**
     * Only exams have the size of the text, and only sizes that the stylesheet knows.
     */
    public function test_text_size(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $get = fn(string $layout) => $this->create_page($layout)
            ->get_renderer('core', null, RENDERER_TARGET_GENERAL)->htmlattributes();

        $this->assertStringEndsWith(' data-kenda-text="100"', $get('secure'));
        set_user_preference(text_size::PREFERENCE, 125);
        $this->assertStringEndsWith(' data-kenda-text="125"', $get('secure'));
        $this->assertStringNotContainsString('data-kenda-text', $get('course'));
        set_user_preference(text_size::PREFERENCE, 999);
        $this->assertStringEndsWith(' data-kenda-text="100"', $get('secure'));
    }

    /**
     * People can change the size for themselves only, and to nothing but the sizes that exist.
     */
    public function test_text_size_preference(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $this->assertTrue(\core_user::can_edit_preference(text_size::PREFERENCE, $user));
        $other = $this->getDataGenerator()->create_user();
        $this->assertFalse(\core_user::can_edit_preference(text_size::PREFERENCE, $other));
        $this->assertEquals(150, \core_user::clean_preference('150', text_size::PREFERENCE));
        $this->assertEquals(100, \core_user::clean_preference('7', text_size::PREFERENCE));
    }
}
