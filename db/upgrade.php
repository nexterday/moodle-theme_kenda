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
 * Upgrade steps of the Kenda theme.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrades the theme.
 *
 * @param int $oldversion The version that was installed.
 * @return bool
 */
function xmldb_theme_kenda_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2026122207) {
        // The reader is new. Sites that switched off everything else do not get it.
        $studios = get_config('theme_kenda', 'studios');
        if ($studios && !in_array('reader', explode(',', $studios), true)) {
            set_config('studios', "{$studios},reader", 'theme_kenda');
        }

        upgrade_plugin_savepoint(true, 2026122207, 'theme', 'kenda');
    }

    if ($oldversion < 2026122209) {
        $dbman = $DB->get_manager();
        $table = new xmldb_table('theme_kenda_courses');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('layout', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('courseid', XMLDB_KEY_FOREIGN_UNIQUE, ['courseid'], 'course', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Help for building courses and shorter forms are new. Sites that switched off everything else do not get them.
        $studios = get_config('theme_kenda', 'studios');
        if ($studios) {
            set_config('studios', implode(',', array_unique([...explode(',', $studios), 'course', 'form'])), 'theme_kenda');
        }

        upgrade_plugin_savepoint(true, 2026122209, 'theme', 'kenda');
    }

    if ($oldversion < 2026122300) {
        // There are no keyboard shortcuts any more.
        $DB->delete_records('user_preferences', ['name' => 'theme_kenda_shortcuts']);

        // The focus view only opens with its button. Activities without it stay without.
        $modes = json_decode((string) get_config('theme_kenda', 'stagemodes'), true);
        if (is_array($modes)) {
            $modes = array_filter($modes, fn($mode) => $mode === 'off');
            set_config('stagemodes', $modes ? json_encode($modes) : '', 'theme_kenda');
        }

        upgrade_plugin_savepoint(true, 2026122300, 'theme', 'kenda');
    }

    return true;
}
