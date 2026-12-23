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

namespace theme_kenda\local;

use cm_info;
use context_course;
use moodle_url;
use stdClass;
use theme_kenda\output\course_tools;

/**
 * What the current person can do from the search. Only things that they may do are offered.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class palette_actions {
    /**
     * Prepares the actions.
     *
     * @param stdClass|null $course The course that is open. The caller checks that the person may enter it.
     */
    public function __construct(
        /** @var stdClass|null The course that is open. */
        private readonly ?stdClass $course,
    ) {
    }

    /**
     * Finds actions by their names.
     *
     * @param callable $rank Gets a name as HTML and returns how well it fits, 0 for not at all.
     * @param int $limit Largest number of results.
     * @return array[] Items with label as HTML, hint, url and icon.
     */
    public function find(callable $rank, int $limit): array {
        $found = [];
        foreach ([...$this->get_general(), ...$this->get_grading(), ...$this->get_administration()] as $action) {
            $action['rank'] = $rank($action['label']);
            if ($action['rank']) {
                $found[] = $action;
            }
        }
        return palette_search::get_best($found, $limit);
    }

    /**
     * Returns the actions that do not depend on an activity.
     *
     * @return array[]
     */
    public function get_general(): array {
        global $CFG;

        $actions = [];
        if ($this->course) {
            $context = context_course::instance($this->course->id);
            $id = ['id' => $this->course->id];
            if (has_capability('moodle/course:manageactivities', $context)) {
                $url = course_tools::get_add_url((int) $this->course->id);
                $actions[] = self::create('actionadd', $url, 't/add');
                if (features::is_enabled('coursecheck')) {
                    $actions[] = self::create('coursecheck', new moodle_url('/theme/kenda/coursecheck.php', $id), 'i/checked');
                }
            }
            if (has_all_capabilities(['moodle/grade:viewall', 'gradereport/grader:view'], $context)) {
                $actions[] = self::create('actiongrades', new moodle_url('/grade/report/grader/index.php', $id), 'i/grades');
            }
            if (has_capability('moodle/course:update', $context)) {
                $actions[] = self::create('actionsettings', new moodle_url('/course/edit.php', $id), 'i/settings');
            }
        }
        if (!empty($CFG->messaging) && isloggedin() && !isguestuser()) {
            $actions[] = self::create('actionmessage', new moodle_url('/message/index.php'), 't/message');
        }
        return $actions;
    }

    /**
     * Returns what people who manage the site do most. Each link opens the page of Moodle, which asks before it does anything.
     *
     * @return array[]
     */
    private function get_administration(): array {
        global $CFG;

        $context = \context_system::instance();
        $actions = [];
        if (has_capability('moodle/user:create', $context)) {
            $url = new moodle_url('/user/editadvanced.php', ['id' => -1]);
            $actions[] = self::create('actionuser', $url, 't/add');
        }
        if (has_capability('moodle/course:create', $context)) {
            $url = new moodle_url('/course/edit.php', ['category' => \core_course_category::get_default()->id]);
            $actions[] = self::create('actioncourse', $url, 't/add');
        }
        if (!has_capability('moodle/site:config', $context)) {
            return $actions;
        }
        $actions[] = self::create('actionpurge', new moodle_url('/admin/purgecaches.php'), 'i/reload');
        $url = new moodle_url('/admin/settings.php', ['section' => 'maintenancemode']);
        $actions[] = self::create('actionmaintenance', $url, 'i/settings');
        $actions[] = self::create('actionupdates', new moodle_url('/admin/plugins.php'), 'i/settings');
        if (empty($CFG->disableupdateautodeploy)) {
            $actions[] = self::create('actionplugin', new moodle_url('/admin/tool/installaddon/index.php'), 't/add');
        }
        return $actions;
    }

    /**
     * Returns an action for every assignment that the person can grade.
     *
     * @return array[]
     */
    private function get_grading(): array {
        if (!$this->course) {
            return [];
        }
        $assignments = array_filter(
            get_fast_modinfo($this->course)->get_instances_of('assign'),
            fn(cm_info $cm) => $cm->uservisible && has_capability('mod/assign:grade', $cm->context),
        );
        return array_values(array_map(fn(cm_info $cm) => [
            'label' => get_string('actiongrade', 'theme_kenda', $cm->get_formatted_name()),
            'hint' => '',
            'url' => (new moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'grader']))->out(false),
            'icon' => 'i/grades',
        ], $assignments));
    }

    /**
     * Creates an action.
     *
     * @param string $string Name of its string.
     * @param moodle_url $url Where it happens.
     * @param string $icon Its icon.
     * @return array
     */
    private static function create(string $string, moodle_url $url, string $icon): array {
        return ['label' => get_string($string, 'theme_kenda'), 'hint' => '', 'url' => $url->out(false), 'icon' => $icon];
    }
}
