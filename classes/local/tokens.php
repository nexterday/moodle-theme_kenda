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

    /** @var string The font that Moodle has, or the one of the device. */
    public const FONT_DEVICE = 'device';

    /** @var string[] Fonts to choose from. Those with a name come with the theme or the device, never from another site. */
    public const FONTS = [
        self::FONT_DEVICE => '',
        'clear' => '"Atkinson Hyperlegible Next", Verdana, "DejaVu Sans", sans-serif',
        'serif' => 'Charter, "Bitstream Charter", Cambria, Georgia, serif',
    ];

    /** @var float Contrast that WCAG 2.2 AA requires between text and its background. */
    public const TEXT_CONTRAST = 4.5;

    /** @var float Contrast that WCAG 2.2 AA requires between a shape and its background. */
    public const SHAPE_CONTRAST = 3;

    /** @var string Colours that can go into SCSS: hexadecimal, a name, rgb() or hsl(). */
    private const COLOUR_PATTERN = '/^(#[0-9a-f]{3}|#[0-9a-f]{6}|[a-z]{3,20}|(rgb|hsl)a?\([0-9., %]+\))$/i';

    /** @var string Main colour. */
    public readonly string $primary;

    /** @var string Second colour. */
    public readonly string $accent;

    /** @var int Corner radius of large surfaces in pixels. */
    public readonly int $radius;

    /** @var string One of the FONTS. */
    public readonly string $font;

    /**
     * Creates a set of tokens. Values that cannot be used fall back to the default.
     *
     * @param string $primary Main colour.
     * @param string $accent Second colour.
     * @param int $radius Corner radius in pixels.
     * @param string $font One of the FONTS.
     */
    public function __construct(
        string $primary = self::DEFAULT_PRIMARY,
        string $accent = self::DEFAULT_ACCENT,
        int $radius = self::DEFAULT_RADIUS,
        string $font = self::FONT_DEVICE,
    ) {
        $this->primary = self::clean_colour($primary, self::DEFAULT_PRIMARY);
        $this->accent = self::clean_colour($accent, self::DEFAULT_ACCENT);
        $this->radius = $radius >= 0 && $radius <= self::MAX_RADIUS ? $radius : self::DEFAULT_RADIUS;
        $this->font = isset(self::FONTS[$font]) ? $font : self::FONT_DEVICE;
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
            ($settings->font ?? '') ?: $base->font,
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
        if (self::FONTS[$this->font]) {
            $variables['font-family-sans-serif'] = self::FONTS[$this->font];
        }
        // Links in a light colour would be hard to read on white.
        $link = self::get_readable($this->primary);
        if ($link !== $this->primary) {
            $variables['link-color'] = $link;
        }

        $scss = '';
        foreach ($variables as $name => $value) {
            $scss .= "\${$name}: {$value} !default;\n";
        }
        return $scss;
    }

    /**
     * Returns the tokens as a CSS rule for one page, on top of the stylesheet of the site.
     *
     * The rule is more specific than the one in the stylesheet, so it wins. It only sets properties that Kenda uses
     * itself, the content of the page keeps the colours of the site.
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
     * Returns the tokens as CSS rules that change a whole page, with buttons, links and letters of Bootstrap.
     *
     * This is for a look at something that is not in the stylesheet yet. It comes close, but only compiling the stylesheet
     * changes every shade.
     *
     * @return string
     */
    public function get_preview_css(): string {
        $text = self::get_text_colour($this->primary);
        $link = self::get_readable($this->primary);
        $css = $this->get_css() . "html:root{--bs-primary:{$this->primary};" . self::get_rgb_property('primary', $this->primary)
            . "--bs-border-radius:{$this->get_small_radius()}px;--bs-border-radius-lg:{$this->radius}px;}";
        $css .= "html:root:not([data-bs-theme=\"dark\"]){--bs-link-color:{$link};--bs-link-hover-color:{$link};"
            . self::get_rgb_property('link-color', $link) . self::get_rgb_property('link-hover-color', $link) . '}';
        $states = '';
        foreach (['', 'hover-', 'active-', 'disabled-'] as $state) {
            $states .= "--bs-btn-{$state}bg:{$this->primary};--bs-btn-{$state}border-color:{$this->primary};"
                . "--bs-btn-{$state}color:{$text};";
        }
        $css .= "body .btn-primary{{$states}}";
        return self::FONTS[$this->font] ? $css . 'body{font-family:' . self::FONTS[$this->font] . ';}' : $css;
    }

    /**
     * Returns the property of Bootstrap with the parts of a colour.
     *
     * @param string $name Name of the property without the ending.
     * @param string $colour The colour.
     * @return string Empty for anything but a hexadecimal colour.
     */
    private static function get_rgb_property(string $name, string $colour): string {
        $parts = self::get_parts($colour);
        return $parts ? "--bs-{$name}-rgb:" . implode(',', $parts) . ';' : '';
    }

    /**
     * Returns a shade of a colour that is easy to read on white: the colour itself, or a darker one.
     *
     * @param string $colour The colour. Anything but a hexadecimal colour stays as it is.
     * @return string
     */
    public static function get_readable(string $colour): string {
        $parts = self::get_parts($colour);
        if (!$parts) {
            return $colour;
        }
        for ($percent = 100; self::get_contrast($colour, '#ffffff') < self::TEXT_CONTRAST; $percent -= 2) {
            $colour = vsprintf('#%02x%02x%02x', array_map(fn(int $part) => intdiv($part * $percent, 100), $parts));
        }
        return $colour;
    }

    /**
     * Says what is hard to see in a colour for the whole site, and what Kenda does about it.
     *
     * @param string $colour The colour, empty for none.
     * @param bool $istext Whether text has this colour or is on it. Otherwise it is only for shapes.
     * @return string As text, empty if there is nothing to say.
     */
    public static function get_advice(string $colour, bool $istext = true): string {
        if (trim($colour) === '') {
            return '';
        }
        if (!self::get_parts($colour)) {
            return get_string('colourunknown', 'theme_kenda');
        }
        if (self::get_contrast($colour, '#ffffff') >= ($istext ? self::TEXT_CONTRAST : self::SHAPE_CONTRAST)) {
            return '';
        }
        return $istext
            ? get_string('colourlight', 'theme_kenda', self::get_readable($colour))
            : get_string('colourlightshapes', 'theme_kenda');
    }

    /**
     * Returns red, green and blue of a colour.
     *
     * @param string $colour The colour.
     * @return int[] Numbers from 0 to 255, empty for anything but a hexadecimal colour.
     */
    private static function get_parts(string $colour): array {
        if (!preg_match('/^#([0-9a-f]{3}){1,2}$/i', $colour)) {
            return [];
        }
        $digits = ltrim($colour, '#');
        if (strlen($digits) === 3) {
            $digits = preg_replace('/./', '$0$0', $digits);
        }
        return array_map('hexdec', str_split($digits, 2));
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
        $parts = self::get_parts($colour);
        $luminance = 0.0;
        foreach ([0.2126, 0.7152, 0.0722] as $index => $weight) {
            $value = $parts[$index] / 255;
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
