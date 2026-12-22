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

/**
 * Blocks that need only half of the width on the dashboard.
 *
 * All others have the whole width, because nobody knows how much room the block of a plugin needs.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class small_blocks {
    /** @var string The blocks of a site that has not chosen others. */
    public const DEFAULTS = 'badges,blog_menu,blog_recent,calendar_upcoming,comments,feedback,kenda_instructor,kenda_nextup,'
        . 'kenda_vault,lp,mentees,news_items,online_users,private_files,recent_activity,rss_client,tags';

    /**
     * Tells whether a block is small.
     *
     * @param string $name Name of the block without "block_".
     * @return bool
     */
    public static function has(string $name): bool {
        $setting = get_config('theme_kenda', 'smallblocks');
        $names = array_map('trim', explode(',', $setting === false ? self::DEFAULTS : $setting));
        return $name !== '' && in_array($name, $names, true);
    }
}
