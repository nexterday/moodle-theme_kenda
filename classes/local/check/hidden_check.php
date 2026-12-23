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

/**
 * Lists what students do not see, so that nothing stays hidden by mistake.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hidden_check implements check {
    #[\Override]
    public function get_name(): string {
        return 'hidden';
    }

    #[\Override]
    public function find(course_facts $facts): array {
        $findings = [];
        foreach ($facts->get_sections() as $section) {
            if (!$section->visible) {
                $findings[] = $facts->create_for_section($section, get_string('checkhidden_section', 'theme_kenda'));
            }
        }
        foreach ($facts->get_activities() as $cm) {
            // What is in a hidden section is hidden with it.
            if (!$cm->get_section_info()->visible) {
                continue;
            }
            if (!$cm->visible) {
                $findings[] = $facts->create_for_activity($cm, get_string('checkhidden_activity', 'theme_kenda'));
            } else if (!$cm->visibleoncoursepage) {
                $findings[] = $facts->create_for_activity($cm, get_string('checkhidden_stealth', 'theme_kenda'));
            }
        }
        return $findings;
    }
}
