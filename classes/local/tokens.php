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

use stdClass;

/**
 * Design tokens of the theme: the few values every colour and corner is derived from.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tokens {
    /** @var string Main colour for buttons, links and active items. */
    public const DEFAULT_PRIMARY = '#2563eb';

    /** @var string Second colour, used sparingly next to the main one. */
    public const DEFAULT_ACCENT = '#7c3aed';

    /** @var int Corner radius of large surfaces in pixels. */
    public const DEFAULT_RADIUS = 16;

    /** @var int[] Corner radius choices in pixels. */
    public const RADIUS_CHOICES = [0, 4, 8, 12, 16, 20];

    /** @var int Largest corner radius in pixels. */
    public const MAX_RADIUS = 32;

    /** @var float Contrast that WCAG 2.2 AA requires between text and its background. */
    public const TEXT_CONTRAST = 4.5;

    /** @var string Colours that can go into SCSS: hexadecimal, a name, rgb() or hsl(). */
    private const COLOUR_PATTERN = '/^(#[0-9a-f]{3}|#[0-9a-f]{6}|[a-z]{3,20}|(rgb|hsl)a?\([0-9., %]+\))$/i';

    /** @var string Main colour. */
    public readonly string $primary;

    /** @var string Second colour. */
    public readonly string $accent;

    /** @var int Corner radius of large surfaces in pixels. */
    public readonly int $radius;

    /**
     * Creates a set of tokens. Values that cannot be used fall back to the default.
     *
     * @param string $primary Main colour.
     * @param string $accent Second colour.
     * @param int $radius Corner radius in pixels.
     */
    public function __construct(
        string $primary = self::DEFAULT_PRIMARY,
        string $accent = self::DEFAULT_ACCENT,
        int $radius = self::DEFAULT_RADIUS,
    ) {
        $this->primary = self::clean_colour($primary, self::DEFAULT_PRIMARY);
        $this->accent = self::clean_colour($accent, self::DEFAULT_ACCENT);
        $this->radius = $radius >= 0 && $radius <= self::MAX_RADIUS ? $radius : self::DEFAULT_RADIUS;
    }

    /**
     * Creates the tokens from the settings of the theme.
     *
     * @param stdClass $settings The theme settings, some of which may be empty or not exist yet.
     * @param self $base The tokens for everything that is not set.
     * @return self
     */
    public static function from_settings(stdClass $settings, self $base = new self()): self {
        $radius = $settings->radius ?? '';

        return new self(
            self::clean_colour((string) ($settings->brandcolor ?? ''), $base->primary),
            self::clean_colour((string) ($settings->accentcolor ?? ''), $base->accent),
            is_numeric($radius) ? (int) $radius : $base->radius,
        );
    }

    /**
     * Returns the radius for small things such as buttons and fields.
     *
     * @return int Pixels.
     */
    public function get_small_radius(): int {
        return (int) round($this->radius * 0.625);
    }

    /**
     * Returns the tokens as SCSS variables, for Kenda and for Bootstrap.
     *
     * @return string
     */
    public function get_scss(): string {
        $small = $this->get_small_radius();
        $variables = [
            'kenda-primary' => $this->primary,
            'kenda-accent' => $this->accent,
            'kenda-radius' => "{$this->radius}px",
            'kenda-radius-sm' => "{$small}px",
            'primary' => $this->primary,
            'border-radius' => "{$small}px",
            'border-radius-lg' => "{$this->radius}px",
            'card-border-radius' => "{$this->radius}px",
        ];

        $scss = '';
        foreach ($variables as $name => $value) {
            $scss .= "\${$name}: {$value} !default;\n";
        }
        return $scss;
    }

    /**
     * Returns the tokens as a CSS rule for one page, on top of the stylesheet of the site.
     *
     * The rule is outside of the cascade layers, so it wins over the tokens in the stylesheet. It only sets properties
     * that Kenda uses itself, the content of the page keeps the colours of the site.
     *
     * @return string
     */
    public function get_css(): string {
        $properties = [
            'primary' => $this->primary,
            'on-primary' => self::get_text_colour($this->primary),
            'primary-soft' => "color-mix(in srgb, {$this->primary} 12%, transparent)",
            'accent' => $this->accent,
            'radius' => "{$this->radius}px",
            'radius-sm' => "{$this->get_small_radius()}px",
        ];

        $css = '';
        foreach ($properties as $name => $value) {
            $css .= "--kenda-{$name}:{$value};";
        }
        return ":root{{$css}}";
    }

    /**
     * Returns the colour for text on a background: white if it is easy to read, otherwise black.
     *
     * @param string $background The background. White is used on anything but a hexadecimal colour.
     * @return string
     */
    public static function get_text_colour(string $background): string {
        if (!preg_match('/^#([0-9a-f]{3}){1,2}$/i', $background)) {
            return '#ffffff';
        }
        return self::get_contrast($background, '#ffffff') >= self::TEXT_CONTRAST ? '#ffffff' : '#000000';
    }

    /**
     * Returns the contrast ratio of two colours as defined by WCAG.
     *
     * @param string $first A hexadecimal colour.
     * @param string $second Another hexadecimal colour.
     * @return float Between 1 and 21.
     */
    public static function get_contrast(string $first, string $second): float {
        $luminances = [self::get_luminance($first), self::get_luminance($second)];
        return (max($luminances) + 0.05) / (min($luminances) + 0.05);
    }

    /**
     * Returns the relative luminance of a colour as defined by WCAG.
     *
     * @param string $colour A hexadecimal colour.
     * @return float Between 0 and 1.
     */
    private static function get_luminance(string $colour): float {
        $digits = ltrim($colour, '#');
        if (strlen($digits) === 3) {
            $digits = preg_replace('/./', '$0$0', $digits);
        }

        $luminance = 0.0;
        foreach ([0.2126, 0.7152, 0.0722] as $index => $weight) {
            $value = hexdec(substr($digits, $index * 2, 2)) / 255;
            $luminance += $weight * ($value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4);
        }
        return $luminance;
    }

    /**
     * Returns the colour if it is one, otherwise the default.
     *
     * @param string $colour The colour to check.
     * @param string $default The colour to use instead.
     * @return string
     */
    private static function clean_colour(string $colour, string $default): string {
        $colour = trim($colour);
        return preg_match(self::COLOUR_PATTERN, $colour) ? $colour : $default;
    }
}
