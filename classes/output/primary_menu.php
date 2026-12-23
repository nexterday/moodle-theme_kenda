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

use core\navigation\output\more_menu;
use core\navigation\output\primary;
use core\output\pix_icon;
use core\output\renderer_base;
use moodle_url;
use theme_kenda\local\shell_item;

/**
 * The main menu of Moodle: its own entries, those of plugins and the custom menu of the site.
 *
 * The navigation of Kenda has the first two. The custom menu stays in the bar at the top, as Boost shows it.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class primary_menu extends primary {
    /**
     * Returns the entries of Moodle and of plugins. Those of a submenu follow the entry they belong to.
     *
     * @return shell_item[]
     */
    public function get_items(): array {
        return $this->flatten($this->get_primary_nav());
    }

    /**
     * Returns the entries of the bar at the top as a simple list, for small windows and for Simple view.
     *
     * @param renderer_base $output The renderer.
     * @param shell_item[] $links Links after the custom menu.
     * @return shell_item[]
     */
    public function get_header_items(renderer_base $output, array $links): array {
        $items = $this->flatten($this->get_custom_menu($output), 'custom');
        foreach ($links as $link) {
            if ($link->url) {
                $items[] = $link;
            }
            foreach ($link->children as $child) {
                $label = "{$link->label}: {$child->label}";
                $items[] = new shell_item($child->id, $label, $child->url, $child->icon, newtab: $child->newtab);
            }
        }
        return $items;
    }

    /**
     * Returns the data for the bar at the top, in the form that the template of Boost expects.
     *
     * @param renderer_base $output The renderer.
     * @param shell_item[] $links Links after the custom menu.
     * @return array
     */
    public function export_header(renderer_base $output, array $links): array {
        $nodes = [...$this->get_custom_menu($output), ...array_map($this->get_node(...), $links)];
        // This also marks the entry that belongs to the page.
        $nodes = $this->merge_primary_and_custom([], $nodes);
        $data = (new more_menu((object) $nodes, 'navbar-nav', false))->export_for_template($output);
        // Since Moodle 5.3, a component draws the menu.
        if ($data && method_exists($this, 'export_react_props')) {
            $data['reactprops'] = $this->export_react_props($nodes, $data);
        }
        return $data;
    }

    /**
     * Returns a link in the form of the custom menu.
     *
     * @param shell_item $link The link.
     * @return \stdClass
     */
    private function get_node(shell_item $link): \stdClass {
        $attributes = [];
        foreach ($link->get_link_attributes() as $name => $value) {
            $attributes[] = ['name' => $name, 'value' => $value];
        }
        return (object) [
            'moremenuid' => uniqid(),
            'key' => $link->id,
            'sort' => $link->id,
            'text' => $link->label,
            'title' => $link->newtab ? get_string('opensinnewwindow') : '',
            'url' => $link->url?->out(),
            'is_action_link' => (bool) $attributes,
            'actionattributes' => $attributes,
            'children' => array_map($this->get_node(...), $link->children),
            'haschildren' => (bool) $link->children,
        ];
    }

    /**
     * Turns the nodes into a simple list.
     *
     * @param array $nodes The nodes, as arrays or objects.
     * @param string $prefix Start of the technical names.
     * @param string $parent Text of the entry above, as HTML.
     * @return shell_item[]
     */
    private function flatten(array $nodes, string $prefix = 'menu', string $parent = ''): array {
        $items = [];
        foreach (array_values($nodes) as $index => $node) {
            $node = (array) $node;
            $text = (string) ($node['text'] ?? '');
            if (!empty($node['divider']) || $text === '') {
                continue;
            }

            $id = "{$prefix}-{$index}";
            $label = $parent === '' ? $text : "{$parent}: {$text}";
            $url = $this->get_url($node['url'] ?? null);
            if ($url) {
                $items[] = new shell_item($id, $label, $url, $this->get_icon($node['icon'] ?? null));
            }
            array_push($items, ...$this->flatten($node['children'] ?? [], $id, $text));
        }
        return $items;
    }

    /**
     * Returns the address of a node.
     *
     * @param mixed $url An address, an address as HTML, or nothing.
     * @return moodle_url|null
     */
    private function get_url(mixed $url): ?moodle_url {
        if ($url instanceof moodle_url) {
            return $url;
        }
        $url = is_string($url) ? html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
        return $url === '' || $url[0] === '#' ? null : new moodle_url($url);
    }

    /**
     * Returns the name of the icon of a node.
     *
     * @param mixed $icon The icon.
     * @return string
     */
    private function get_icon(mixed $icon): string {
        if (!$icon instanceof pix_icon || in_array($icon->pix, ['', 'i/navigationitem'], true)) {
            return shell_item::DEFAULT_ICON;
        }
        $component = $icon->component ?: 'core';
        return in_array($component, ['core', 'moodle'], true) ? $icon->pix : "{$component}:{$icon->pix}";
    }
}
