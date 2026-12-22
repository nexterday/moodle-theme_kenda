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
     * Sites with additions get the reader, sites without any stay without.
     *
     * @param string|null $before The setting before, null if it was never saved.
     * @param string|false $after The setting after.
     */
    #[DataProvider('studios_provider')]
    public function test_reader_is_added(?string $before, string|false $after): void {
        global $CFG;

        require_once("{$CFG->libdir}/upgradelib.php");
        require_once("{$CFG->dirroot}/theme/kenda/db/upgrade.php");
        $this->resetAfterTest();
        set_config('studios', $before, 'theme_kenda');
        set_config('version', 2026122206, 'theme_kenda');

        $this->assertTrue(xmldb_theme_kenda_upgrade(2026122206));
        $this->assertSame($after, get_config('theme_kenda', 'studios'));
    }

    /**
     * Settings before and after the upgrade.
     *
     * @return array[]
     */
    public static function studios_provider(): array {
        return [
            'everything' => ['quiz,assign,forum', 'quiz,assign,forum,reader'],
            'one' => ['forum', 'forum,reader'],
            'nothing' => ['', ''],
            'never saved' => [null, false],
            'done already' => ['quiz,reader', 'quiz,reader'],
        ];
    }
}
