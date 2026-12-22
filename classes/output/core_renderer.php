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

/**
 * Core renderer of the theme.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /** @var string[] Body class for each layout file of this theme. */
    private const LAYOUT_CLASSES = [
        'workspace.php' => 'kenda-workspace',
        'exam.php' => 'kenda-exam',
    ];

    /**
     * Returns the attributes of the body tag, with classes that tell which Kenda layout is shown.
     *
     * Pages with a layout inherited from Boost only get the general class.
     *
     * @param string|array $additionalclasses Any additional classes to give the body tag.
     * @return string
     */
    public function body_attributes($additionalclasses = []) {
        if (!is_array($additionalclasses)) {
            $additionalclasses = explode(' ', $additionalclasses);
        }

        $additionalclasses[] = 'kenda';
        $file = $this->page->theme->layouts[$this->page->pagelayout]['file'] ?? '';
        if (isset(self::LAYOUT_CLASSES[$file])) {
            $additionalclasses[] = self::LAYOUT_CLASSES[$file];
        }

        return parent::body_attributes($additionalclasses);
    }
}
