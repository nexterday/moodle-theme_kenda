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

use admin_externalpage;
use admin_setting;
use admin_setting_heading;
use admin_settingpage;
use Closure;
use context_system;
use Generator;
use moodle_url;
use parentable_part_of_admin_tree;

/**
 * Finds pages and settings of the site administration by their names.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_search {
    /**
     * Prepares the search.
     *
     * @param Closure $rank Gets a name as HTML and tells how well it fits, 0 for not at all.
     */
    public function __construct(
        /** @var Closure Tells how well a name fits. */
        private readonly Closure $rank,
    ) {
    }

    /**
     * Returns what the current person may open. Pages come before single settings that fit equally well.
     *
     * @param int $limit Largest number of results.
     * @return array[] label and hint as HTML, url and icon.
     */
    public function find(int $limit): array {
        global $CFG;

        if (!has_capability('moodle/site:configview', context_system::instance())) {
            return [];
        }

        require_once($CFG->libdir . '/adminlib.php');
        $pages = [];
        $settings = [];
        foreach ($this->walk(admin_get_root()) as [$page, $path]) {
            $name = $this->get_text($page->visiblename);
            array_push($pages, ...$this->create_results($name, $path, $this->get_url($page)));
            if ($page instanceof admin_settingpage) {
                array_push($settings, ...$this->find_settings($page, $path === '' ? $name : "{$path} / {$name}"));
            }
        }
        return palette_search::get_best([...$pages, ...$settings], $limit);
    }

    /**
     * Goes through all pages that the person may open.
     *
     * @param parentable_part_of_admin_tree $category Where to start.
     * @param string $path Names of the categories around it as HTML.
     * @return Generator Pairs of a page and the names of the categories around it.
     */
    private function walk(parentable_part_of_admin_tree $category, string $path = ''): Generator {
        foreach ($category->get_children() as $child) {
            if ($child->is_hidden() || !$child->check_access()) {
                continue;
            }
            if ($child instanceof parentable_part_of_admin_tree) {
                $name = $this->get_text($child->visiblename);
                yield from $this->walk($child, $path === '' ? $name : "{$path} / {$name}");
            } else if ($child instanceof admin_externalpage || $child instanceof admin_settingpage) {
                yield [$child, $path];
            }
        }
    }

    /**
     * Finds the settings of a page.
     *
     * @param admin_settingpage $page The page.
     * @param string $path Where the page is, as HTML.
     * @return array[]
     */
    private function find_settings(admin_settingpage $page, string $path): array {
        $found = [];
        foreach ((array) $page->settings as $setting) {
            if (!$setting instanceof admin_setting || $setting instanceof admin_setting_heading) {
                continue;
            }
            $url = $this->get_url($page);
            $url->set_anchor("admin-{$setting->name}");
            array_push($found, ...$this->create_results($this->get_text($setting->visiblename), $path, $url));
        }
        return $found;
    }

    /**
     * Returns the address of a page.
     *
     * @param admin_externalpage|admin_settingpage $page The page.
     * @return moodle_url
     */
    private function get_url(admin_externalpage|admin_settingpage $page): moodle_url {
        return $page instanceof admin_externalpage ? new moodle_url($page->url)
            : new moodle_url('/admin/settings.php', ['section' => $page->name]);
    }

    /**
     * Returns a name that is safe to show.
     *
     * @param mixed $name The name as text or as a language string.
     * @return string HTML.
     */
    private function get_text(mixed $name): string {
        return s(html_entity_decode(strip_tags((string) $name), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Creates the result for a name.
     *
     * @param string $name The name as HTML.
     * @param string $path Where it is, as HTML.
     * @param moodle_url $url The address.
     * @return array[] Empty if the name does not fit.
     */
    private function create_results(string $name, string $path, moodle_url $url): array {
        $rank = ($this->rank)($name);
        return $rank ? [
            ['rank' => $rank, 'label' => $name, 'hint' => $path, 'url' => $url->out(false), 'icon' => 'i/settings'],
        ] : [];
    }
}
