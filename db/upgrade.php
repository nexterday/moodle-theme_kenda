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

    if ($oldversion < 2026122303) {
        $dbman = $DB->get_manager();
        $table = new xmldb_table('theme_kenda_notices');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('message', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
        $table->add_field('url', XMLDB_TYPE_CHAR, '255');
        $table->add_field('level', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL);
        $table->add_field('visitors', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timestart', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeend', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('timeend', XMLDB_INDEX_NOTUNIQUE, ['timeend']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('theme_kenda_updates');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('cmid', XMLDB_KEY_FOREIGN_UNIQUE, ['cmid'], 'course_modules', ['id']);
        $table->add_index('courseid-timemodified', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timemodified']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Every feature has a switch of its own. Those that are as they were at first can follow a preset from now on.
        $studios = get_config('theme_kenda', 'studios');
        if ($studios !== false) {
            foreach (array_diff(['quiz', 'assign', 'forum', 'reader', 'course', 'form'], explode(',', $studios)) as $studio) {
                set_config("studio_{$studio}", '0', 'theme_kenda');
            }
            unset_config('studios', 'theme_kenda');
        }
        foreach (['home' => '1', 'weeklygoal' => '1', 'celebrate' => '1', 'simpleview' => '0'] as $name => $default) {
            if (get_config('theme_kenda', $name) === $default) {
                set_config($name, '', 'theme_kenda');
            }
        }

        upgrade_plugin_savepoint(true, 2026122303, 'theme', 'kenda');
    }

    return true;
}
