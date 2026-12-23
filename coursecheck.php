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
 * Shows people who build a course what may need another look before students see it.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\url;
use theme_kenda\local\check\course_facts;
use theme_kenda\local\features;
use theme_kenda\output\course_check;

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);

$course = get_course($id);
require_login($course, false);
require_capability('moodle/course:manageactivities', context_course::instance($course->id));
$courseurl = new url('/course/view.php', ['id' => $course->id]);
if (!features::is_enabled('coursecheck') || (int) $course->id === (int) SITEID) {
    redirect($courseurl);
}

$title = get_string('coursecheck', 'theme_kenda');
$PAGE->set_url('/theme/kenda/coursecheck.php', ['id' => $course->id]);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title($title);
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $PAGE->context]));
$PAGE->navbar->add($title);

$check = new course_check(new course_facts($course));
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo $OUTPUT->render_from_template('theme_kenda/course_check', $check->export_for_template($OUTPUT));
echo $OUTPUT->footer();
