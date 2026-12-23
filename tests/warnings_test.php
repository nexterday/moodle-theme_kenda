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

namespace theme_kenda;

use core\check\result;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\check\companion;
use theme_kenda\check\raw_scss;
use theme_kenda\local\setting_scss;
use theme_kenda\output\warning;

/**
 * Tests for the warnings of the theme: they show for the choice that needs one, and not for the others.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(warning::class)]
#[CoversClass(setting_scss::class)]
#[CoversClass(raw_scss::class)]
#[CoversClass(companion::class)]
final class warnings_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->libdir . '/adminlib.php');
    }

    /**
     * The level is in the text, not only in the colour.
     */
    public function test_levels(): void {
        foreach (['Note:', 'Warning:', 'Danger:'] as $index => $title) {
            $level = [warning::NOTE, warning::WARNING, warning::DANGER][$index];
            $this->assertStringContainsString("<strong>{$title}</strong> Text", warning::render($level, 'Text'));
        }
    }

    /**
     * SCSS from the form needs the tick. Scripts and an empty value do not.
     */
    public function test_scss(): void {
        $setting = new setting_scss('theme_kenda/scss', 'Raw SCSS', '', '', PARAM_RAW);
        $this->assertSame('', $setting->write_setting('a { color: red; }'));

        $name = 's_theme_kenda_scss';
        $_POST = [$name => 'b { color: red; }'];
        $this->assertStringContainsString('not saved', $setting->write_setting($_POST[$name]));
        $this->assertSame('a { color: red; }', get_config('theme_kenda', 'scss'));
        $this->assertSame('', $setting->write_setting("a { color: red; }\r\n"));

        $_POST["{$name}_confirm"] = 1;
        $this->assertSame('', $setting->write_setting($_POST[$name]));
        $this->assertSame('b { color: red; }', get_config('theme_kenda', 'scss'));

        $_POST = [$name => ''];
        $this->assertSame('', $setting->write_setting(''));
        $this->assertSame('', get_config('theme_kenda', 'scss'));
        $_POST = [];
        $this->assertStringContainsString('Danger:', $setting->output_html(''));
    }

    /**
     * The status report knows both checks, and they notice what they are for.
     */
    public function test_checks(): void {
        global $CFG;

        require_once($CFG->dirroot . '/theme/kenda/lib.php');
        $this->assertCount(2, theme_kenda_status_checks());

        $this->assertSame(result::OK, (new raw_scss())->get_result()->get_status());
        set_config('scsspre', '$primary: red;', 'theme_kenda');
        $this->assertSame(result::INFO, (new raw_scss())->get_result()->get_status());

        foreach ([[companion::VERSION, result::OK], [companion::VERSION - 1, result::WARNING], [null, result::NA]] as $case) {
            set_config('version', $case[0], 'local_kenda');
            $this->assertSame($case[1], (new companion())->get_result()->get_status());
        }
    }
}
