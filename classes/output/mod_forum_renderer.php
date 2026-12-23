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

use context_module;
use stdClass;
use theme_kenda\local\shell_builder;
use theme_kenda\local\studios;

/**
 * Renderer of forums. It marks what teachers wrote, and starts the script for discussions.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_forum_renderer extends \mod_forum_renderer {
    use enhancement;

    /** @var string[] Templates with the posts of one discussion. */
    private const DISCUSSIONS = [
        'mod_forum/forum_discussion_posts',
        'mod_forum/forum_discussion_nested_posts',
        'mod_forum/forum_discussion_threaded_posts',
    ];

    #[\Override]
    public function render_from_template($templatename, $context) {
        if (in_array($templatename, self::DISCUSSIONS, true) && $this->page->context instanceof context_module) {
            // Only the preparation can fail here. The forum renders its posts once, with or without the marks.
            $this->enhance(studios::FORUM, function () use ($context): string {
                $teachers = $this->get_teachers($this->page->context);
                $this->mark_teachers(((array) $context)['posts'] ?? [], $teachers, $teachers ? $this->get_mark() : '');
                $this->page->requires->js_call_amd('theme_kenda/forum', 'init');
                return '';
            }, fn() => '');
        }
        return parent::render_from_template($templatename, $context);
    }

    /**
     * Returns who teaches here: people who can see the grades of others, whatever their role is called.
     *
     * @param context_module $context The context of the forum.
     * @return array Anything by the id of the person.
     */
    private function get_teachers(context_module $context): array {
        return get_users_by_capability($context, 'moodle/grade:viewall', 'u.id');
    }

    /**
     * Returns the mark, with the word that the navigation of this page uses.
     *
     * @return string HTML.
     */
    private function get_mark(): string {
        return parent::render_from_template('theme_kenda/forum_teacher', [
            'teacher' => (new shell_builder())->build($this->page)->terms['teacher'],
        ]);
    }

    /**
     * Adds a mark behind the names of teachers.
     *
     * @param stdClass[] $posts Posts, with the replies in them.
     * @param array $teachers Anything by the id of the person.
     * @param string $mark The mark as HTML.
     */
    private function mark_teachers(array $posts, array $teachers, string $mark): void {
        foreach ($posts as $post) {
            if (!empty($post->html['authorsubheading']) && isset($teachers[$post->author->id ?? 0])) {
                $post->html['authorsubheading'] .= ' ' . $mark;
            }
            $this->mark_teachers($post->replies ?? [], $teachers, $mark);
        }
    }
}
