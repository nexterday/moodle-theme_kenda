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
use theme_kenda\local\spaces;

/**
 * The navigation around a page.
 *
 * Whatever Moodle or a plugin has in the main menu and is not in the space that is shown goes to the list "More".
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shell implements renderable, templatable {
    /** @var int Number of entries in the bar at the bottom of small screens, next to "More". */
    private const BAR_ITEMS = 4;

    /** @var int Number of entries in the bar at the top, next to "More". */
    private const TOP_ITEMS = 4;

    /** @var string[] The spaces that are offered. */
    private readonly array $spaces;

    /** @var string The space that is shown, empty for visitors. */
    private readonly string $space;

    /** @var shell_item[] The entries of the space. */
    private readonly array $items;

    /** @var shell_item[] Everything else. */
    private readonly array $more;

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
        /** @var shell_config What the navigation looks like and what is in it. */
        public readonly shell_config $config,
        spaces $spaces = new spaces(),
    ) {
        $this->spaces = $spaces->get_available($page, $config->spaces);
        $this->space = $this->spaces ? $spaces->get_current($this->spaces) : '';

        $menu = (new primary_menu($page))->get_items($page->get_renderer('core'));
        $this->dashboard = $this->find_replaced_dashboard($menu);
        $items = $this->get_space_items($this->space);
        if (!$items) {
            // Visitors, and spaces without entries of their own.
            $items = array_slice($menu, 0, self::BAR_ITEMS);
        }
        $this->items = $items;
        $this->more = array_values(array_filter($menu, fn(shell_item $item) => !$this->contains($items, $item)));
    }

    /**
     * Creates the navigation of a page.
     *
     * @param moodle_page $page The page.
     * @return self|null Null if there is nothing to choose from, such as for visitors of a closed site.
     */
    public static function create(moodle_page $page): ?self {
        $shell = new self($page, (new shell_builder())->build($page));
        return count($shell->items) + count($shell->more) > 1 ? $shell : null;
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
        return ['kenda-shell', $this->config->variant === shell_config::TOP ? 'kenda-shell-top' : 'kenda-shell-rail'];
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
            $items[] = $item->export($output, $current[$item->id] ?? '') + [
                'inbar' => $index < self::BAR_ITEMS,
                'intop' => $index < self::TOP_ITEMS,
            ];
        }
        $export = fn(shell_item $item) => $item->export($output, $current[$item->id] ?? '');
        $istop = $this->config->variant === shell_config::TOP;

        return [
            'rail' => !$istop,
            'items' => $items,
            'hidden' => array_values(array_filter($items, fn(array $item) => !$item['inbar'])),
            'pins' => array_map($export, $this->config->pins),
            'haspins' => (bool) $this->config->pins,
            'tools' => array_map($export, $this->config->tools),
            'hastools' => (bool) $this->config->tools,
            'more' => array_map($export, $this->more),
            'hasmore' => (bool) $this->more,
            'spaces' => $this->export_spaces($output),
            'hasspaces' => count($this->spaces) > 1,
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
            'contextid' => \context_system::instance()->id,
        ];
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
            'key' => array_search($space, spaces::ALL, true) + 1,
            'current' => $space === $this->space,
        ], $this->spaces);
    }

    /**
     * Finds the entry that belongs to the page.
     *
     * @return string[] The value for aria-current by the name of the entry, at most one.
     */
    private function find_current(): array {
        $all = [...$this->items, ...$this->config->tools, ...$this->config->pins, ...$this->more];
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
