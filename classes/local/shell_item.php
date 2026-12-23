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

use core\output\pix_icon;
use core\output\renderer_base;
use moodle_url;

/**
 * An entry of the navigation: a link, or a button that a script takes care of.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class shell_item {
    /** @var string Icon of entries that do not have one. */
    public const DEFAULT_ICON = 'i/folder';

    /** @var moodle_url|null Where it leads. */
    public readonly ?moodle_url $url;

    /**
     * Creates an entry.
     *
     * The drawer works without the page "My courses", so its entry leads to another page if that one is switched off.
     *
     * @param string $id Technical name, unique in its list.
     * @param string $label The text, ready for output as HTML.
     * @param moodle_url|null $url Where it leads. Null makes it a button.
     * @param string $icon A Moodle icon such as i/course, or theme_kenda:name for one of a plugin.
     * @param bool $drawer Whether it opens the list of courses. The link still works without JavaScript.
     * @param string[] $attributes More HTML attributes by name, as plain text.
     * @param shell_item[] $children Entries below this one. Only the menu at the top has such lists.
     * @param bool $newtab Whether a link opens in a new tab.
     */
    public function __construct(
        /** @var string Technical name. */
        public readonly string $id,
        /** @var string The text as HTML. */
        public readonly string $label,
        ?moodle_url $url,
        /** @var string A Moodle icon. */
        public readonly string $icon = self::DEFAULT_ICON,
        /** @var bool Whether it opens the list of courses. */
        public readonly bool $drawer = false,
        /** @var string[] More HTML attributes. */
        public readonly array $attributes = [],
        /** @var shell_item[] Entries below this one. */
        public readonly array $children = [],
        /** @var bool Whether a link opens in a new tab. */
        public readonly bool $newtab = false,
    ) {
        $iscourses = $drawer && $url && $url->compare(new moodle_url('/my/courses.php'), URL_MATCH_BASE);
        $this->url = $iscourses ? course_list::get_url() : $url;
    }

    /**
     * Tells whether the part of Moodle that the entry leads to is switched on.
     *
     * This is not a permission check. The page itself decides who may see it.
     *
     * @return bool
     */
    public function is_available(): bool {
        global $CFG;

        $address = $this->url ? $this->url->out_omit_querystring() : '';
        if (!str_starts_with($address, $CFG->wwwroot . '/')) {
            return true;
        }

        $path = substr($address, strlen($CFG->wwwroot));
        return match (true) {
            $path === '/my/courses.php' => course_list::has_page(),
            in_array($path, ['/my/', '/my/index.php'], true) => !empty($CFG->enabledashboard),
            str_starts_with($path, '/badges/') => !empty($CFG->enablebadges),
            str_starts_with($path, '/admin/tool/lp/') => (bool) get_config('core_competency', 'enabled'),
            default => true,
        };
    }

    /**
     * Tells whether the entry leads to a page. Parameters that only the page has do not matter.
     *
     * @param moodle_url $pageurl Address of the page.
     * @return bool
     */
    public function leads_to(moodle_url $pageurl): bool {
        return $this->url !== null && $this->url->compare($pageurl, URL_MATCH_PARAMS);
    }

    /**
     * Returns the attributes that a link needs because of where it opens.
     *
     * @return string[] By name.
     */
    public function get_link_attributes(): array {
        return $this->newtab && $this->url ? ['target' => '_blank', 'rel' => 'noopener'] : [];
    }

    /**
     * Returns the data for the template theme_kenda/shell_item.
     *
     * @param renderer_base $output The renderer.
     * @param string $current Value for aria-current, empty if the entry is not the current one.
     * @return array
     */
    public function export(renderer_base $output, string $current = ''): array {
        [$component, $icon] = str_contains($this->icon, ':') ? explode(':', $this->icon, 2) : ['core', $this->icon];
        $attributes = [];
        foreach ($this->attributes + $this->get_link_attributes() as $name => $value) {
            $attributes[] = ['name' => $name, 'value' => $value];
        }

        return [
            'id' => $this->id,
            'label' => $this->label,
            'url' => $this->url ? $this->url->out(false) : '',
            'icon' => $output->render(new pix_icon($icon, '', $component)),
            'drawer' => $this->drawer,
            'current' => $current,
            'attributes' => $attributes,
            'newtab' => $this->newtab,
        ];
    }
}
