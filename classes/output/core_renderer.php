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

use core\di;
use core\hook\manager;
use core_block\output\block_contents;
use theme_kenda\hook\build_home;
use theme_kenda\hook\build_logo;
use theme_kenda\local\features;
use theme_kenda\local\notice;
use theme_kenda\local\notice_manager;
use theme_kenda\local\page_pattern;
use theme_kenda\local\shell_config;
use theme_kenda\local\sign_in;
use theme_kenda\local\small_blocks;
use theme_kenda\local\student_view;
use theme_kenda\local\studios;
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

    /** @var course_start|null|false The start of a course page, false as long as nobody asked for it. */
    private course_start|null|false $coursestart = false;

    /** @var \core\url|null|false The logo that a plugin has for the page, false as long as nobody asked for it. */
    private \core\url|null|false $logo = false;

    /** @var bool Whether the page starts with the name of the site, so that the heading of Moodle is not needed. */
    private bool $hasfront = false;

    /** @var int Number of blocks in the drawer. */
    private int $blockcount = 0;

    /**
     * Leaves out what Simple view does not show. The layout calls this before anything is rendered.
     */
    public function prepare_page(): void {
        $shell = $this->get_shell();
        if ($shell?->simple) {
            $this->page->set_show_course_index(false);
            if ($shell->hides_tabs()) {
                $this->page->set_secondary_navigation(false);
            }
        }
        if ($shell && page_pattern::get($this->page) === 'form' && studios::is_enabled(studios::FORM)) {
            $this->page->requires->js_call_amd('theme_kenda/form', 'init');
        }
    }

    /**
     * Renders a template. The page of Boost gets the menu of Kenda for the bar at the top.
     *
     * If that fails, it keeps the one that Moodle has made.
     *
     * @param string $templatename Name of the template.
     * @param array|\stdClass $context The data.
     * @return string
     */
    public function render_from_template($templatename, $context) {
        if ($templatename === 'theme_boost/drawers' && is_array($context)) {
            $shell = $this->get_shell();
            try {
                $context['primarymoremenu'] = $shell ? $shell->export_menu($this) : $context['primarymoremenu'];
            } catch (\Throwable $e) {
                $this->report($e);
            }
        }
        return parent::render_from_template($templatename, $context);
    }

    /**
     * Returns the logo for the login page.
     *
     * @param int|null $maxwidth Largest width in pixels, null for any.
     * @param int $maxheight Largest height in pixels.
     * @return \core\url|false
     */
    public function get_logo_url($maxwidth = null, $maxheight = 200) {
        return $this->get_own_logo() ?? parent::get_logo_url($maxwidth, $maxheight);
    }

    /**
     * Returns the logo for the bar at the top.
     *
     * @param int $maxwidth Largest width in pixels.
     * @param int $maxheight Largest height in pixels.
     * @return \core\url|false
     */
    public function get_compact_logo_url($maxwidth = 300, $maxheight = 300) {
        return $this->get_own_logo() ?? parent::get_compact_logo_url($maxwidth, $maxheight);
    }

    /**
     * Returns the logo that a plugin has for the page.
     *
     * @return \core\url|null Null if the page has the one of Moodle.
     */
    private function get_own_logo(): ?\core\url {
        if ($this->logo === false) {
            $this->logo = null;
            if (!during_initial_install()) {
                try {
                    $hook = new build_logo($this->page);
                    di::get(manager::class)->dispatch($hook);
                    $this->logo = $hook->get_url();
                } catch (\Throwable $e) {
                    $this->report($e);
                }
            }
        }
        return $this->logo;
    }

    /**
     * Returns the attributes of the html tag, in exams and in Simple view with the size of the text.
     *
     * @return string
     */
    public function htmlattributes() {
        $attributes = parent::htmlattributes();
        $file = $this->page->theme->layouts[$this->page->pagelayout]['file'] ?? '';
        $hassize = $file === 'exam.php' || $this->get_shell()?->simple;
        return $hassize ? $attributes . ' data-kenda-text="' . text_size::get_current() . '"' : $attributes;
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
        $additionalclasses[] = 'kenda-pattern-' . page_pattern::get($this->page);
        array_push($additionalclasses, ...($this->get_shell()?->get_body_classes() ?? []));
        $file = $this->page->theme->layouts[$this->page->pagelayout]['file'] ?? '';
        if (isset(self::LAYOUT_CLASSES[$file])) {
            $additionalclasses[] = self::LAYOUT_CLASSES[$file];
        }

        if ($file === 'login.php' && door::is_shown()) {
            $additionalclasses[] = 'kenda-door';
        }
        if (!during_initial_install()) {
            array_push($additionalclasses, ...front_page::get_body_classes($this->page));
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
        $button .= $this->render_enhancement($this->render_widgets_button(...), '');
        $button .= $this->render_enhancement($this->render_teacher_buttons(...), '');
        return $button ? \core\output\html_writer::div($html . $button, 'kenda-gps-row') : $html;
    }

    /**
     * Returns the header of the page, followed by the place in the course.
     *
     * @return string
     */
    public function full_header() {
        $front = $this->render_addition(fn() => front_page::is_shown($this->page)
            ? $this->render_from_template('theme_kenda/front_page', (new front_page())->export_for_template($this)) : '');
        $this->hasfront = $front !== '';
        $header = $front . parent::full_header();
        $notice = $this->render_addition($this->render_notices(...)) . $this->render_addition($this->render_student_view(...));
        $notice .= $this->render_enhancement(fn(shell $shell) => $shell->preview
            ? $this->render_from_template('theme_kenda/simple_preview', [
                'url' => (new \core\url('/theme/kenda/simple.php'))->out(false),
                'sesskey' => sesskey(),
            ]) : '', '');
        $notice .= $this->render_enhancement(fn(shell $shell) => $shell->simple
            ? $this->render_from_template('theme_kenda/simple_bar', $shell->export_for_template($this)) : '', '');
        $header .= $this->render_enhancement(fn(shell $shell) => $shell->config->above, '');
        return $notice . $header . $this->render_enhancement(function (shell $shell): string {
            if (!$shell->config->features['courseline']) {
                return '';
            }
            // The start of a course has the line itself, or at least says the next step in larger letters.
            $start = $this->get_course_start($shell);
            if ($start?->has_line()) {
                return '';
            }
            $hasnext = $shell->config->features['coursenext'] && !$start;
            $line = course_line::create($this->page, $hasnext);
            return $line ? $this->render_from_template('theme_kenda/course_line', $line->export_for_template($this)) : '';
        }, '');
    }

    /**
     * Returns the heading of the page. The home page of the site already has one.
     *
     * @param array|null $headerinfo What to show instead of the heading of the page.
     * @param int $headinglevel Level of the heading.
     * @return string
     */
    public function context_header($headerinfo = null, $headinglevel = 1): string {
        return $this->hasfront ? '' : parent::context_header($headerinfo, $headinglevel);
    }

    /**
     * Returns the blocks of a region, and remembers how many there are.
     *
     * @param string $region The region.
     * @param string|string[] $classes Classes for the element around them.
     * @param string $tag The element.
     * @param bool $fakeblocksonly Whether to leave out blocks that people added.
     * @return string
     */
    public function blocks($region, $classes = [], $tag = 'aside', $fakeblocksonly = false) {
        $html = parent::blocks($region, $classes, $tag, $fakeblocksonly);
        if ($region === 'side-pre') {
            $this->blockcount = substr_count($html, 'data-block=');
        }
        return $html;
    }

    /**
     * Returns a block as a card.
     *
     * @param block_contents $bc The block.
     * @param string $region The region that it is in.
     * @return string
     */
    public function block(block_contents $bc, $region) {
        $bc = clone($bc);
        $size = small_blocks::has($bc->attributes['data-block'] ?? '') ? 'small' : 'wide';
        $bc->attributes['class'] = trim(($bc->attributes['class'] ?? '') . " kenda-card kenda-card-{$size}");
        return parent::block($bc, $region);
    }

    /**
     * Returns the button for the drawer with the blocks. Activities have it next to the breadcrumbs.
     *
     * @return string
     */
    private function render_widgets_button(): string {
        if (!$this->blockcount || !$this->page->cm || $this->page->pagelayout !== 'incourse') {
            return '';
        }
        return $this->render_from_template('theme_kenda/widgets_button', ['count' => $this->blockcount]);
    }

    /**
     * Returns what comes before the content: the next step on the dashboard, the start of a course, and the bar of the reader.
     *
     * @param bool $onlyifnotcalledbefore Whether to return it only once.
     * @return string
     */
    public function course_content_header($onlyifnotcalledbefore = false) {
        $home = $this->render_enhancement(function (shell $shell): string {
            $home = home::create($this->page, $shell);
            return $home ? $this->render_from_template('theme_kenda/home', $home->export_for_template($this)) : '';
        }, '');
        $home .= $this->render_enhancement($this->render_overview(...), '');
        $home .= $this->render_enhancement(function (shell $shell): string {
            $tools = course_tools::create($this->page, $shell);
            return $tools ? $this->render_from_template('theme_kenda/course_tools', $tools->export_for_template($this)) : '';
        }, '');
        $home .= $this->render_enhancement(function (): string {
            $new = whats_new::create($this->page);
            return $new ? $this->render_from_template('theme_kenda/whats_new', $new->export_for_template($this)) : '';
        }, '');
        $home .= $this->render_enhancement(function (shell $shell): string {
            $start = $this->get_course_start($shell);
            return $start ? $this->render_from_template('theme_kenda/course_start', $start->export_for_template($this)) : '';
        }, '');
        $home .= $this->render_old_notes();
        return parent::course_content_header($onlyifnotcalledbefore) . $home . $this->render_reader(
            fn(reader $reader) => $this->render_from_template('theme_kenda/reader', $reader->export_for_template($this)),
            '',
        );
    }

    /**
     * Returns what plugins add to the top of the dashboard for people who teach or manage.
     *
     * @param shell $shell The navigation of the page.
     * @return string HTML.
     */
    private function render_overview(shell $shell): string {
        $isdashboard = $this->page->pagelayout === 'mydashboard' && $this->page->pagetype === 'my-index';
        if (
            !$isdashboard || $this->page->user_is_editing() || !features::is_enabled('home')
            || !in_array($shell->get_space(), ['teaching', 'admin'], true)
        ) {
            return '';
        }
        $hook = new build_home($this->page, $shell->get_space());
        di::get(manager::class)->dispatch($hook);
        return $hook->get_html();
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
     * Returns what comes at the end of the content, followed by the links of the site.
     *
     * @param bool $onlyifnotcalledbefore Whether to return it only once.
     * @return string
     */
    public function course_content_footer($onlyifnotcalledbefore = false) {
        $html = parent::course_content_footer($onlyifnotcalledbefore);
        return $html . ($this->is_workspace() ? $this->render_addition($this->render_site_footer(...)) : '');
    }

    /**
     * Returns the login page: notices, the main way to sign in before all others, and the links of the site.
     *
     * The rest of the page is the one of Moodle. Without the main login, all of it is.
     *
     * @param \core_auth\output\login $form The login page.
     * @return string
     */
    public function render_login(\core_auth\output\login $form) {
        $html = $this->render_addition(fn() => $this->render_main_login($form)) ?: parent::render_login($form);
        return $this->render_addition($this->render_notices(...)) . $html . $this->render_addition($this->render_site_footer(...));
    }

    /**
     * Returns the login page with the main way to sign in before all others.
     *
     * @param \core_auth\output\login $form The login page.
     * @return string Empty if the site has not chosen one, or if it is not there any more.
     */
    private function render_main_login(\core_auth\output\login $form): string {
        $data = $form->export_for_template($this);
        $main = sign_in::take_main($data);
        if (!$main) {
            return '';
        }
        // Older versions of Moodle add these after the export, in the method that this one replaces.
        $data->errorformatted ??= $this->error_text($data->error);
        $data->logourl ??= ($this->get_logo_url() ?: null)?->out(false);
        $data->sitename ??= format_string(get_site()->fullname, true, [
            'context' => \context_course::instance(SITEID),
            'escape' => false,
        ]);
        $hasform = !isset($data->showloginform) || $data->showloginform;
        $button = $this->render_from_template('theme_kenda/sign_in', $main + [
            'hasothers' => $hasform || $data->hasidentityproviders || $data->canloginasguest,
        ]);
        $html = $this->render_from_template('core/loginform', $data);
        // Name of the site, messages and errors come first. If a plugin has changed the page, the button is at its start.
        $marker = '~<form\b[^>]*\bid="(login|guestlogin)"|<div class="login-identityproviders"~';
        $found = preg_match($marker, $html, $match, PREG_OFFSET_CAPTURE);
        $place = $found ? $match[0][1] : 0;
        return substr($html, 0, $place) . $button . substr($html, $place);
    }

    /**
     * Returns the notices of the site. They are not shown while somebody works on a quiz.
     *
     * @return string
     */
    private function render_notices(): string {
        if (!features::is_enabled('notices') || in_array($this->page->pagetype, course_line::ATTEMPT_PAGES, true)) {
            return '';
        }
        $notices = (new notice_manager())->get_shown();
        return $notices ? $this->render_from_template('theme_kenda/notices', [
            'notices' => array_map(fn(notice $notice) => $notice->export(), $notices),
            'action' => (new \core\url('/theme/kenda/closenotice.php'))->out(false),
            'sesskey' => sesskey(),
            'returnurl' => $this->page->has_set_url() ? $this->page->url->out_as_local_url(false) : '/',
        ]) : '';
    }

    /**
     * Returns the bar for people who look at a course with another role.
     *
     * @return string
     */
    private function render_student_view(): string {
        $role = features::is_enabled('studentview') ? student_view::get_role_name($this->page->course) : '';
        return $role === '' ? '' : $this->render_from_template('theme_kenda/student_view', [
            'role' => $role,
        ] + $this->export_student_view());
    }

    /**
     * Returns what the forms for looking at a course as a student need.
     *
     * @return array
     */
    private function export_student_view(): array {
        return [
            'url' => (new \core\url('/theme/kenda/studentview.php'))->out(false),
            'sesskey' => sesskey(),
            'courseid' => (int) $this->page->course->id,
            'cmid' => (int) ($this->page->cm->id ?? 0),
        ];
    }

    /**
     * Returns the buttons for people who build a course: see it as a student, and check it.
     *
     * @return string
     */
    private function render_teacher_buttons(): string {
        $courseid = (int) $this->page->course->id;
        $hascheck = course_start::is_course_page($this->page) && features::is_enabled('coursecheck')
            && has_capability('moodle/course:manageactivities', \context_course::instance($courseid));
        $hasview = student_view::has_button($this->page);
        return $hascheck || $hasview ? $this->render_from_template('theme_kenda/teacher_buttons', [
            'studentview' => $hasview,
            'checkurl' => $hascheck ? (new \core\url('/theme/kenda/coursecheck.php', ['id' => $courseid]))->out(false) : '',
        ] + $this->export_student_view()) : '';
    }

    /**
     * Returns the links at the end of the page.
     *
     * @return string
     */
    private function render_site_footer(): string {
        return features::is_enabled('footer')
            ? $this->render_from_template('theme_kenda/site_footer', (new site_footer())->export_for_template($this)) : '';
    }

    /**
     * Renders something that does not need the navigation of Kenda. If something goes wrong, the page is shown without it.
     *
     * @param callable $render Returns the HTML.
     * @return string
     */
    private function render_addition(callable $render): string {
        if (during_initial_install()) {
            return '';
        }
        try {
            return $render();
        } catch (\Throwable $e) {
            debugging("Kenda could not add to this page: {$e->getMessage()}", DEBUG_DEVELOPER, $e->getTrace());
            return '';
        }
    }

    /**
     * Tells whether the page has the standard layout of Kenda.
     *
     * @return bool
     */
    private function is_workspace(): bool {
        return ($this->page->theme->layouts[$this->page->pagelayout]['file'] ?? '') === 'workspace.php';
    }

    /**
     * Returns the message for people who have notes from an earlier version in this browser. A script shows it to them.
     *
     * All guests are the same person, and an administrator is not the one they look as.
     *
     * @return string
     */
    private function render_old_notes(): string {
        global $CFG, $USER;

        $haspage = in_array($this->page->cm?->modname, ['page', 'book', 'resource', 'url'], true)
            && $this->page->pagelayout === 'incourse';
        if (!$haspage || !isloggedin() || isguestuser() || \core\session\manager::is_loggedinas()) {
            return '';
        }
        return $this->render_enhancement(fn() => $this->render_from_template('theme_kenda/old_notes', [
            'site' => $CFG->wwwroot,
            'userid' => (int) $USER->id,
        ]), '');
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
     * Returns the start of a course page.
     *
     * @param shell $shell The navigation around the page.
     * @return course_start|null Null if the page does not have one.
     */
    private function get_course_start(shell $shell): ?course_start {
        if ($this->coursestart === false) {
            // If this fails, it is not tried again.
            $this->coursestart = null;
            $this->coursestart = course_start::create($this->page, $shell);
        }
        return $this->coursestart;
    }

    /**
     * Returns the navigation of Kenda for this page.
     *
     * @return shell|null Null if the page uses the navigation of Boost.
     */
    private function get_shell(): ?shell {
        if ($this->shell === false) {
            $this->shell = null;
            if ($this->is_workspace() && !during_initial_install()) {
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
