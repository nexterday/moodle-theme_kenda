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

use admin_setting_scsscode;
use html_writer;
use theme_kenda\output\warning;

/**
 * SCSS from an administrator. It can hide or break any page, so a change needs a confirmation in the form.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_scss extends admin_setting_scsscode {
    #[\Override]
    public function write_setting($data) {
        // Browsers change the ends of lines, which is not a change of the SCSS.
        $normalise = fn($text): string => trim(str_replace("\r\n", "\n", (string) $text));
        $changed = $normalise($data) !== '' && $normalise($data) !== $normalise($this->get_setting());
        // Scripts and the installation have no form, and whoever writes a script knows what it is for.
        $isform = optional_param($this->get_full_name(), null, PARAM_RAW) !== null;
        if ($changed && $isform && !optional_param($this->get_confirm_name(), 0, PARAM_BOOL)) {
            $message = get_string('rawscssconfirmmissing', 'theme_kenda');
            // The page opens with its first tab again, where the message beside the setting cannot be seen.
            \core\notification::error("{$this->visiblename}: {$message}");
            return $message;
        }
        return parent::write_setting($data);
    }

    #[\Override]
    public function output_html($data, $query = '') {
        $name = $this->get_confirm_name();
        $box = html_writer::checkbox($name, 1, false, get_string('rawscssconfirm', 'theme_kenda'), ['id' => "id_{$name}"]);
        $text = get_string('rawscsswarning', 'theme_kenda', $this->name);
        $this->description .= warning::render(warning::DANGER, $text, $this->name) . html_writer::div($box, 'my-2');
        return parent::output_html($data, $query);
    }

    /**
     * Returns the name of the field for the confirmation.
     *
     * @return string
     */
    private function get_confirm_name(): string {
        return $this->get_full_name() . '_confirm';
    }
}
