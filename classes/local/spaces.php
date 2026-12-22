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

use cache;
use moodle_page;

/**
 * Spaces: views of the navigation for learning, teaching and administration.
 *
 * A space never grants or hides access. Only spaces that are of use to the person are offered.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class spaces {
    /** @var string[] All spaces. The position is the number of the keyboard shortcut. */
    public const ALL = ['learning', 'teaching', 'admin'];

    /** @var string[] Icons of the spaces. */
    public const ICONS = ['learning' => 'i/course', 'teaching' => 'i/users', 'admin' => 'i/settings'];

    /** @var string User preference with the chosen space. */
    public const PREFERENCE = 'theme_kenda_space';

    /**
     * Returns the spaces that are of use to the current person.
     *
     * @param moodle_page $page The page.
     * @param string[] $allowed The spaces that the site uses.
     * @return string[]
     */
    public function get_available(moodle_page $page, array $allowed = self::ALL): array {
        if (!isloggedin() || isguestuser()) {
            return [];
        }
        // Someone who looks at a course in another role wants to see what people with that role see.
        if (is_role_switched($page->course->id)) {
            return ['learning'];
        }

        $available = array_filter($allowed, fn(string $space) => match ($space) {
            'teaching' => $this->is_teaching(),
            'admin' => (bool) $page->primarynav->get('siteadminnode'),
            default => true,
        });
        return array_values($available) ?: ['learning'];
    }

    /**
     * Returns the space that the current person chose.
     *
     * @param string[] $available The spaces that are offered.
     * @return string The space, or the first one if there is no choice that counts.
     */
    public function get_current(array $available): string {
        $space = (string) get_user_preferences(self::PREFERENCE, '');
        return in_array($space, $available, true) ? $space : ($available[0] ?? 'learning');
    }

    /**
     * Remembers the space that the current person chose.
     *
     * @param string $space The space.
     */
    public function choose(string $space): void {
        set_user_preference(self::PREFERENCE, $space);
    }

    /**
     * Tells whether the current person teaches in any course. The answer is kept for a few minutes.
     *
     * A switched role changes the answer, so there is one for every combination of them.
     *
     * @return bool
     */
    private function is_teaching(): bool {
        global $USER;

        $cache = cache::make('theme_kenda', 'teaching');
        $key = $USER->id . '_' . sha1(json_encode($USER->access['rsw'] ?? []));
        $teaching = $cache->get($key);
        if ($teaching === false) {
            $teaching = (new course_list())->is_teaching() ? 1 : 0;
            $cache->set($key, $teaching);
        }
        return (bool) $teaching;
    }
}
