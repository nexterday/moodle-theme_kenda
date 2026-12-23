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

namespace theme_kenda\output;

use core\clock;
use core\di;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core\url;
use theme_kenda\local\features;
use theme_kenda\local\notice;

/**
 * The page with all notices of the site.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notice_list implements renderable, templatable {
    /**
     * Creates the page.
     *
     * @param notice[] $notices The notices.
     * @param bool $enabled Whether the site shows notices at all.
     */
    public function __construct(
        /** @var notice[] The notices. */
        private readonly array $notices,
        /** @var bool Whether the site shows notices at all. */
        private readonly bool $enabled,
    ) {
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        return [
            'disabled' => !$this->enabled,
            'featuresurl' => features::get_url()->out(false),
            'addurl' => self::get_url('edit', 0),
            'notices' => array_values(array_map($this->export_notice(...), $this->notices)),
            'hasnotices' => (bool) $this->notices,
        ];
    }

    /**
     * Returns the data of a notice.
     *
     * @param notice $notice The notice.
     * @return array
     */
    private function export_notice(notice $notice): array {
        $now = di::get(clock::class)->time();
        $state = match (true) {
            $notice->is_over($now) => 'over',
            $notice->is_current($now) => 'current',
            default => 'planned',
        };
        $format = get_string('strftimedatetimeshort', 'langconfig');
        return $notice->export() + [
            'current' => $state === 'current',
            'state' => get_string("noticestate_{$state}", 'theme_kenda'),
            'start' => $notice->timestart ? userdate($notice->timestart, $format) : get_string('noticeatonce', 'theme_kenda'),
            'end' => $notice->timeend ? userdate($notice->timeend, $format) : get_string('noticenoend', 'theme_kenda'),
            'audience' => get_string($notice->visitors ? 'noticeeverybody' : 'noticesignedin', 'theme_kenda'),
            'editurl' => self::get_url('edit', $notice->id),
            'deleteurl' => self::get_url('delete', $notice->id),
        ];
    }

    /**
     * Returns the address for an action.
     *
     * @param string $action edit or delete.
     * @param int $id The notice.
     * @return string
     */
    private static function get_url(string $action, int $id): string {
        return (new url('/theme/kenda/notices.php', ['action' => $action, 'id' => $id]))->out(false);
    }
}
