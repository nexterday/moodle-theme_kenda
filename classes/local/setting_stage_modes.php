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

use admin_setting;
use core_component;

/**
 * Setting that says which of the installed activities have the button for the focus view.
 *
 * It is a single setting, so that a new activity module does not ask administrators for another one.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_stage_modes extends admin_setting {
    /**
     * Creates the setting.
     */
    public function __construct() {
        parent::__construct(
            'theme_kenda/stagemodes',
            get_string('stagemodes', 'theme_kenda'),
            get_string('stagemodes_desc', 'theme_kenda'),
            [],
        );
    }

    #[\Override]
    public function get_setting() {
        return $this->config_read($this->name) === null ? null : stage_modes::get_settings();
    }

    #[\Override]
    public function write_setting($data) {
        if (!is_array($data)) {
            return get_string('errorsetting', 'admin');
        }
        // Modules that are not installed at the moment keep their mode.
        $modes = stage_modes::clean($data + stage_modes::get_settings());
        ksort($modes);
        return $this->config_write($this->name, $modes ? json_encode($modes) : '') ? '' : get_string('errorsetting', 'admin');
    }

    #[\Override]
    public function output_html($data, $query = '') {
        global $OUTPUT;

        $modules = [];
        foreach (array_keys(core_component::get_plugin_list('mod')) as $module) {
            $current = $data[$module] ?? '';
            $modules[] = [
                'name' => $this->get_full_name() . "[{$module}]",
                'id' => $this->get_id() . "_{$module}",
                'label' => get_string('pluginname', "mod_{$module}"),
                'options' => array_map(fn(string $mode) => [
                    'value' => $mode,
                    'label' => get_string($mode === stage_modes::OFF ? 'stagemode_off' : 'stagemode_button', 'theme_kenda'),
                    'selected' => $mode === $current,
                ], ['', stage_modes::OFF]),
            ];
        }
        \core_collator::asort_array_of_arrays_by_key($modules, 'label');

        $html = $OUTPUT->render_from_template('theme_kenda/setting_stage_modes', ['modules' => array_values($modules)]);
        return format_admin_setting($this, $this->visiblename, $html, $this->description, false, '', '', $query);
    }
}
