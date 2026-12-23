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

namespace theme_kenda\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\user_preference_provider;
use core_privacy\local\request\writer;
use theme_kenda\local\notice_manager;
use theme_kenda\local\reading_comfort;
use theme_kenda\local\spaces;
use theme_kenda\local\text_size;
use theme_kenda\local\weekly_goal;

/**
 * Privacy provider. The theme remembers the space and the look of text that someone chose. Notes of earlier versions
 * are only in the browser.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\provider, user_preference_provider {
    /**
     * Describes the data.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(spaces::PREFERENCE, 'privacy:metadata:preference:space');
        $collection->add_user_preference(text_size::PREFERENCE, 'privacy:metadata:preference:examtext');
        $collection->add_user_preference(weekly_goal::PREFERENCE, 'privacy:metadata:preference:goal');
        $collection->add_user_preference(notice_manager::PREFERENCE, 'privacy:metadata:preference:notices');
        foreach (reading_comfort::NAMES as $preference => $name) {
            $collection->add_user_preference($preference, "privacy:metadata:preference:read{$name}");
        }
        $collection->add_external_location_link('browser', [
            'text' => 'privacy:metadata:browser:text',
            'place' => 'privacy:metadata:browser:place',
            'time' => 'privacy:metadata:browser:time',
            'steps' => 'privacy:metadata:browser:steps',
        ], 'privacy:metadata:browser');
        return $collection;
    }

    /**
     * Exports the preferences of a person.
     *
     * @param int $userid The person.
     */
    public static function export_user_preferences(int $userid) {
        $space = get_user_preferences(spaces::PREFERENCE, null, $userid);
        if ($space !== null) {
            writer::export_user_preference(
                'theme_kenda',
                spaces::PREFERENCE,
                in_array($space, spaces::ALL, true) ? get_string("space_{$space}", 'theme_kenda') : $space,
                get_string('privacy:metadata:preference:space', 'theme_kenda'),
            );
        }

        $size = get_user_preferences(text_size::PREFERENCE, null, $userid);
        if ($size !== null) {
            writer::export_user_preference(
                'theme_kenda',
                text_size::PREFERENCE,
                get_string('percents', 'core', $size),
                get_string('privacy:metadata:preference:examtext', 'theme_kenda'),
            );
        }

        $goal = get_user_preferences(weekly_goal::PREFERENCE, null, $userid);
        if ($goal !== null) {
            writer::export_user_preference(
                'theme_kenda',
                weekly_goal::PREFERENCE,
                weekly_goal::get_label((int) $goal),
                get_string('privacy:metadata:preference:goal', 'theme_kenda'),
            );
        }

        $notices = get_user_preferences(notice_manager::PREFERENCE, null, $userid);
        if ($notices !== null) {
            writer::export_user_preference(
                'theme_kenda',
                notice_manager::PREFERENCE,
                $notices,
                get_string('privacy:metadata:preference:notices', 'theme_kenda'),
            );
        }

        foreach (reading_comfort::NAMES as $preference => $name) {
            if (get_user_preferences($preference, null, $userid) !== null) {
                writer::export_user_preference(
                    'theme_kenda',
                    $preference,
                    reading_comfort::get_label($preference, reading_comfort::get($preference, $userid)),
                    get_string("privacy:metadata:preference:read{$name}", 'theme_kenda'),
                );
            }
        }
    }
}
