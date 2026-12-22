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
 * Switches to another space and opens the page where it starts.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_kenda\local\spaces;
use theme_kenda\output\shell;

require_once(__DIR__ . '/../../config.php');

$space = required_param('space', PARAM_ALPHA);

require_login(null, false);
require_sesskey();

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/theme/kenda/space.php');

$shell = shell::create($PAGE);
if (!$shell || !in_array($space, $shell->get_spaces(), true)) {
    throw new moodle_exception('invalidaction');
}

(new spaces())->choose($space);
redirect($shell->get_start_url($space));
