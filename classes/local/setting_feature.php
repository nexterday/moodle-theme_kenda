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

use admin_setting_configcheckbox;

/**
 * The switch of a feature. As long as it is as in the preset, nothing is stored, and the feature follows the preset.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_feature extends admin_setting_configcheckbox {
    /**
     * Creates the setting.
     *
     * @param string $feature One of the names in features::DEFAULTS.
     */
    public function __construct(
        /** @var string One of the names in features::DEFAULTS. */
        private readonly string $feature,
    ) {
        parent::__construct(
            "theme_kenda/{$feature}",
            get_string($feature, 'theme_kenda'),
            get_string("{$feature}_desc", 'theme_kenda'),
            (string) (int) features::DEFAULTS[$feature],
        );
    }

    #[\Override]
    public function get_defaultsetting() {
        return (string) (int) features::get_defaults()[$this->feature];
    }

    #[\Override]
    public function get_setting() {
        // Nothing at all means that the setting is new, and Moodle asks for it or saves the default.
        return $this->config_read($this->name) === null ? null : (string) (int) features::is_enabled($this->feature);
    }

    #[\Override]
    public function write_setting($data) {
        $value = features::encode($this->feature, (string) $data === $this->yes);
        return $this->config_write($this->name, $value) ? '' : get_string('errorsetting', 'admin');
    }
}
