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
 * Switches to the role of a student in a course, and back.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use theme_kenda\local\features;
use theme_kenda\local\student_view;

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$cmid = optional_param('cmid', 0, PARAM_INT);
$start = required_param('start', PARAM_BOOL);

$course = get_course($id);
$PAGE->set_url('/theme/kenda/studentview.php', ['id' => $id]);
require_sesskey();

if (!$start && isloggedin()) {
    // The other role may not be allowed to enter the course, so this comes first.
    student_view::end($course);
}
require_login($course, false);

if ($start && (!features::is_enabled('studentview') || !student_view::start($course))) {
    redirect(
        student_view::get_target($course, $cmid),
        get_string('studentviewnone', 'theme_kenda'),
        null,
        notification::NOTIFY_ERROR,
    );
}
redirect(student_view::get_target($course, $cmid));
