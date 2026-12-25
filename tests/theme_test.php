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

use core_plugin_manager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use theme_config;
use theme_kenda\hook\site_tokens;
use theme_kenda\local\tokens;

/**
 * Tests for the configuration and the stylesheet of the theme.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(site_tokens::class)]
#[CoversFunction('theme_kenda_get_main_scss_content')]
#[CoversFunction('theme_kenda_get_pre_scss')]
final class theme_test extends \advanced_testcase {
    /**
     * Compiles the stylesheet.
     *
     * @return string
     */
    private function compile(): string {
        return theme_config::load('kenda')->get_css_content_debug('scss', null, null);
    }

    /**
     * Checks that the stylesheet has a rule, without printing all of it on failure.
     *
     * @param string $pattern Regular expression.
     * @param string $css The stylesheet.
     */
    private function assert_css(string $pattern, string $css): void {
        $this->assertSame(1, preg_match($pattern, $css), $pattern);
    }

    /**
     * Checks that something is not in the stylesheet, without printing all of it on failure.
     *
     * @param string $pattern Regular expression.
     * @param string $css The stylesheet.
     */
    private function assert_not_css(string $pattern, string $css): void {
        $this->assertSame(0, preg_match($pattern, $css), $pattern);
    }

    /**
     * Every layout has the regions and options of Boost, only the files differ.
     */
    public function test_layouts_match_boost(): void {
        $kenda = theme_config::load('kenda');
        $boost = theme_config::load('boost');

        $this->assertEqualsCanonicalizing(array_keys($boost->layouts), array_keys($kenda->layouts));
        foreach ($boost->layouts as $name => $layout) {
            $file = match ($layout['file']) {
                'drawers.php' => 'workspace.php',
                'secure.php' => 'exam.php',
                default => $layout['file'],
            };
            $this->assertEquals(['file' => $file] + $layout, $kenda->layouts[$name], $name);
        }
    }

    /**
     * The theme installs without the other plugins of the suite, which depend on it.
     */
    public function test_depends_on_boost_only(): void {
        $plugin = core_plugin_manager::instance()->get_plugin_info('theme_kenda');

        $this->assertSame(['theme_boost'], array_keys($plugin->get_other_required_plugins()));
    }

    /**
     * Moodle looks for this icon in the theme itself, and not in its parents.
     */
    public function test_favicon(): void {
        $this->assertFileExists(theme_config::load('kenda')->resolve_image_location('favicon', 'theme'));
    }

    /**
     * The columns of the dashboard and the line of a course have a limit, or one long name makes them wider than the page.
     */
    public function test_long_names_stay_on_the_page(): void {
        $css = $this->compile();
        foreach (['.kenda-home', '.kenda-home-side', '.kenda-overview', '.kenda-overview-cards', '.kenda-line'] as $selector) {
            $this->assert_css(
                '/(?<![\w-])' . preg_quote($selector, '/') . '\s*\{[^}]*grid-template-columns:\s*minmax\(0,\s*1fr\)/',
                $css,
            );
        }
    }

    /**
     * The bar for reading is not above the bar at the end of the page, which has the level 3 in Boost and comes later.
     */
    public function test_reader_stays_below_the_last_bar(): void {
        $this->assert_css('/\.kenda-reader\s*\{[^}]*z-index:\s*3\b/', $this->compile());
    }

    /**
     * Buttons that look like links have the colour of links in the dark mode, too.
     */
    public function test_buttons_have_the_colour_of_links(): void {
        $css = $this->compile();
        $this->assert_css('/\.kenda-stage-open\s*\{[^}]*color:\s*var\(--bs-link-color\)/', $css);
        // In a dark panel, links have the colour of its text.
        $this->assert_css('/\.kenda-empty \.btn-link\s*\{[^}]*color:\s*inherit/', $css);
    }

    /**
     * The stylesheet compiles, and the rules of Kenda come after those of Boost.
     */
    public function test_stylesheet(): void {
        $this->resetAfterTest();
        $this->redirectHook(site_tokens::class, fn() => null);
        $css = $this->compile();

        $this->assert_css('/--kenda-primary:\s*#2563eb/', $css);
        $this->assert_css('/--kenda-on-primary:\s*(#fff|white)/', $css);
        $this->assert_css('/\.kenda-exam-bar/', $css);
        $this->assert_css('/\.btn-primary/', $css);
        $this->assert_not_css('/\$kenda/', $css);
        $this->assertGreaterThan(strpos($css, '.btn-primary'), strpos($css, '.kenda-exam-bar'));
    }

    /**
     * The settings change the stylesheet, and the SCSS of the administrator has the last word.
     */
    public function test_settings_change_stylesheet(): void {
        $this->resetAfterTest();
        set_config('brandcolor', '#ffdd00', 'theme_kenda');
        set_config('accentcolor', '#123456', 'theme_kenda');
        set_config('radius', 0, 'theme_kenda');
        set_config('font', 'serif', 'theme_kenda');
        set_config('scsspre', '$kenda-radius-sm: 3px;', 'theme_kenda');
        set_config('scss', '.my-own-rule { color: $kenda-accent; }', 'theme_kenda');
        $css = $this->compile();

        $this->assert_css('/--kenda-primary:\s*(#ffdd00|#fd0)/', $css);
        $this->assert_not_css('/--kenda-on-primary:\s*(#fff|white)/', $css);
        $this->assert_css('/--kenda-radius:\s*0px/', $css);
        $this->assert_css('/--kenda-radius-sm:\s*3px/', $css);
        $this->assert_css('/\.my-own-rule\s*{[^}]*color:\s*#123456/', $css);
        $this->assert_css('/--bs-font-sans-serif:\s*Charter/', $css);
        // Yellow links would be hard to read.
        $this->assert_not_css('/--bs-link-color:\s*(#ffdd00|#fd0)/', $css);
    }

    /**
     * Another plugin can provide the tokens, and settings that are filled in win over them.
     */
    public function test_tokens_from_hook(): void {
        $this->resetAfterTest();
        $this->redirectHook(
            site_tokens::class,
            fn(site_tokens $hook) => $hook->set_tokens(new tokens('#0f766e', '#0284c7', 10)),
        );
        set_config('accentcolor', '#123456', 'theme_kenda');
        $css = $this->compile();

        $this->assert_css('/--kenda-primary:\s*#0f766e/', $css);
        $this->assert_css('/--kenda-accent:\s*#123456/', $css);
        $this->assert_css('/--kenda-radius:\s*10px/', $css);
        $this->assert_css('/--bs-primary:\s*#0f766e/', $css);
    }

    /**
     * The font for reading comes from the theme, not from another site, and its licence is there.
     */
    public function test_font(): void {
        global $CFG;

        $this->resetAfterTest();
        $css = theme_config::load('kenda')->get_css_content();
        foreach (['atkinson-hyperlegible-next.woff2', 'atkinson-hyperlegible-next-italic.woff2'] as $file) {
            $this->assertStringStartsWith('wOF2', file_get_contents("{$CFG->dirroot}/theme/kenda/fonts/{$file}"));
            $this->assert_css('~url\([^)]*/theme/font\.php[^)]*/kenda/theme/[^)]*' . preg_quote($file, '~') . '~', $css);
        }
        $this->assertFileExists("{$CFG->dirroot}/theme/kenda/fonts/OFL.txt");
    }

    /**
     * Languages from right to left get the same rules. Moodle parses the stylesheet for them, which not all of CSS survives.
     */
    public function test_right_to_left(): void {
        $this->resetAfterTest();
        $theme = theme_config::load('kenda');
        $theme->set_rtl_mode(true);
        $css = $theme->get_css_content();

        $this->assert_not_css('/@layer/', $css);
        $this->assert_css('/--kenda-primary:\s*#2563eb/', $css);
        $this->assert_css('/\.kenda-shell \.primary-navigation\s*{\s*display:\s*none/', $css);
        $this->assert_css('/\.kenda-item\[aria-current\][^{]*{\s*background-color:\s*var\(--kenda-primary-soft\)/', $css);
        $this->assert_css('/:has\(\.kenda-show-all\)/', $css);
        $this->assert_css('/\.kenda-exam-bar\s*{\s*position:\s*fixed/', $css);
        $this->assert_css('/\.kenda-exam-panel:popover-open\s*{\s*position:\s*fixed/', $css);
        $this->assert_css('/\[data-kenda-text="?125"?\]\s*{\s*font-size:\s*125%/', $css);
    }

    /**
     * Every Kenda rule has a class of Kenda, or the attribute for the size of the text in exams.
     */
    public function test_rules_have_a_class_of_kenda(): void {
        $this->resetAfterTest();
        $css = $this->compile();
        // Boost adds rules for the settings after those of the files.
        $start = strpos($css, ':where(:root)');
        $css = substr($css, $start, strpos($css, '}', strrpos($css, '.kenda-')) - $start);
        $css = preg_replace('~/\*.*?\*/~s', '', $css);
        // Steps of an animation have no selector. Its name is what must not clash with others.
        $css = preg_replace('/@keyframes kenda-[\w-]+\s*{(\s*[\d.%a-z, ]+{[^{}]*})*\s*}/', '', $css);
        $this->assertStringNotContainsString('@keyframes', $css);
        preg_match_all('/[^{};]+(?={)/', $css, $matches);
        $selectors = array_filter(array_map('trim', $matches[0]), fn(string $selector) => $selector[0] !== '@');

        $this->assertGreaterThan(50, count($selectors));
        foreach (array_diff($selectors, [':where(:root)']) as $selector) {
            foreach (explode(',', $selector) as $part) {
                $this->assertMatchesRegularExpression('/\.kenda-|\[data-kenda-text/', $part);
            }
        }
    }

    /**
     * Kenda rules only address their own elements, never the content of a page or a plugin.
     */
    public function test_rules_stay_out_of_the_content(): void {
        global $CFG;

        foreach (glob("{$CFG->dirroot}/theme/kenda/scss/*.scss") as $file) {
            $scss = preg_replace('~//.*$~m', '', file_get_contents($file));
            $this->assertDoesNotMatchRegularExpression('/#region-main|\.que\b|\biframe\b|\bcanvas\b/', $scss, $file);
            $this->assertDoesNotMatchRegularExpression('/^\s*(transform|zoom|filter)\s*:/m', $scss, $file);
        }
    }

    /**
     * No rule changes how the elements around the content are drawn. Drawing tools would get wrong coordinates, and a
     * window that a plugin fixes to the screen would be caught in the page.
     */
    public function test_rules_keep_the_coordinates_of_the_content(): void {
        $this->resetAfterTest();
        $css = $this->compile();
        $css = preg_replace('~/\*.*?\*/~s', '', substr($css, strpos($css, ':where(:root)')));
        preg_match_all('/([^{};]+){([^{}]*)}/', $css, $rules, PREG_SET_ORDER);
        $harmful = '/(^|;)\s*(transform|translate|rotate|scale|zoom|filter|backdrop-filter|perspective|contain|container'
            . '|container-type|content-visibility|will-change|clip-path|mask)\s*:/';

        $checked = 0;
        foreach ($rules as [, $selectors, $properties]) {
            foreach (explode(',', $selectors) as $selector) {
                $parts = preg_split('/[\s>+~]+/', trim($selector));
                // The elements of Kenda are never around the content.
                if (!str_contains($selector, '.kenda-') || str_contains(end($parts), '.kenda-') && count($parts) > 1) {
                    continue;
                }
                $around = '/\.kenda-(shell|stage|workspace|exam)(-rail|-top|-main|-calm)?(?![\w-])/';
                $isbody = (bool) preg_match($around, end($parts));
                if (str_contains(end($parts), '.kenda-') && !$isbody) {
                    continue;
                }
                $checked++;
                $this->assertDoesNotMatchRegularExpression($harmful, $properties, $selector);
            }
        }
        $this->assertGreaterThan(10, $checked);
    }
}
