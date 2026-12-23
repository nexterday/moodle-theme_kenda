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

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_kenda\local\course_layout;
use theme_kenda\local\features;
use theme_kenda\local\studios;

/**
 * Tests for the upgrade steps.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversFunction('xmldb_theme_kenda_upgrade')]
final class upgrade_test extends \advanced_testcase {
    /**
     * Sites with additions get the new ones, sites without any stay without. Then each has a switch of its own.
     *
     * @param string|null $before The setting before, null if it was never saved.
     * @param string $after The ones that are on after the upgrade.
     */
    #[DataProvider('studios_provider')]
    public function test_additions(?string $before, string $after): void {
        global $CFG;

        require_once("{$CFG->libdir}/upgradelib.php");
        require_once("{$CFG->dirroot}/theme/kenda/db/upgrade.php");
        $this->resetAfterTest();
        set_config('studios', $before, 'theme_kenda');
        set_config('version', 2026122206, 'theme_kenda');

        $this->assertTrue(xmldb_theme_kenda_upgrade(2026122206));
        $this->assertSame($after, implode(',', array_filter(studios::ALL, studios::is_enabled(...))));
        $this->assertFalse(get_config('theme_kenda', 'studios'));
    }

    /**
     * The table for the layouts of courses is created once.
     */
    public function test_table(): void {
        global $CFG, $DB;

        require_once("{$CFG->libdir}/upgradelib.php");
        require_once("{$CFG->dirroot}/theme/kenda/db/upgrade.php");
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        course_layout::set_choice((int) $course->id, course_layout::BOARD);
        set_config('version', 2026122208, 'theme_kenda');

        $this->assertTrue(xmldb_theme_kenda_upgrade(2026122208));
        $this->assertSame(course_layout::BOARD, course_layout::get_choice((int) $course->id));
        $this->assertSame([], $DB->get_manager()->check_database_schema(
            $DB->get_manager()->get_install_xml_schema(),
            ['extratables' => false],
        )['theme_kenda_courses'] ?? []);
    }

    /**
     * The preference for keyboard shortcuts is gone, and the focus view does not open by itself any more.
     */
    public function test_removals(): void {
        global $CFG, $DB;

        require_once("{$CFG->libdir}/upgradelib.php");
        require_once("{$CFG->dirroot}/theme/kenda/db/upgrade.php");
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        set_user_preference('theme_kenda_shortcuts', 1, $user);
        set_user_preference('theme_kenda_space', 'learning', $user);
        set_config('stagemodes', '{"lti":"off","page":"always","quiz":"auto"}', 'theme_kenda');
        set_config('version', 2026122209, 'theme_kenda');

        $this->assertTrue(xmldb_theme_kenda_upgrade(2026122209));
        $this->assertFalse($DB->record_exists('user_preferences', ['name' => 'theme_kenda_shortcuts']));
        $this->assertTrue($DB->record_exists('user_preferences', ['name' => 'theme_kenda_space']));
        $this->assertSame('{"lti":"off"}', get_config('theme_kenda', 'stagemodes'));
    }

    /**
     * What a site had changed stays, and everything else can follow a preset. The new tables fit their description.
     */
    public function test_features(): void {
        global $CFG, $DB;

        require_once("{$CFG->libdir}/upgradelib.php");
        require_once("{$CFG->dirroot}/theme/kenda/db/upgrade.php");
        $this->resetAfterTest();
        foreach (['home' => '1', 'weeklygoal' => '0', 'celebrate' => '1', 'simpleview' => '1'] as $name => $value) {
            set_config($name, $value, 'theme_kenda');
        }
        $manager = $DB->get_manager();
        $manager->drop_table(new \xmldb_table('theme_kenda_notices'));
        $manager->drop_table(new \xmldb_table('theme_kenda_updates'));
        set_config('version', 2026122302, 'theme_kenda');

        $this->assertTrue(xmldb_theme_kenda_upgrade(2026122302));
        $names = ['home', 'weeklygoal', 'celebrate', 'simpleview', 'studio_quiz'];
        $this->assertSame(['', '0', '', '1', ''], array_map(features::get_choice(...), $names));
        $errors = $manager->check_database_schema($manager->get_install_xml_schema(), ['extratables' => false]);
        $this->assertSame([], $errors['theme_kenda_notices'] ?? []);
        $this->assertSame([], $errors['theme_kenda_updates'] ?? []);
    }

    /**
     * Settings before and after the upgrade.
     *
     * @return array[]
     */
    public static function studios_provider(): array {
        return [
            'everything' => ['quiz,assign,forum', 'quiz,assign,forum,reader,course,form'],
            'one' => ['forum', 'forum,reader,course,form'],
            'nothing' => ['', ''],
            'never saved' => [null, 'quiz,assign,forum,reader,course,form'],
            'reader already' => ['quiz,reader', 'quiz,reader,course,form'],
        ];
    }
}
