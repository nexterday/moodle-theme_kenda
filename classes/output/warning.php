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

namespace theme_kenda\output;

use html_writer;

/**
 * A message beside a choice that says what happens. It stays there as long as the choice does.
 *
 * The level is written out, so nobody needs the colour to notice it.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class warning {
    /** @var string Good to know. */
    public const NOTE = 'note';

    /** @var string Something gets worse, or is hidden from others. */
    public const WARNING = 'warning';

    /** @var string Data, access, private data or an exam is at risk. */
    public const DANGER = 'danger';

    /** @var string[] The looks of Bootstrap. */
    private const CLASSES = [self::NOTE => 'alert-info', self::WARNING => 'alert-warning', self::DANGER => 'alert-danger'];

    /**
     * Returns the message.
     *
     * @param string $level One of the constants.
     * @param string $text What happens, as HTML.
     * @param string $name A short name, to find the message on the page.
     * @return string HTML.
     */
    public static function render(string $level, string $text, string $name = ''): string {
        $title = html_writer::tag('strong', get_string("level_{$level}", 'theme_kenda'));
        return html_writer::div("{$title} {$text}", 'alert ' . self::CLASSES[$level], ['data-kenda-warning' => $name]);
    }
}
