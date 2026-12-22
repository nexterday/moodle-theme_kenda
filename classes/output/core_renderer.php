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

namespace theme_kenda\output;

use theme_kenda\local\shell_config;
use theme_kenda\local\text_size;

/**
 * Core renderer of the theme.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /** @var string[] Body class for each layout file of this theme. */
    private const LAYOUT_CLASSES = [
        'workspace.php' => 'kenda-workspace',
        'exam.php' => 'kenda-exam',
    ];

    /** @var shell|null|false The navigation of Kenda, false as long as nobody asked for it. */
    private shell|null|false $shell = false;

    /** @var stage|null|false The focus view of the page, false as long as nobody asked for it. */
    private stage|null|false $stage = false;

    /** @var reader|null|false The help for reading, false as long as nobody asked for it. */
    private reader|null|false $reader = false;

    /**
     * Returns the attributes of the html tag, in exams with the size of the text.
     *
     * @return string
     */
    public function htmlattributes() {
        $attributes = parent::htmlattributes();
        $file = $this->page->theme->layouts[$this->page->pagelayout]['file'] ?? '';
        return $file === 'exam.php' ? $attributes . ' data-kenda-text="' . text_size::get_current() . '"' : $attributes;
    }

    /**
     * Returns the attributes of the body tag, with classes that tell which Kenda layout is shown.
     *
     * Pages with a layout inherited from Boost only get the general class.
     *
     * @param string|array $additionalclasses Any additional classes to give the body tag.
     * @return string
     */
    public function body_attributes($additionalclasses = []) {
        if (!is_array($additionalclasses)) {
            $additionalclasses = explode(' ', $additionalclasses);
        }

        $additionalclasses[] = 'kenda';
        array_push($additionalclasses, ...($this->get_shell()?->get_body_classes() ?? []));
        $file = $this->page->theme->layouts[$this->page->pagelayout]['file'] ?? '';
        if (isset(self::LAYOUT_CLASSES[$file])) {
            $additionalclasses[] = self::LAYOUT_CLASSES[$file];
        }

        array_push($additionalclasses, ...$this->render_reader(fn(reader $reader) => $reader->get_body_classes(), []));

        return parent::body_attributes($additionalclasses);
    }

    /**
     * Returns the HTML at the top of the body, followed by the navigation of Kenda.
     *
     * @return string
     */
    public function standard_top_of_body_html() {
        $html = parent::standard_top_of_body_html();
        $html .= $this->render_enhancement(
            fn(shell $shell) => $this->render_from_template('theme_kenda/shell', $shell->export_for_template($this)),
            '',
        );
        return $html . $this->render_enhancement(function (shell $shell): string {
            $stage = $this->get_stage($shell);
            return $stage ? $this->render_from_template('theme_kenda/stage', $stage->export_for_template($this)) : '';
        }, '');
    }

    /**
     * Returns the menu in the bar at the top. The variant with a top bar has its entries there.
     *
     * @return string
     */
    public function page_heading_menu() {
        $html = (string) parent::page_heading_menu();
        if ($this->get_shell()?->config->variant !== shell_config::TOP) {
            return $html;
        }
        // Boost has a list around this menu.
        return $html . $this->render_enhancement(
            fn(shell $shell) => \core\output\html_writer::tag(
                'li',
                $this->render_from_template('theme_kenda/shell_top', $shell->export_for_template($this)),
            ),
            '',
        );
    }

    /**
     * Returns what plugins add to the bar at the top, after the button that opens the search.
     *
     * @return string
     */
    public function navbar_plugin_output() {
        $button = $this->render_enhancement(
            fn(shell $shell) => $shell->config->features['commandpalette']
                ? $this->render_from_template('theme_kenda/palette_button', [
                    'url' => (new \core\url('/course/search.php'))->out(false),
                ]) : '',
            '',
        );
        return $button . parent::navbar_plugin_output();
    }

    /**
     * Returns the breadcrumbs, with the button for the focus view.
     *
     * @return string
     */
    public function navbar(): string {
        $html = $this->render_breadcrumbs() ?? parent::navbar();
        $button = $this->render_enhancement(
            fn(shell $shell) => $this->get_stage($shell) ? $this->render_from_template('theme_kenda/stage_button', []) : '',
            '',
        );
        return $button ? \core\output\html_writer::div($html . $button, 'kenda-gps-row') : $html;
    }

    /**
     * Returns what comes before the content, with the bar of the reader.
     *
     * @param bool $onlyifnotcalledbefore Whether to return it only once.
     * @return string
     */
    public function course_content_header($onlyifnotcalledbefore = false) {
        return parent::course_content_header($onlyifnotcalledbefore) . $this->render_reader(
            fn(reader $reader) => $this->render_from_template('theme_kenda/reader', $reader->export_for_template($this)),
            '',
        );
    }

    /**
     * Returns what comes right after the content, in a book the way to the next chapter.
     *
     * @return string
     */
    public function activity_navigation() {
        return $this->render_reader(function (reader $reader): string {
            $end = $reader->export_end($this);
            return $end ? $this->render_from_template('theme_kenda/reader_end', $end) : '';
        }, '') . parent::activity_navigation();
    }

    /**
     * Uses the reader of this page. If something goes wrong, the page is shown without it.
     *
     * @param callable $use Gets the reader.
     * @param mixed $fallback What to return if there is no reader, or if it fails.
     * @return mixed
     */
    private function render_reader(callable $use, mixed $fallback): mixed {
        try {
            if ($this->reader === false) {
                $this->reader = null;
                $this->reader = reader::create($this->page);
            }
            return $this->reader ? $use($this->reader) : $fallback;
        } catch (\Throwable $e) {
            $this->reader = null;
            debugging("Kenda could not show its reader: {$e->getMessage()}", DEBUG_DEVELOPER, $e->getTrace());
            return $fallback;
        }
    }

    /**
     * Returns the breadcrumbs of Kenda.
     *
     * @return string|null Null if the page uses the ones of Boost.
     */
    private function render_breadcrumbs(): ?string {
        if (empty($this->get_shell()?->config->features['breadcrumbs'])) {
            return null;
        }
        return $this->render_enhancement(fn(shell $shell) => $this->render_from_template(
            'theme_kenda/breadcrumbs',
            (new breadcrumbs($this->page, $shell))->export_for_template($this),
        ));
    }

    /**
     * Returns the focus view of this page.
     *
     * @param shell $shell The navigation around the page.
     * @return stage|null Null if the page does not have one.
     */
    private function get_stage(shell $shell): ?stage {
        if ($this->stage === false) {
            // If this fails, it is not tried again for the button.
            $this->stage = null;
            $this->stage = stage::create($this->page, $shell);
        }
        return $this->stage;
    }

    /**
     * Returns the navigation of Kenda for this page.
     *
     * @return shell|null Null if the page uses the navigation of Boost.
     */
    private function get_shell(): ?shell {
        if ($this->shell === false) {
            $this->shell = null;
            $file = $this->page->theme->layouts[$this->page->pagelayout]['file'] ?? '';
            if ($file === 'workspace.php' && !during_initial_install()) {
                try {
                    $this->shell = shell::create($this->page);
                } catch (\Throwable $e) {
                    $this->report($e);
                }
            }
        }
        return $this->shell;
    }

    /**
     * Renders a part of the navigation. If something goes wrong, the page is still shown, without that part.
     *
     * @param callable $render Returns the HTML for a shell.
     * @param string|null $fallback What to return if there is no navigation, or if it cannot be rendered.
     * @return string|null
     */
    private function render_enhancement(callable $render, ?string $fallback = null): ?string {
        $shell = $this->get_shell();
        if (!$shell) {
            return $fallback;
        }
        try {
            return $render($shell);
        } catch (\Throwable $e) {
            $this->report($e);
            return $fallback;
        }
    }

    /**
     * Tells developers what went wrong.
     *
     * @param \Throwable $e The problem.
     */
    private function report(\Throwable $e): void {
        debugging("Kenda could not show its navigation: {$e->getMessage()}", DEBUG_DEVELOPER, $e->getTrace());
    }
}
