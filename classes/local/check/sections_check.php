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
 * Looks for sections that students see and that have nothing in them.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sections_check implements check {
    #[\Override]
    public function get_name(): string {
        return 'sections';
    }

    #[\Override]
    public function find(course_facts $facts): array {
        $findings = [];
        foreach ($facts->get_sections() as $section) {
            // The first section has the name of the course in many formats, and is not shown if it is empty.
            $isempty = $section->sectionnum && $section->visible && empty($facts->modinfo->sections[$section->sectionnum])
                && !self::has_content((string) $section->summary);
            if ($isempty) {
                $findings[] = $facts->create_for_section($section, get_string('checksections_empty', 'theme_kenda'));
            }
        }
        return $findings;
    }

    /**
     * Tells whether a text has words, pictures or something else to see.
     *
     * @param string $html The text.
     * @return bool
     */
    private static function has_content(string $html): bool {
        return !html_is_blank($html);
    }
}
