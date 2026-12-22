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

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the modes of the focus view.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(stage_modes::class)]
#[CoversClass(setting_stage_modes::class)]
final class stage_modes_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
    }

    /**
     * Settings win over the modes of a plugin, and every activity without a mode has the button.
     */
    public function test_order(): void {
        $this->assertSame('auto', stage_modes::get('lti'));
        $this->assertSame('button', stage_modes::get('neverheardof'));
        $this->assertSame('button', stage_modes::get('lti', ['quiz' => 'auto']));
        $this->assertSame('button', stage_modes::get('quiz', ['quiz' => 'nonsense']));

        set_config('stagemodes', '{"lti":"off","quiz":"always"}', 'theme_kenda');
        $this->assertSame('off', stage_modes::get('lti'));
        $this->assertSame('always', stage_modes::get('quiz', ['quiz' => 'auto']));
        $this->assertSame('auto', stage_modes::get('scorm'));
    }

    /**
     * A damaged setting is the same as none.
     */
    public function test_damaged_setting(): void {
        foreach (['', '{', '"off"', '{"lti":"maybe"}', '{"lti":["off"]}', '["off"]'] as $value) {
            set_config('stagemodes', $value, 'theme_kenda');
            $this->assertSame([], stage_modes::get_settings(), $value);
        }
    }

    /**
     * The setting only stores what differs from the default, and refuses anything else.
     */
    public function test_setting(): void {
        $this->setAdminUser();
        $setting = new setting_stage_modes();
        unset_config('stagemodes', 'theme_kenda');
        $this->assertNull($setting->get_setting());

        $this->assertSame('', $setting->write_setting($setting->get_defaultsetting()));
        $this->assertSame([], $setting->get_setting());
        $this->assertSame('', $setting->write_setting(['scorm' => 'off', 'lti' => '', 'quiz' => 'nonsense', '"' => 'off']));
        $this->assertSame(['scorm' => 'off'], $setting->get_setting());
        $this->assertNotSame('', $setting->write_setting('off'));

        // Someone may have removed a module for a moment. Its mode only changes if the form has a field for it.
        set_config('stagemodes', '{"removed":"always","scorm":"off"}', 'theme_kenda');
        $setting->write_setting(['scorm' => '']);
        $this->assertSame(['removed' => 'always'], $setting->get_setting());
    }

    /**
     * The form has a list with the current mode for every installed activity.
     */
    public function test_form(): void {
        $this->setAdminUser();
        $html = (new setting_stage_modes())->output_html(['lti' => 'always']);

        $this->assertStringContainsString('name="s_theme_kenda_stagemodes[quiz]"', $html);
        $this->assertSame(1, substr_count($html, '<option value="always" selected>'));
        $count = count(\core_component::get_plugin_list('mod'));
        $this->assertSame($count, substr_count($html, '<select'));
        $this->assertSame($count - 1, substr_count($html, '<option value="" selected>'));
    }
}
