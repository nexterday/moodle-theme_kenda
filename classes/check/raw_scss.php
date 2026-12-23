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

namespace theme_kenda\check;

use core\check\check;
use core\check\result;
use core\output\action_link;
use moodle_url;

/**
 * Tells whether the site has its own SCSS, which can be the reason for a page that looks wrong.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class raw_scss extends check {
    #[\Override]
    public function get_name(): string {
        return get_string('checkscss', 'theme_kenda');
    }

    #[\Override]
    public function get_action_link(): ?action_link {
        $url = new moodle_url('/admin/settings.php', ['section' => 'themesettingkenda'], 'theme_kenda_advanced');
        return new action_link($url, get_string('configtitle', 'theme_kenda'));
    }

    #[\Override]
    public function get_result(): result {
        $config = get_config('theme_kenda');
        $isused = trim(($config->scsspre ?? '') . ($config->scss ?? '')) !== '';
        $details = get_string('rawscsswarning', 'theme_kenda', 'scss');
        return $isused
            ? new result(result::INFO, get_string('checkscss_used', 'theme_kenda'), $details)
            : new result(result::OK, get_string('checkscss_none', 'theme_kenda'));
    }
}
