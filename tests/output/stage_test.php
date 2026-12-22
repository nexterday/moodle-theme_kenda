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
     * Returns the mode of the view on a page.
     *
     * @param moodle_page $page The page.
     * @return string|null Null if the page has no such view.
     */
    private function get_mode(moodle_page $page): ?string {
        return stage::create($page, shell::create($page))?->mode;
    }

    /**
     * Tools open in the view by themselves, all other activities have a button, unless a setting says otherwise.
     */
    public function test_modes(): void {
        $this->assertSame('auto', $this->get_mode($this->create_page('lti')));
        $this->assertSame('button', $this->get_mode($this->create_page('page')));

        set_config('stagemodes', '{"lti":"off","page":"always"}', 'theme_kenda');
        $this->assertNull($this->get_mode($this->create_page('lti')));
        $this->assertSame('always', $this->get_mode($this->create_page('page')));
    }

    /**
     * A plugin can say which activities open in the view.
     */
    public function test_modes_from_hook(): void {
        $this->redirectHook(build_shell::class, fn(build_shell $hook) => $hook->set_config(
            new shell_config(items: $hook->get_config()->items, stagemodes: ['page' => 'auto']),
        ));

        $this->assertSame('auto', $this->get_mode($this->create_page('page')));
        $this->assertSame('button', $this->get_mode($this->create_page('lti')));
    }

    /**
     * The other tabs of an activity do not open in the view by themselves.
     */
    public function test_other_tabs(): void {
        set_config('stagemodes', '{"quiz":"always"}', 'theme_kenda');
        $this->assertSame('always', $this->get_mode($this->create_page('quiz')));

        $page = $this->create_page('quiz');
        $page->set_url(new url('/mod/quiz/edit.php', ['cmid' => $page->cm->id]));
        $page->set_secondary_active_tab('mod_quiz_edit');
        $this->assertSame('button', $this->get_mode($page));
    }

    /**
     * Exams, reports, course pages and pages that are being edited do not have the view.
     */
    public function test_pages_without(): void {
        global $USER;

        set_config('stagemodes', '{"quiz":"always","page":"always"}', 'theme_kenda');
        $output = $this->create_page('quiz', 'secure')->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $this->assertStringNotContainsString('kenda-stage', $output->standard_top_of_body_html());
        $this->assertStringNotContainsString('kenda-stage', $output->navbar());
        $this->assertNull($this->get_mode($this->create_page('quiz', 'report')));

        $page = $this->create_page('page');
        $USER->editing = 1;
        $this->assertNull($this->get_mode($page));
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
