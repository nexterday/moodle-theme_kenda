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
use core\url;
use core_component;
use theme_kenda\local\site_link;

/**
 * Links at the end of a page: help, policies, what happens to data, and those that the site adds.
 *
 * It is part of the page and scrolls with it. The footer of Boost, behind its button, stays as it is.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class site_footer implements renderable, templatable {
    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $support = $output->supportemail([], true);
        $links = [
            ...self::get_policies(),
            ...self::get_privacy(),
            ...site_link::parse((string) get_config('theme_kenda', 'footerlinks')),
        ];
        return ['support' => $support, 'links' => $links, 'haslinks' => $support !== '' || $links];
    }

    /**
     * Returns the link to the policies of the site.
     *
     * @return array[]
     */
    private static function get_policies(): array {
        global $CFG;

        $handler = (string) ($CFG->sitepolicyhandler ?? '');
        if ($handler === 'tool_policy' && core_component::get_component_directory('tool_policy')) {
            $address = '/admin/tool/policy/viewall.php';
        } else {
            $isguest = !isloggedin() || isguestuser();
            $address = $handler === '' ? (string) ($isguest ? $CFG->sitepolicyguest ?? '' : $CFG->sitepolicy ?? '') : '';
        }
        return $address === '' ? [] : [[
            'name' => get_string('footerpolicies', 'theme_kenda'),
            'url' => (new url($address))->out(false),
        ]];
    }

    /**
     * Returns the link to the page that says how long the site keeps data, if the site shows it.
     *
     * @return array[]
     */
    private static function get_privacy(): array {
        // Moodle shows it as long as nobody decided otherwise.
        $isshown = core_component::get_component_directory('tool_dataprivacy')
            && get_config('tool_dataprivacy', 'showdataretentionsummary') !== '0';
        return $isshown ? [[
            'name' => get_string('dataretentionsummary', 'tool_dataprivacy'),
            'url' => (new url('/admin/tool/dataprivacy/summary.php'))->out(false),
        ]] : [];
    }
}
