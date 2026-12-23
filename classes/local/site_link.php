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
 * Links that an administrator writes as text, one per line: a name, a vertical line and an address.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class site_link {
    /** @var int Largest number of links. */
    public const LIMIT = 8;

    /**
     * Reads the links. Lines that cannot be used are left out.
     *
     * @param string $text The text.
     * @return array[] name as HTML, and url.
     */
    public static function parse(string $text): array {
        $links = [];
        foreach (preg_split('/\R/', $text) as $line) {
            [$name, $address] = array_map('trim', explode('|', $line, 2)) + [1 => ''];
            if ($name !== '' && self::is_address($address)) {
                $links[] = [
                    'name' => format_string($name, true, ['context' => \context_system::instance()]),
                    'url' => (new url($address))->out(false),
                ];
            }
        }
        return array_slice($links, 0, self::LIMIT);
    }

    /**
     * Tells whether something is the address of a web page, or of a page of this site that starts with a slash.
     *
     * @param string $address The address.
     * @return bool
     */
    public static function is_address(string $address): bool {
        return preg_match('~^(https?://[^/]|/(?![/\\\\]))~i', $address) && clean_param($address, PARAM_URL) === $address;
    }

    /**
     * Checks the setting for the links.
     *
     * @param string $text The text.
     * @return string Empty if every line can be used, or else what is wrong.
     */
    public static function validate(string $text): string {
        foreach (preg_split('/\R/', $text) as $line) {
            if (trim($line) !== '' && !self::parse($line)) {
                return get_string('footerlinkswrong', 'theme_kenda', s($line));
            }
        }
        return '';
    }
}
