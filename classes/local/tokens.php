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
        $this->radius = in_array($radius, self::RADIUS_CHOICES, true) ? $radius : self::DEFAULT_RADIUS;
    }

    /**
     * Creates the tokens from the settings of the theme.
     *
     * @param stdClass $settings The theme settings, some of which may not exist yet.
     * @return self
     */
    public static function from_settings(stdClass $settings): self {
        return new self(
            (string) ($settings->brandcolor ?? ''),
            (string) ($settings->accentcolor ?? ''),
            (int) ($settings->radius ?? self::DEFAULT_RADIUS),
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
