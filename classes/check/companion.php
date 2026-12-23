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
 * Tells whether the plugin local_kenda is old for this theme. Moodle itself only checks the other direction.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class companion extends check {
    /** @var int The first version of local_kenda that was tested with this theme. */
    public const VERSION = 2026122307;

    #[\Override]
    public function get_name(): string {
        return get_string('checkcompanion', 'theme_kenda');
    }

    #[\Override]
    public function get_action_link(): ?action_link {
        return new action_link(new moodle_url('/admin/plugins.php'), get_string('plugins', 'admin'));
    }

    #[\Override]
    public function get_result(): result {
        $version = get_config('local_kenda', 'version');
        return match (true) {
            !$version => new result(result::NA, get_string('checkcompanion_none', 'theme_kenda')),
            $version < self::VERSION => new result(result::WARNING, get_string('checkcompanion_old', 'theme_kenda')),
            default => new result(result::OK, get_string('checkcompanion_fine', 'theme_kenda')),
        };
    }
}
