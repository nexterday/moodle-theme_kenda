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
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the design tokens.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(tokens::class)]
final class tokens_test extends \basic_testcase {
    /**
     * Without settings, for example during the installation, the defaults are used.
     */
    public function test_defaults(): void {
        $tokens = tokens::from_settings((object) []);

        $this->assertSame(tokens::DEFAULT_PRIMARY, $tokens->primary);
        $this->assertSame(tokens::DEFAULT_ACCENT, $tokens->accent);
        $this->assertSame(tokens::DEFAULT_RADIUS, $tokens->radius);
        $this->assertSame(10, $tokens->get_small_radius());
    }

    /**
     * The settings end up in the SCSS, always as defaults so that the SCSS of the administrator wins.
     */
    public function test_settings_become_scss_defaults(): void {
        $tokens = tokens::from_settings((object) ['brandcolor' => '#0d9488', 'accentcolor' => 'teal', 'radius' => '8']);
        $scss = $tokens->get_scss();

        $this->assertStringContainsString("\$primary: #0d9488 !default;\n", $scss);
        $this->assertStringContainsString("\$kenda-primary: #0d9488 !default;\n", $scss);
        $this->assertStringContainsString("\$kenda-accent: teal !default;\n", $scss);
        $this->assertStringContainsString("\$border-radius: 5px !default;\n", $scss);
        $this->assertStringContainsString("\$border-radius-lg: 8px !default;\n", $scss);
        $this->assertSame(substr_count($scss, "\n"), substr_count($scss, ' !default;'));
    }

    /**
     * Only colours are accepted as colours.
     *
     * @param string $colour The colour from the settings.
     * @param string $expected The colour that is used.
     */
    #[DataProvider('colour_provider')]
    public function test_colours(string $colour, string $expected): void {
        $this->assertSame($expected, (new tokens($colour))->primary);
    }

    /**
     * Colours for test_colours().
     *
     * @return array
     */
    public static function colour_provider(): array {
        return [
            'short' => ['#abc', '#abc'],
            'long' => ['#A1B2C3', '#A1B2C3'],
            'spaces around' => [' #abc ', '#abc'],
            'name' => ['navy', 'navy'],
            'rgb' => ['rgb(1, 2, 3)', 'rgb(1, 2, 3)'],
            'hsla' => ['hsla(210, 50%, 40%, 0.5)', 'hsla(210, 50%, 40%, 0.5)'],
            'empty' => ['', tokens::DEFAULT_PRIMARY],
            'wrong length' => ['#abcd1', tokens::DEFAULT_PRIMARY],
            'more SCSS' => ['red; } body { display: none', tokens::DEFAULT_PRIMARY],
            'function call' => ['url(https://example.com)', tokens::DEFAULT_PRIMARY],
        ];
    }

    /**
     * A radius that is not offered falls back to the default.
     */
    public function test_radius(): void {
        $this->assertSame(0, (new tokens(radius: 0))->radius);
        $this->assertSame(0, (new tokens(radius: 0))->get_small_radius());
        $this->assertSame(tokens::DEFAULT_RADIUS, (new tokens(radius: 999))->radius);
    }
}
