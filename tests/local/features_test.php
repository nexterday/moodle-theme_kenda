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
use theme_kenda\hook\feature_defaults;

/**
 * Tests for the switches of the features.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(features::class)]
#[CoversClass(feature_defaults::class)]
#[CoversClass(setting_feature::class)]
final class features_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->redirectHook(feature_defaults::class, fn() => null);
    }

    /**
     * Every feature is on the page with the switches once, and has a name and a description.
     */
    public function test_list(): void {
        $this->assertEqualsCanonicalizing(array_keys(features::DEFAULTS), array_merge(...array_values(features::GROUPS)));
        foreach (array_keys(features::DEFAULTS) as $name) {
            $this->assertTrue(get_string_manager()->string_exists($name, 'theme_kenda'), $name);
            $this->assertTrue(get_string_manager()->string_exists("{$name}_desc", 'theme_kenda'), $name);
        }
        $this->assertSame(features::DEFAULTS, features::get_defaults());
    }

    /**
     * The decision of the site counts more than a preset, and a preset more than the list.
     */
    public function test_order(): void {
        $this->assertTrue(features::is_enabled('footer'));
        $this->assertFalse(features::is_enabled('simpleview'));

        $this->redirectHook(feature_defaults::class, function (feature_defaults $hook): void {
            $hook->set_defaults(['footer' => false, 'simpleview' => true, 'other' => true]);
        });
        $this->assertFalse(features::is_enabled('footer'));
        $this->assertTrue(features::is_enabled('simpleview'));
        $this->assertArrayNotHasKey('other', features::get_defaults());

        set_config('footer', '1', 'theme_kenda');
        $this->assertTrue(features::is_enabled('footer'));
        set_config('footer', '', 'theme_kenda');
        $this->assertFalse(features::is_enabled('footer'));
    }

    /**
     * If a plugin fails, the features are as in the list.
     */
    public function test_failure(): void {
        $this->redirectHook(feature_defaults::class, fn() => throw new \coding_exception('Broken'));
        $this->assertTrue(features::is_enabled('footer'));
        $this->assertDebuggingCalled();
    }

    /**
     * The switch only stores what is different from the preset.
     */
    public function test_setting(): void {
        global $CFG;

        require_once("{$CFG->libdir}/adminlib.php");
        unset_config('footer', 'theme_kenda');
        $setting = new setting_feature('footer');
        $this->assertNull($setting->get_setting());
        $this->assertSame('1', $setting->get_defaultsetting());

        $this->assertSame('', $setting->write_setting('1'));
        $this->assertSame('', get_config('theme_kenda', 'footer'));
        $this->assertSame('1', $setting->get_setting());
        $this->assertSame('', $setting->write_setting('0'));
        $this->assertSame('0', get_config('theme_kenda', 'footer'));
        $this->assertSame('0', $setting->get_setting());

        // A preset that has it off as well makes the decision needless.
        $this->redirectHook(feature_defaults::class, fn(feature_defaults $hook) => $hook->set_defaults(['footer' => false]));
        $this->assertSame('0', $setting->get_defaultsetting());
        $setting->write_setting('0');
        $this->assertSame('', get_config('theme_kenda', 'footer'));
        $setting->write_setting('1');
        $this->assertSame('1', get_config('theme_kenda', 'footer'));
    }
}
