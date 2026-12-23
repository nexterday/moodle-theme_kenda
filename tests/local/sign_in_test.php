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

use core_auth\output\login;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\output\core_renderer;

/**
 * Tests for the login page.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(sign_in::class)]
#[CoversClass(core_renderer::class)]
final class sign_in_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
        set_config('footer', '0', 'theme_kenda');
    }

    /**
     * Returns the login page.
     *
     * @param string[] $names Names of the logins of other systems.
     * @return string
     */
    private function render(array $names): string {
        global $OUTPUT, $PAGE;

        $page = new moodle_page();
        $page->set_url('/login/index.php');
        $page->set_context(\context_system::instance());
        $page->set_pagelayout('login');
        $PAGE = $page;
        $OUTPUT = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $form = new login(get_enabled_auth_plugins(true), 'sam');
        $form->identityproviders = array_map(fn(string $name) => [
            'name' => $name, 'url' => "https://example.com/{$name}", 'iconurl' => '',
        ], $names);
        return $OUTPUT->render_login($form);
    }

    /**
     * The page is the one of Moodle, until the site has chosen a login that is there.
     */
    public function test_unchanged(): void {
        $html = $this->render(['School']);
        $this->assertStringNotContainsString('kenda-', $html);
        $this->assertStringContainsString('https://example.com/School', $html);

        set_config('signinmain', 'Gone', 'theme_kenda');
        $this->assertStringNotContainsString('kenda-', $this->render(['School']));

        set_config('signinmain', 'School', 'theme_kenda');
        set_config('signin', '0', 'theme_kenda');
        $this->assertStringNotContainsString('kenda-', $this->render(['School']));
    }

    /**
     * The main login comes before the form, and is not in the list below a second time.
     */
    public function test_main(): void {
        set_config('signinmain', 'School', 'theme_kenda');
        $html = $this->render(['Other', 'School']);
        $this->assertSame(1, substr_count($html, 'https://example.com/School'));
        $this->assertStringContainsString('Sign in with School', $html);
        $main = strpos($html, 'kenda-signin-main');
        $this->assertLessThan(strpos($html, 'name="password"'), $main);
        $this->assertLessThan(strpos($html, 'https://example.com/Other'), $main);
        $this->assertStringContainsString('Other ways to sign in', $html);
        // The rest is whole.
        $this->assertStringContainsString('name="logintoken"', $html);
        $this->assertStringContainsString('value="sam"', $html);
    }

    /**
     * The name and the logo of the site stay on the page when another login comes first.
     */
    public function test_site_identity(): void {
        set_config('signinmain', 'School', 'theme_kenda');
        $html = $this->render(['School']);
        $this->assertStringContainsString('Log in to ' . get_site()->fullname, $html);
        $this->assertStringNotContainsString('id="loginlogo"', $html);

        set_config('logo', '/logo.png', 'core_admin');
        $html = $this->render(['School']);
        $this->assertStringContainsString('id="loginlogo"', $html);
        $this->assertStringContainsString('logo.png', $html);
        $this->assertStringContainsString('kenda-signin-main', $html);
    }

    /**
     * The setting offers the logins that there are, and keeps one that is gone.
     */
    public function test_choices(): void {
        $this->assertSame(['' => 'Name and password, as in Moodle'], sign_in::get_choices());
        set_config('signinmain', 'Old', 'theme_kenda');
        $this->assertSame('Old (not available now)', sign_in::get_choices()['Old']);
    }

    /**
     * Notices for visitors are on the page.
     */
    public function test_notices(): void {
        (new notice_manager())->save(new notice(0, 'Internal'));
        $this->assertStringNotContainsString('Internal', $this->render([]));
        (new notice_manager())->save(new notice(0, 'Repair on Friday', visitors: true));
        $html = $this->render([]);
        $this->assertStringContainsString('Repair on Friday', $html);
        $this->assertStringNotContainsString('Internal', $html);
        set_config('notices', '0', 'theme_kenda');
        $this->assertStringNotContainsString('Repair on Friday', $this->render([]));
    }
}
