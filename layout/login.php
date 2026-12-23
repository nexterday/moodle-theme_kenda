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
 * Layout of the pages before somebody is signed in: sign-in, new account, lost password and the second factor.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_kenda\output\core_renderer;
use theme_kenda\output\door;

defined('MOODLE_INTERNAL') || die();

if (!$OUTPUT instanceof core_renderer || !door::is_shown()) {
    require($CFG->dirroot . '/theme/boost/layout/login.php');
    return;
}

echo $OUTPUT->render_from_template('theme_kenda/door', (new door($PAGE))->export_for_template($OUTPUT));
