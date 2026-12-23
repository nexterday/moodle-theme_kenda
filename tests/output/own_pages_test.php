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

use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the home page of the site and the page around the form for signing in.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(front_page::class)]
#[CoversClass(door::class)]
#[CoversClass(core_renderer::class)]
final class own_pages_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
    }

    /**
     * Returns the renderer of a page.
     *
     * @param string $layout Layout of the page.
     * @param string $type Type of the page.
     * @return core_renderer
     */
    private function get_output(string $layout = 'frontpage', string $type = 'site-index'): core_renderer {
        global $OUTPUT, $PAGE;

        $page = new moodle_page();
        $page->set_url('/');
        $page->set_context(\context_course::instance(SITEID));
        $page->set_pagelayout($layout);
        $page->set_pagetype($type);
        $page->set_heading(get_site()->fullname);
        $PAGE = $page;
        $OUTPUT = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        return $OUTPUT;
    }

    /**
     * Changes the record of the site.
     *
     * @param array $values New values.
     */
    private function update_site(array $values): void {
        global $DB, $SITE;

        $DB->update_record('course', (object) (['id' => SITEID] + $values));
        $SITE = $DB->get_record('course', ['id' => SITEID]);
    }

    /**
     * Visitors see the name of the site once as a heading, what it is about, and the way in.
     */
    public function test_visitor(): void {
        $this->update_site([
            'fullname' => 'River & School',
            'summary' => '<p>All courses</p><script>alert(1)</script>',
            'summaryformat' => FORMAT_HTML,
        ]);
        $output = $this->get_output();
        $html = $output->full_header();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('River &amp; School</h1>', $html);
        $this->assertStringContainsString('<p>All courses</p>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('/login/index.php', $html);
        $this->assertStringContainsString('kenda-front', $output->body_attributes());

        $this->update_site(['summary' => '']);
        $this->assertStringNotContainsString('kenda-front-summary', $this->get_output()->full_header());

        $this->setGuestUser();
        $this->assertStringContainsString('/login/index.php', $this->get_output()->full_header());
    }

    /**
     * People who are signed in get the way to their dashboard, or to their courses if the site has none.
     */
    public function test_way(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $data = (new front_page())->export_for_template($this->get_output());
        $this->assertStringEndsWith('/my/', $data['way']['url']);

        set_config('enabledashboard', 0);
        $data = (new front_page())->export_for_template($this->get_output());
        $this->assertStringEndsWith('/my/courses.php', $data['way']['url']);
    }

    /**
     * Without the feature, on other pages and with a home page of the site's own making, the heading is the one of Moodle.
     */
    public function test_unchanged(): void {
        global $CFG;

        $html = $this->get_output('coursecategory', 'course-index')->full_header();
        $this->assertStringNotContainsString('kenda-front', $html);
        $this->assertStringContainsString('<h1', $html);

        $CFG->customfrontpageinclude = '/somewhere/front.php';
        $this->assertStringNotContainsString('kenda-front', $this->get_output()->full_header());
        unset($CFG->customfrontpageinclude);

        set_config('frontpage', '0', 'theme_kenda');
        $output = $this->get_output();
        $html = $output->full_header();
        $this->assertStringNotContainsString('kenda-front', $html);
        $this->assertStringContainsString('<h1', $html);
        $this->assertStringNotContainsString('kenda-catalogue', $output->body_attributes());
    }

    /**
     * The lists of courses look the same on the home page and in the categories.
     */
    public function test_catalogue(): void {
        $this->assertStringContainsString('kenda-catalogue', $this->get_output()->body_attributes());
        $attributes = $this->get_output('coursecategory', 'course-index')->body_attributes();
        $this->assertStringContainsString('kenda-catalogue', $attributes);
        $this->assertStringNotContainsString('kenda-front', $attributes);
        $this->assertStringNotContainsString('kenda-catalogue', $this->get_output('standard', 'other')->body_attributes());
    }

    /**
     * The sign-in page has the panel, and the class for it, unless the site has switched it off.
     */
    public function test_door(): void {
        global $CFG, $PAGE;

        $output = $this->get_output('login', 'login-index');
        $this->assertStringContainsString('kenda-door', $output->body_attributes());
        $data = (new door($PAGE))->export_for_template($output);
        $this->assertSame(get_site()->fullname, $data['sitename']);
        $this->assertSame('', $data['imageurl']);
        $this->assertSame('', $data['instructions']);

        // Only where Moodle leaves them out of the form.
        $CFG->auth_instructions = 'Ask the <b>office</b><script>alert(1)</script>';
        $data = (new door($PAGE))->export_for_template($output);
        $haspanel = file_exists("{$CFG->dirroot}/theme/boost/templates/core/login_layout.mustache");
        $this->assertSame($haspanel, str_contains($data['instructions'], '<b>office</b>'));
        $this->assertStringNotContainsString('<script', $data['instructions']);

        set_config('signinpage', '0', 'theme_kenda');
        $this->assertFalse(door::is_shown());
        $this->assertStringNotContainsString('kenda-door', $this->get_output('login', 'login-index')->body_attributes());
    }
}
