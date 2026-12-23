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

use core\url;

/**
 * A message of the site to everybody, such as "Maintenance on Friday".
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class notice {
    /** @var string Good to know. */
    public const INFO = 'info';

    /** @var string Something gets worse or stops working. */
    public const WARNING = 'warning';

    /** @var string[] The levels. */
    public const LEVELS = [self::INFO, self::WARNING];

    /**
     * Creates a notice.
     *
     * @param int $id Its id, 0 if it is new.
     * @param string $message What it says, as plain text.
     * @param string $url Where to read more, empty for nowhere.
     * @param string $level One of the LEVELS.
     * @param bool $visitors Whether people see it who have not signed in.
     * @param int $timestart When it starts, 0 for at once.
     * @param int $timeend When it ends, 0 for never.
     * @param int $timemodified When it was changed.
     */
    public function __construct(
        /** @var int Its id, 0 if it is new. */
        public readonly int $id,
        /** @var string What it says, as plain text. */
        public readonly string $message,
        /** @var string Where to read more, empty for nowhere. */
        public readonly string $url = '',
        /** @var string One of the LEVELS. */
        public readonly string $level = self::INFO,
        /** @var bool Whether people see it who have not signed in. */
        public readonly bool $visitors = false,
        /** @var int When it starts, 0 for at once. */
        public readonly int $timestart = 0,
        /** @var int When it ends, 0 for never. */
        public readonly int $timeend = 0,
        /** @var int When it was changed. */
        public readonly int $timemodified = 0,
    ) {
    }

    /**
     * Creates a notice from a record.
     *
     * @param \stdClass $record The record.
     * @return self
     */
    public static function from_record(\stdClass $record): self {
        return new self(
            (int) $record->id,
            $record->message,
            (string) $record->url,
            in_array($record->level, self::LEVELS, true) ? $record->level : self::INFO,
            (bool) $record->visitors,
            (int) $record->timestart,
            (int) $record->timeend,
            (int) $record->timemodified,
        );
    }

    /**
     * Tells whether the time for the notice has come and is not over.
     *
     * @param int $now The time.
     * @return bool
     */
    public function is_current(int $now): bool {
        return $this->timestart <= $now && !$this->is_over($now);
    }

    /**
     * Tells whether the time for the notice is over.
     *
     * @param int $now The time.
     * @return bool
     */
    public function is_over(int $now): bool {
        return $this->timeend && $this->timeend <= $now;
    }

    /**
     * Returns what is remembered when somebody closes the notice. After a change, people see it again.
     *
     * @return string
     */
    public function get_key(): string {
        return "{$this->id}.{$this->timemodified}";
    }

    /**
     * Returns the data for the templates.
     *
     * @return array
     */
    public function export(): array {
        $options = ['context' => \context_system::instance()];
        return [
            'id' => $this->id,
            'message' => format_string($this->message, true, $options),
            // For attributes, which need quotes escaped as well.
            'text' => format_string($this->message, true, $options + ['escape' => false]),
            'url' => $this->url === '' ? '' : (new url($this->url))->out(false),
            'warning' => $this->level === self::WARNING,
        ];
    }
}
