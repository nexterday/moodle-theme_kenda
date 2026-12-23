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

use moodle_url;
use stdClass;

/**
 * Finds people to write to.
 *
 * The messaging of Moodle does the search, so it decides who can be found by whom.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class palette_people {
    /** @var int Shortest text that is searched for. Two letters are in too many names. */
    private const MIN_LENGTH = 3;

    /**
     * Finds people by their names.
     *
     * @param string $query The text.
     * @param int $limit Largest number of results.
     * @return array[] Items with label as HTML, hint, url and icon.
     */
    public function find(string $query, int $limit): array {
        global $CFG, $USER;

        if (
            // If everybody can write to everybody, Moodle may go through all accounts, which is too slow while somebody types.
            empty($CFG->messaging) || !empty($CFG->messagingallusers) || !isloggedin() || isguestuser()
            || \core_text::strlen($query) < self::MIN_LENGTH
        ) {
            return [];
        }
        [$contacts, $others] = \core_message\api::message_search_users((int) $USER->id, $query, 0, $limit);
        return array_map(fn(stdClass $person) => [
            'label' => get_string('actionwrite', 'theme_kenda', s($person->fullname)),
            'hint' => '',
            'url' => (new moodle_url('/message/index.php', ['id' => $person->id]))->out(false),
            'icon' => 't/message',
        ], array_slice([...array_values($contacts), ...array_values($others)], 0, $limit));
    }
}
