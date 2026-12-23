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

use cache;
use context_system;
use core\clock;
use core\di;
use theme_kenda\event\notice_deleted;
use theme_kenda\event\notice_saved;

/**
 * The notices of the site, and which of them a person has closed.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notice_manager {
    /** @var string User preference with the notices that somebody closed. */
    public const PREFERENCE = 'theme_kenda_notices';

    /** @var int Largest number of notices above a page. */
    public const MAX_SHOWN = 3;

    /** @var string Table with the notices. */
    private const TABLE = 'theme_kenda_notices';

    /** @var string Key in the cache. */
    private const CACHE_KEY = 'notices';

    /**
     * Returns all notices, the ones that start last first.
     *
     * @return notice[] By id.
     */
    public function get_all(): array {
        global $DB;

        return array_map(notice::from_record(...), $DB->get_records(self::TABLE, null, 'timestart DESC, id DESC'));
    }

    /**
     * Returns a notice.
     *
     * @param int $id Its id.
     * @return notice
     */
    public function get(int $id): notice {
        global $DB;

        return notice::from_record($DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST));
    }

    /**
     * Saves a notice.
     *
     * @param notice $notice The notice. With the id 0, it is a new one.
     * @return int Its id.
     */
    public function save(notice $notice): int {
        global $DB;

        $record = ['timemodified' => di::get(clock::class)->time(), 'visitors' => (int) $notice->visitors] + (array) $notice;
        if ($notice->id) {
            // Whoever closed the notice in this very second sees it again as well.
            $record['timemodified'] = max($record['timemodified'], $this->get($notice->id)->timemodified + 1);
            $DB->update_record(self::TABLE, $record);
            $id = $notice->id;
        } else {
            unset($record['id']);
            $id = (int) $DB->insert_record(self::TABLE, $record);
        }
        cache::make('theme_kenda', 'notices')->purge();
        notice_saved::create(['context' => context_system::instance(), 'objectid' => $id])->trigger();
        return $id;
    }

    /**
     * Deletes a notice.
     *
     * @param int $id Its id.
     */
    public function delete(int $id): void {
        global $DB;

        $this->get($id);
        $DB->delete_records(self::TABLE, ['id' => $id]);
        cache::make('theme_kenda', 'notices')->purge();
        notice_deleted::create(['context' => context_system::instance(), 'objectid' => $id])->trigger();
    }

    /**
     * Returns what the current person sees now. Warnings come first.
     *
     * @return notice[]
     */
    public function get_shown(): array {
        $isvisitor = !isloggedin() || isguestuser();
        $closed = self::get_closed();
        $shown = array_filter(
            $this->get_current(),
            fn(notice $notice) => ($notice->visitors || !$isvisitor) && !in_array($notice->get_key(), $closed, true),
        );
        usort($shown, fn(notice $a, notice $b) => [$b->level === notice::WARNING, $b->timestart, $b->id]
            <=> [$a->level === notice::WARNING, $a->timestart, $a->id]);
        return array_slice($shown, 0, self::MAX_SHOWN);
    }

    /**
     * Remembers that the current person has closed a notice, for visitors and guests until their session ends.
     *
     * @param int $id The notice.
     */
    public function close(int $id): void {
        global $SESSION;

        $keys = array_map(fn(notice $notice) => $notice->get_key(), $this->get_current());
        if (!isset($keys[$id])) {
            return;
        }
        // Notices that are over do not come back, so there is no need to remember them.
        $closed = array_unique([...array_intersect(self::get_closed(), $keys), $keys[$id]]);
        if (isloggedin() && !isguestuser()) {
            // Moodle does not store more. The oldest ones would show up again.
            set_user_preference(self::PREFERENCE, implode(',', array_slice($closed, -40)));
        } else {
            $SESSION->theme_kenda_notices = array_values($closed);
        }
    }

    /**
     * Returns the notices whose time has come and is not over.
     *
     * @return notice[] By id.
     */
    private function get_current(): array {
        global $DB;

        $now = di::get(clock::class)->time();
        $cache = cache::make('theme_kenda', 'notices');
        $records = $cache->get(self::CACHE_KEY);
        if (!is_array($records)) {
            $records = $DB->get_records_select(self::TABLE, 'timeend = 0 OR timeend > ?', [$now]);
            $cache->set(self::CACHE_KEY, $records);
        }
        return array_filter(array_map(notice::from_record(...), $records), fn(notice $notice) => $notice->is_current($now));
    }

    /**
     * Returns the keys of the notices that the current person closed.
     *
     * @return string[]
     */
    private static function get_closed(): array {
        global $SESSION;

        if (isloggedin() && !isguestuser()) {
            return array_filter(explode(',', (string) get_user_preferences(self::PREFERENCE, '')));
        }
        return $SESSION->theme_kenda_notices ?? [];
    }
}
