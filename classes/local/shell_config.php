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

/**
 * The navigation around a page: what it looks like and what is in it.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class shell_config {
    /** @var string A bar with icons at the side. */
    public const RAIL = 'app_rail';

    /** @var string Links in the bar at the top. */
    public const TOP = 'top_mega_bar';

    /** @var bool[] Parts that can be switched off, with their defaults. */
    public const FEATURES = [
        'breadcrumbs' => true,
        'commandpalette' => true,
        'courseline' => true,
        'coursenext' => true,
        'peek' => true,
        'quickadd' => true,
    ];

    /** @var string[] What the dashboard has below the next step for people who learn. */
    public const CARDS = ['deadlines', 'grades', 'courses', 'goal'];

    /** @var string RAIL or TOP. */
    public readonly string $variant;

    /** @var shell_item[][] The entries of each space. */
    public readonly array $items;

    /** @var string[] The spaces that may be offered, in their order. */
    public readonly array $spaces;

    /** @var bool[] Parts that are switched on or off. */
    public readonly array $features;

    /** @var string[] Words for "My courses" and "Teacher", ready for output as HTML. */
    public readonly array $terms;

    /** @var shell_item[] Pages that the person pinned. */
    public readonly array $pins;

    /** @var shell_item[] Buttons that act on the page. */
    public readonly array $tools;

    /** @var shell_item[] Links for the menu at the top, after the custom menu of the site. */
    public readonly array $menu;

    /** @var bool Whether people who learn get Simple view. */
    public readonly bool $simple;

    /** @var bool Whether Simple view is used anywhere, so that people who teach or manage can look at it. */
    public readonly bool $simplepreview;

    /** @var string How the pages of courses start that did not choose it themselves, one of the constants of course_layout. */
    public readonly string $courselayout;

    /** @var string[] What the dashboard has below the next step, from CARDS. */
    public readonly array $cards;

    /** @var string What plugins show above the content of the page, as HTML. */
    public readonly string $above;

    /**
     * Creates the navigation. Everything that is left out gets a default.
     *
     * @param string $variant RAIL or TOP.
     * @param shell_item[][] $items The entries by space.
     * @param string[] $spaces The spaces that may be offered.
     * @param bool[] $features Parts to switch on or off.
     * @param string[] $terms Words for "My courses" (courses) and "Teacher" (teacher) as HTML.
     * @param shell_item[] $pins Pages that the person pinned.
     * @param shell_item[] $tools Buttons that act on the page.
     * @param shell_item[] $menu Links for the menu at the top. Those with children open a list.
     * @param bool $simple Whether people who learn get Simple view.
     * @param bool $simplepreview Whether Simple view is used anywhere, so that people who teach or manage can look at it.
     * @param string $courselayout How the pages of courses start, one of the constants of course_layout.
     * @param string[] $cards What the dashboard has below the next step, from CARDS.
     * @param string $above What plugins show above the content of the page, as HTML.
     */
    public function __construct(
        string $variant = self::RAIL,
        array $items = [],
        array $spaces = spaces::ALL,
        array $features = [],
        array $terms = [],
        array $pins = [],
        array $tools = [],
        array $menu = [],
        bool $simple = false,
        bool $simplepreview = false,
        string $courselayout = course_layout::PLAIN,
        array $cards = self::CARDS,
        string $above = '',
    ) {
        $this->variant = $variant === self::TOP ? self::TOP : self::RAIL;
        $this->items = $items;
        $this->spaces = array_values(array_intersect($spaces, spaces::ALL));
        $this->features = $features + self::FEATURES;
        $this->terms = $terms + ['courses' => get_string('mycourses'), 'teacher' => get_string('teacher', 'theme_kenda')];
        $this->pins = $pins;
        $this->tools = $tools;
        $this->menu = $menu;
        $this->simple = $simple;
        $this->simplepreview = $simplepreview;
        $this->courselayout = $courselayout;
        $this->cards = array_values(array_intersect(self::CARDS, $cards));
        $this->above = $above;
    }

    /**
     * Returns the navigation with the parts that Simple view has.
     *
     * @return self
     */
    public function for_simple_view(): self {
        return new self(
            self::RAIL,
            $this->items,
            $this->spaces,
            ['commandpalette' => false] + $this->features,
            $this->terms,
            $this->pins,
            $this->tools,
            $this->menu,
            $this->simple,
            $this->simplepreview,
            $this->courselayout,
            $this->cards,
            $this->above,
        );
    }
}
