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

use core\hook\navigation\primary_extend;
use core\url;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\hook\build_shell;
use theme_kenda\local\shell_config;

/**
 * Tests for the focus view.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(stage::class)]
#[CoversClass(core_renderer::class)]
#[CoversClass(shell_config::class)]
final class stage_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
        // The tests are about the theme alone, whatever else is installed.
        $this->redirectHook(build_shell::class, fn() => null);
        $this->redirectHook(primary_extend::class, fn() => null);
        $this->course = $this->getDataGenerator()->create_course(['shortname' => 'BIO & more']);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
    }

    /**
     * Prepares the page of an activity.
     *
     * @param string $module Name of the activity module.
     * @param string $layout The page layout.
     * @return moodle_page
     */
    private function create_page(string $module, string $layout = 'incourse'): moodle_page {
        global $PAGE;

        $record = $this->getDataGenerator()->create_module($module, ['course' => $this->course->id, 'name' => 'Cells & tissue']);
        $page = new moodle_page();
        $page->set_url(new url("/mod/{$module}/view.php", ['id' => $record->cmid]));
        $page->set_cm(get_fast_modinfo($this->course)->get_cm($record->cmid));
        $page->set_pagelayout($layout);
        // Parts of the core navigation look at the global page.
        $PAGE = $page;
        return $page;
    }

    /**
     * Tells whether a page has the view.
     *
     * @param moodle_page $page The page.
     * @return bool
     */
    private function has_view(moodle_page $page): bool {
        return stage::create($page, shell::create($page)) !== null;
    }

    /**
     * All activities have the button, unless the setting takes it away. Nothing opens by itself.
     */
    public function test_setting(): void {
        $this->assertTrue($this->has_view($this->create_page('lti')));
        $this->assertTrue($this->has_view($this->create_page('page')));
        $output = $this->create_page('lti')->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringNotContainsString('kenda-stage', $output->body_attributes());

        set_config('stagemodes', '{"lti":"off","page":"always"}', 'theme_kenda');
        $this->assertFalse($this->has_view($this->create_page('lti')));
        $this->assertTrue($this->has_view($this->create_page('page')));
    }

    /**
     * Exams, reports, course pages and pages that are being edited do not have the view.
     */
    public function test_pages_without(): void {
        global $USER;

        $output = $this->create_page('quiz', 'secure')->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringNotContainsString('kenda-stage', $output->standard_top_of_body_html());
        $this->assertStringNotContainsString('kenda-stage', $output->navbar());
        $this->assertFalse($this->has_view($this->create_page('quiz', 'report')));

        $page = $this->create_page('page');
        $USER->editing = 1;
        $this->assertFalse($this->has_view($page));
    }

    /**
     * The page has the bar and the button, with or without the breadcrumbs of Kenda.
     */
    public function test_output(): void {
        $output = $this->create_page('page')->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $body = $output->standard_top_of_body_html();
        $this->assertStringContainsString('kenda-stage-bar', $body);
        $this->assertStringContainsString('BIO &amp; more', $body);
        $this->assertStringContainsString('Cells &amp; tissue', $body);
        $this->assertStringContainsString('kenda-stage-enter', $output->navbar());

        $this->redirectHook(build_shell::class, fn(build_shell $hook) => $hook->set_config(
            new shell_config(items: $hook->get_config()->items, features: ['breadcrumbs' => false, 'peek' => false]),
        ));
        $output = $this->create_page('page')->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringContainsString('kenda-stage-enter', $output->navbar());
        $this->assertStringNotContainsString('data-cmid', $output->standard_top_of_body_html());
    }
}
