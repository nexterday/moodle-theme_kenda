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

use core\navigation\output\primary;
use core\output\pix_icon;
use core\output\renderer_base;
use moodle_url;
use theme_kenda\local\shell_item;

/**
 * The main menu of Moodle: its own entries, those of plugins and the custom menu of the site.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class primary_menu extends primary {
    /**
     * Returns the entries. Those of a submenu follow the entry they belong to.
     *
     * @param renderer_base $output The renderer.
     * @return shell_item[]
     */
    public function get_items(renderer_base $output): array {
        return $this->flatten($this->merge_primary_and_custom($this->get_primary_nav(), $this->get_custom_menu($output)));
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
