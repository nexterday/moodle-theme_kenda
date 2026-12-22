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
final class exam_page_test extends \advanced_testcase {
    /**
     * Prepares a page with this theme.
     *
     * @param string $layout The page layout.
     * @return moodle_page
     */
    private function create_page(string $layout): moodle_page {
        set_config('theme', 'kenda');
        $page = new moodle_page();
        $page->set_context(context_course::instance(SITEID));
        $page->set_url(new url('/mod/quiz/attempt.php'));
        $page->set_pagelayout($layout);
        $page->blocks->load_blocks();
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
            $this->assertEqualsCanonicalizing($classes, $kenda, $layout);
        }
    }
}
