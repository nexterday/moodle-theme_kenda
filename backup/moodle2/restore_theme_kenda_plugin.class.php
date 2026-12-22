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

/**
 * Restore of what a course chose in the Kenda theme.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_kenda\local\course_layout;

/**
 * Gives a restored course its layout.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_theme_kenda_plugin extends restore_theme_plugin {
    /**
     * Describes where the data is.
     *
     * @return restore_path_element[]
     */
    protected function define_course_plugin_structure() {
        return [new restore_path_element('theme_kenda_kendacourse', $this->get_pathfor('/kendacourse'))];
    }

    /**
     * Restores the layout. A course that already has content keeps its own, unless its settings are replaced as well.
     *
     * @param array $data The data.
     */
    public function process_theme_kenda_kendacourse($data): void {
        $target = $this->task->get_target();
        $isnew = $target == backup::TARGET_NEW_COURSE;
        $settings = $this->task->setting_exists('overwrite_conf') && $this->task->get_setting_value('overwrite_conf');
        if ($isnew || $settings) {
            course_layout::set_choice((int) $this->task->get_courseid(), (string) ((array) $data)['layout']);
        }
    }
}
