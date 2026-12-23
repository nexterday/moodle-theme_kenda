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

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use moodle_page;
use moodle_url;
use theme_kenda\local\course_list;
use theme_kenda\local\shell_builder;
use theme_kenda\local\shell_config;
use theme_kenda\local\shell_item;
use theme_kenda\local\simple_view;
use theme_kenda\local\spaces;
use theme_kenda\local\text_size;

/**
 * The navigation around a page.
 *
 * Whatever Moodle or a plugin has in the main menu and is not in the space that is shown goes to the list "More". The custom
 * menu of the site is in the bar at the top, and in a small window in that list as well.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shell implements renderable, templatable {
    /** @var int Number of entries of the main menu that visitors see next to "More". */
    private const VISITOR_ITEMS = 4;

    /** @var int Number of entries in the bar at the top, next to "More". */
    private const TOP_ITEMS = 4;

    /** @var shell_config What the navigation looks like and what is in it. */
    public readonly shell_config $config;

    /** @var bool Whether this is Simple view. */
    public readonly bool $simple;

    /** @var bool Whether this is a preview of Simple view. */
    public readonly bool $preview;

    /** @var string[] The spaces that are offered. */
    private readonly array $spaces;

    /** @var string The space that is shown, empty for visitors. */
    private readonly string $space;

    /** @var shell_item[] The entries of the space. */
    private readonly array $items;

    /** @var shell_item[] Everything else. */
    private readonly array $more;

    /** @var shell_item[] The entries of the bar at the top as a simple list. */
    private readonly array $menu;

    /** @var moodle_url|null The page that a plugin put in the place of the dashboard. */
    private readonly ?moodle_url $dashboard;

    /**
     * Prepares the navigation.
     *
     * @param moodle_page $page The page.
     * @param shell_config $config What the navigation looks like and what is in it.
     * @param spaces $spaces The spaces.
     */
    public function __construct(
        /** @var moodle_page The page. */
        private readonly moodle_page $page,
        shell_config $config,
        spaces $spaces = new spaces(),
    ) {
        $this->spaces = $spaces->get_available($page, $config->spaces);
        $this->simple = simple_view::is_active($page, $config, $this->spaces);
        $this->preview = $this->simple && simple_view::is_preview($config, $this->spaces);
        $this->config = $this->simple ? $config->for_simple_view() : $config;
        // Simple view is about learning, also in the preview of somebody who teaches.
        $this->space = $this->simple ? 'learning' : ($this->spaces ? $spaces->get_current($this->spaces) : '');

        $primary = new primary_menu($page);
        $main = $primary->get_items();
        $header = $primary->get_header_items($page->get_renderer('core'), $this->config->menu);
        $this->dashboard = $this->find_replaced_dashboard($main);
        $items = $this->get_space_items($this->space);
        if (!$items) {
            // Visitors, and spaces without entries of their own.
            $items = array_slice($main, 0, self::VISITOR_ITEMS);
        }
        $header = array_values(array_filter($header, fn(shell_item $item) => !$this->contains($items, $item)));
        $more = array_values(array_filter($main, fn(shell_item $item) => !$this->contains([...$items, ...$header], $item)));
        // The few places of Simple view come first, and nothing gets lost.
        $this->items = $this->simple ? $this->get_simple_items() : $items;
        $this->more = $this->simple ? array_values(array_filter(
            [...$items, ...$this->get_course_items(), ...$header, ...$more],
            fn(shell_item $item) => !$this->contains($this->items, $item),
        )) : $more;
        $this->menu = $this->simple ? [] : $header;
    }

    /**
     * Creates the navigation of a page.
     *
     * @param moodle_page $page The page.
     * @return self|null Null if there is nothing to choose from, such as for visitors of a closed site.
     */
    public static function create(moodle_page $page): ?self {
        $shell = new self($page, (new shell_builder())->build($page));
        $count = count($shell->items) + count($shell->more);
        return $count && $count + count($shell->menu) > 1 ? $shell : null;
    }

    /**
     * Returns the space that is shown.
     *
     * @return string Empty for visitors.
     */
    public function get_space(): string {
        return $this->space;
    }

    /**
     * Returns the spaces that are offered.
     *
     * @return string[]
     */
    public function get_spaces(): array {
        return $this->spaces;
    }

    /**
     * Returns the page where a space starts.
     *
     * @param string $space The space.
     * @return moodle_url
     */
    public function get_start_url(string $space): moodle_url {
        foreach ($this->get_space_items($space) as $item) {
            if ($item->url) {
                return $item->url;
            }
        }
        return new moodle_url('/');
    }

    /**
     * Returns the classes for the body of the page.
     *
     * @return string[]
     */
    public function get_body_classes(): array {
        $classes = ['kenda-shell', $this->config->variant === shell_config::TOP ? 'kenda-shell-top' : 'kenda-shell-rail'];
        if ($this->menu) {
            $classes[] = 'kenda-has-menu';
        }
        return $this->simple ? [...$classes, 'kenda-simple'] : $classes;
    }

    /**
     * Returns the data for the menu in the bar at the top.
     *
     * @param renderer_base $output The renderer.
     * @return array Empty if there is none.
     */
    public function export_menu(renderer_base $output): array {
        return $this->menu ? (new primary_menu($this->page))->export_header($output, $this->config->menu) : [];
    }

    /**
     * Tells whether the person can look at Simple view in a preview.
     *
     * @return bool
     */
    public function can_preview(): bool {
        return simple_view::can_preview($this->config, $this->spaces);
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $current = $this->find_current();
        $items = [];
        foreach ($this->items as $index => $item) {
            $items[] = $item->export($output, $current[$item->id] ?? '') + ['intop' => $index < self::TOP_ITEMS];
        }
        $export = fn(shell_item $item) => $item->export($output, $current[$item->id] ?? '');
        $istop = $this->config->variant === shell_config::TOP;

        return [
            'rail' => !$istop,
            'items' => $items,
            'pins' => array_map($export, $this->config->pins),
            'haspins' => (bool) $this->config->pins,
            'tools' => array_map($export, $this->config->tools),
            'hastools' => (bool) $this->config->tools,
            'menu' => array_map($export, $this->menu),
            'hasmenu' => (bool) $this->menu,
            'newtabs' => $this->get_new_tabs(),
            'more' => array_map($export, $this->more),
            'hasmore' => (bool) $this->more,
            'spaces' => $this->export_spaces($output),
            'hasspaces' => count($this->spaces) > 1 && !$this->simple,
            'simple' => $this->simple,
            'sizes' => array_map(fn(int $size) => [
                'value' => $size,
                'checked' => $size === text_size::get_current(),
            ], $this->simple ? text_size::SIZES : []),
            'previewurl' => $this->can_preview() && !$this->simple
                ? (new moodle_url('/theme/kenda/simple.php'))->out(false) : '',
            'spaceurl' => (new moodle_url('/theme/kenda/space.php'))->out(false),
            'sesskey' => sesskey(),
            'coursestitle' => $this->config->terms['courses'],
            'coursesurl' => course_list::get_url()->out(false),
            'teaching' => $this->space === 'teaching',
            'peek' => $this->config->features['peek'],
            'palette' => $this->config->features['commandpalette'],
            'searchurl' => (new moodle_url('/course/search.php'))->out(false),
            'search' => isloggedin(),
            'courseid' => (int) $this->page->course->id === (int) SITEID ? 0 : (int) $this->page->course->id,
            'cmid' => (int) ($this->page->cm->id ?? 0),
            'contextid' => \context_system::instance()->id,
        ];
    }

    /**
     * Returns the addresses in the bar at the top that open in a new tab. The list "More" cannot tell, because it leaves out
     * what the navigation has already.
     *
     * @return string[]
     */
    private function get_new_tabs(): array {
        $links = array_merge(...array_map(fn(shell_item $item) => [$item, ...$item->children], $this->config->menu));
        $links = array_filter($links, fn(shell_item $item) => $item->newtab && $item->url);
        return $this->menu ? array_values(array_map(fn(shell_item $item) => $item->url->out(false), $links)) : [];
    }

    /**
     * Returns the few places of Simple view.
     *
     * @return shell_item[]
     */
    private function get_simple_items(): array {
        $course = $this->page->course;
        $address = $this->page->has_set_url() ? new moodle_url($this->page->url) : new moodle_url('/');
        $address->remove_params('sesskey');
        $title = $this->page->cm?->get_formatted_name() ?? ($this->page->heading ?: $this->page->title);
        return [
            new shell_item('home', get_string('home'), $this->get_start_url('learning'), 'i/home'),
            new shell_item('text', get_string('textsize', 'theme_kenda'), null, 'e/styleparagraph', false, [
                'data-kenda-panel' => 'text',
            ]),
            new shell_item('help', get_string('gethelp', 'theme_kenda'), null, 'e/help', false, [
                'data-kenda-panel' => 'help',
                'data-contextid' => (string) ((int) $course->id === (int) SITEID
                    ? \context_system::instance()->id : \context_course::instance($course->id)->id),
                'data-title' => html_entity_decode(strip_tags((string) $title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'data-address' => $address->out(false),
            ]),
        ];
    }

    /**
     * Returns the tabs of a course, which Simple view does not show above the page.
     *
     * @return shell_item[]
     */
    private function get_course_items(): array {
        if (!$this->hides_tabs()) {
            return [];
        }
        $items = [];
        foreach ($this->page->secondarynav->children as $node) {
            $action = $node->action instanceof \core\output\action_link ? $node->action->url : $node->action;
            if ($node->display && $action instanceof moodle_url) {
                $items[] = new shell_item("course{$node->key}", $node->get_content(), $action);
            }
        }
        return $items;
    }

    /**
     * Tells whether the tabs of the page are in the list "More". Those of activities stay where they are.
     *
     * @return bool
     */
    public function hides_tabs(): bool {
        return $this->simple && !$this->page->cm && (int) $this->page->course->id !== (int) SITEID
            && $this->page->has_secondary_navigation() && $this->page->secondarynav;
    }

    /**
     * Returns the entries of a space that can be used on this site.
     *
     * @param string $space The space.
     * @return shell_item[]
     */
    private function get_space_items(string $space): array {
        $items = [];
        foreach ($this->config->items[$space] ?? [] as $item) {
            if ($this->dashboard && $item->url?->compare(new moodle_url('/my/'), URL_MATCH_EXACT)) {
                $item = new shell_item($item->id, $item->label, $this->dashboard, $item->icon);
            }
            if ($item->is_available()) {
                $items[] = $item;
            }
        }
        return $items;
    }

    /**
     * Finds the page that a plugin put in the place of the dashboard in the main menu.
     *
     * @param shell_item[] $menu The main menu.
     * @return moodle_url|null Null if the dashboard is still there.
     */
    private function find_replaced_dashboard(array $menu): ?moodle_url {
        $label = get_string('myhome');
        $dashboard = new shell_item('dashboard', $label, new moodle_url('/my/'));
        $new = array_filter($menu, fn(shell_item $item) => $item->label === $label);
        return $new && !$this->contains($menu, $dashboard) ? reset($new)->url : null;
    }

    /**
     * Returns the data of the spaces.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    private function export_spaces(renderer_base $output): array {
        return array_map(fn(string $space) => [
            'name' => $space,
            'label' => get_string("space_{$space}", 'theme_kenda'),
            'icon' => $output->pix_icon(spaces::ICONS[$space], ''),
            'current' => $space === $this->space,
        ], $this->spaces);
    }

    /**
     * Finds the entry that belongs to the page.
     *
     * @return string[] The value for aria-current by the name of the entry, at most one.
     */
    private function find_current(): array {
        $all = [...$this->items, ...$this->config->tools, ...$this->config->pins, ...$this->menu, ...$this->more];
        if ($this->page->has_set_url()) {
            foreach ($all as $item) {
                if ($item->leads_to($this->page->url)) {
                    return [$item->id => 'page'];
                }
            }
        }

        foreach ($this->items as $item) {
            if ($this->is_area($item)) {
                return [$item->id => 'true'];
            }
        }
        return [];
    }

    /**
     * Tells whether the page belongs to the part of the site that an entry stands for.
     *
     * @param shell_item $item The entry.
     * @return bool
     */
    private function is_area(shell_item $item): bool {
        if ((int) $this->page->course->id !== (int) SITEID) {
            return $item->drawer;
        }
        return $this->page->pagelayout === 'admin' && $item->id === 'siteadmin';
    }

    /**
     * Tells whether a list has an entry with the same address.
     *
     * @param shell_item[] $items The list.
     * @param shell_item $wanted The entry.
     * @return bool
     */
    private function contains(array $items, shell_item $wanted): bool {
        foreach ($items as $item) {
            if ($item->url && $wanted->url && $item->url->compare($wanted->url, URL_MATCH_EXACT)) {
                return true;
            }
        }
        return false;
    }
}
