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
     * The font is only in the SCSS if it is not the one of Moodle.
     */
    public function test_font(): void {
        $this->assertStringNotContainsString('font-family', (new tokens())->get_scss());
        $tokens = tokens::from_settings((object) ['font' => 'serif']);
        $this->assertStringContainsString('$font-family-sans-serif: Charter,', $tokens->get_scss());
        $this->assertSame('serif', tokens::from_settings((object) ['font' => ''], $tokens)->font);
        $this->assertSame(tokens::FONT_DEVICE, (new tokens(font: 'x; }'))->font);
    }

    /**
     * Links get a darker shade of a colour that is hard to read on white.
     */
    public function test_readable_links(): void {
        $this->assertSame('#123456', tokens::get_readable('#123456'));
        $this->assertSame('teal', tokens::get_readable('teal'));
        $this->assertStringNotContainsString('link-color', (new tokens('#123456'))->get_scss());
        foreach (['#fd0', '#ffffff', '#7dd3fc'] as $colour) {
            $shade = tokens::get_readable($colour);
            $this->assertGreaterThanOrEqual(tokens::TEXT_CONTRAST, tokens::get_contrast($shade, '#ffffff'));
            $this->assertStringContainsString("\$link-color: {$shade} !default;", (new tokens($colour))->get_scss());
        }
    }

    /**
     * For a look at a draft, one page also gets the colours of Bootstrap.
     */
    public function test_preview(): void {
        $css = (new tokens('#fd0', font: 'clear'))->get_preview_css();
        $this->assertStringStartsWith(':root{--kenda-primary:#fd0;', $css);
        $this->assertStringContainsString('--bs-primary-rgb:255,221,0;', $css);
        $this->assertStringContainsString('--bs-btn-color:#000000;', $css);
        $this->assertStringContainsString('body{font-family:"Atkinson Hyperlegible Next"', $css);
        $css = (new tokens('teal'))->get_preview_css();
        $this->assertStringNotContainsString('-rgb:', $css);
        $this->assertStringNotContainsString('font-family', $css);
        $this->assertSame(substr_count($css, '{'), substr_count($css, '}'));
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
     * Empty settings take the value of the preset, the others win over it.
     */
    public function test_base_for_empty_settings(): void {
        $base = new tokens('#0f766e', '#0284c7', 10);

        $tokens = tokens::from_settings((object) ['brandcolor' => '', 'accentcolor' => '', 'radius' => ''], $base);
        $this->assertEquals($base, $tokens);

        $tokens = tokens::from_settings((object) ['brandcolor' => '#123456', 'accentcolor' => 'no colour', 'radius' => '0'], $base);
        $this->assertSame('#123456', $tokens->primary);
        $this->assertSame('#0284c7', $tokens->accent);
        $this->assertSame(0, $tokens->radius);
    }

    /**
     * The rule for one page has every token that depends on the settings.
     */
    public function test_css(): void {
        $this->assertSame(
            ':root{--kenda-primary:#0f766e;--kenda-on-primary:#ffffff;'
                . '--kenda-primary-soft:color-mix(in srgb, #0f766e 12%, transparent);'
                . '--kenda-accent:#0284c7;--kenda-radius:10px;--kenda-radius-sm:6px;}',
            (new tokens('#0f766e', '#0284c7', 10))->get_css(),
        );
    }

    /**
     * Contrast follows the definition of WCAG.
     */
    public function test_contrast(): void {
        $this->assertEqualsWithDelta(21, tokens::get_contrast('#000', '#ffffff'), 0.001);
        $this->assertEqualsWithDelta(1, tokens::get_contrast('#abc', '#aabbcc'), 0.001);
        $this->assertEqualsWithDelta(4.48, tokens::get_contrast('#777777', '#ffffff'), 0.01);

        $this->assertSame('#ffffff', tokens::get_text_colour('#2563eb'));
        $this->assertSame('#000000', tokens::get_text_colour('#fd0'));
        $this->assertSame('#ffffff', tokens::get_text_colour('navy'));
    }

    /**
     * A radius that is out of range falls back to the default.
     */
    public function test_radius(): void {
        $this->assertSame(0, (new tokens(radius: 0))->radius);
        $this->assertSame(0, (new tokens(radius: 0))->get_small_radius());
        $this->assertSame(10, (new tokens(radius: 10))->radius);
        $this->assertSame(tokens::DEFAULT_RADIUS, (new tokens(radius: -1))->radius);
        $this->assertSame(tokens::DEFAULT_RADIUS, (new tokens(radius: 999))->radius);
    }

    /**
     * Colours that are hard to see get a warning, others do not.
     */
    public function test_advice(): void {
        $this->assertSame('', tokens::get_advice(''));
        $this->assertSame('', tokens::get_advice('#1d4ed8'));
        $this->assertStringContainsString(tokens::get_readable('#ffdd00'), tokens::get_advice('#ffdd00'));
        $this->assertStringContainsString('hard to see on white', tokens::get_advice('#ffdd00', false));
        $this->assertSame('', tokens::get_advice('#0d9488', false));
        $this->assertStringContainsString('can only check', tokens::get_advice('teal'));
    }
}
