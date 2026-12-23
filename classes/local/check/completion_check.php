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

namespace theme_kenda\local\check;

use completion_info;

/**
 * Looks for activities without a rule for when they are done. The progress of students leaves them out.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class completion_check implements check {
    #[\Override]
    public function get_name(): string {
        return 'completion';
    }

    #[\Override]
    public function find(course_facts $facts): array {
        global $CFG;

        require_once("{$CFG->libdir}/completionlib.php");
        if (!completion_info::is_enabled_for_site()) {
            // Teachers cannot change that.
            return [];
        }
        if (!(new completion_info($facts->course))->is_enabled()) {
            return [$facts->create_for_course(get_string('checkcompletion_course', 'theme_kenda'))];
        }
        $findings = [];
        foreach ($facts->get_activities() as $cm) {
            // There is nothing to do in a text on the course page.
            if ($cm->visible && $cm->has_view() && (int) $cm->completion === COMPLETION_TRACKING_NONE) {
                $findings[] = $facts->create_for_activity($cm, get_string('checkcompletion_none', 'theme_kenda'));
            }
        }
        return $findings;
    }
}
