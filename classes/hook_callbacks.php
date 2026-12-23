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

namespace theme_kenda;

use core_course\hook\after_form_definition;
use core_course\hook\after_form_submission;
use core_course\hook\before_course_deleted;
use theme_kenda\local\course_layout;
use theme_kenda\local\course_updates;
use theme_kenda\output\warning;

/**
 * Lets people choose the layout of a course in its settings.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /** @var string Name of the field in the form. */
    public const FIELD = 'theme_kenda_layout';

    /**
     * Adds the choice to the settings of a course, if the page is shown in Kenda.
     *
     * @param after_form_definition $hook The hook.
     */
    public static function after_course_form_definition(after_form_definition $hook): void {
        global $PAGE;

        if (during_initial_install() || !self::uses_kenda($PAGE->theme)) {
            return;
        }
        $courseid = (int) ($hook->formwrapper->get_course()->id ?? 0);
        $hook->mform->addElement('header', 'theme_kenda_header', get_string('courselayout', 'theme_kenda'));
        $hook->mform->addElement('select', self::FIELD, get_string('courselayout', 'theme_kenda'), [
            '' => get_string('courselayoutsite', 'theme_kenda'),
        ] + course_layout::get_names());
        $hook->mform->addHelpButton(self::FIELD, 'courselayout', 'theme_kenda');
        $hook->mform->addElement(
            'static',
            self::FIELD . '_warning',
            '',
            warning::render(warning::WARNING, get_string('completionmissingform', 'theme_kenda'), 'completion'),
        );
        // Without the field, completion is off on the whole site.
        if ($hook->mform->elementExists('enablecompletion')) {
            $hook->mform->hideIf(self::FIELD . '_warning', 'enablecompletion', 'eq', 1);
        }
        $hook->mform->setDefault(self::FIELD, $courseid ? course_layout::get_choice($courseid) : '');
    }

    /**
     * Saves the choice. Courses that are saved in another way, such as by a web service, keep what they have.
     *
     * @param after_form_submission $hook The hook.
     */
    public static function after_course_form_submission(after_form_submission $hook): void {
        $data = $hook->get_data();
        if (isset($data->{self::FIELD}) && !empty($data->id)) {
            course_layout::set_choice((int) $data->id, (string) $data->{self::FIELD});
        }
    }

    /**
     * Forgets the choice of a course that is deleted, and when its activities were changed.
     *
     * @param before_course_deleted $hook The hook.
     */
    public static function before_course_deleted(before_course_deleted $hook): void {
        course_layout::set_choice((int) $hook->course->id, '');
        course_updates::delete_course((int) $hook->course->id);
    }

    /**
     * Tells whether a theme is Kenda or based on it.
     *
     * @param \theme_config $theme The theme.
     * @return bool
     */
    private static function uses_kenda(\theme_config $theme): bool {
        return $theme->name === 'kenda' || in_array('kenda', $theme->parents, true);
    }
}
