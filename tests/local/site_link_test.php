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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_kenda\output\site_footer;

/**
 * Tests for the links that an administrator writes as text, and for the end of the page.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(site_link::class)]
#[CoversClass(setting_links::class)]
#[CoversClass(site_footer::class)]
final class site_link_test extends \advanced_testcase {
    /**
     * Only addresses of web pages can be used.
     *
     * @param string $address The address.
     * @param bool $expected Whether it can be used.
     */
    #[DataProvider('addresses_provider')]
    public function test_is_address(string $address, bool $expected): void {
        $this->assertSame($expected, site_link::is_address($address));
    }

    /**
     * Addresses.
     *
     * @return array[]
     */
    public static function addresses_provider(): array {
        return [
            'other site' => ['https://example.com/a?b=1', true],
            'this site' => ['/my/', true],
            'script' => ['javascript:alert(1)', false],
            'data' => ['data:text/html,hi', false],
            'without scheme' => ['//example.com', false],
            'backslash' => ['/\\example.com', false],
            'no address' => ['example', false],
            'empty' => ['', false],
        ];
    }

    /**
     * Lines that cannot be used are left out, and the setting refuses them.
     */
    public function test_lines(): void {
        global $CFG;

        require_once("{$CFG->libdir}/adminlib.php");
        $text = "Legal notice | https://example.com/legal\r\n\nA & <i>B</i>|/a.php\nOnly a name";
        $this->assertSame([
            ['name' => 'Legal notice', 'url' => 'https://example.com/legal'],
            ['name' => 'A &amp; B', 'url' => 'https://www.example.com/moodle/a.php'],
        ], site_link::parse($text));
        $this->assertCount(site_link::LIMIT, site_link::parse(str_repeat("Name|/a.php\n", 20)));

        $setting = new setting_links('theme_kenda/footerlinks', '', '', '');
        $this->assertStringContainsString('Only a name', $setting->validate($text));
        $this->assertTrue($setting->validate('Name|/a.php'));
        $this->assertTrue($setting->validate(''));
    }

    /**
     * The end of the page has what the site offers.
     */
    public function test_footer(): void {
        global $CFG, $PAGE;

        $this->resetAfterTest();
        $output = $PAGE->get_renderer('core');
        $get = fn() => (new site_footer())->export_for_template($output);
        set_config('showdataretentionsummary', 0, 'tool_dataprivacy');
        set_config('supportavailability', CONTACT_SUPPORT_DISABLED);
        $this->assertFalse($get()['haslinks']);

        set_config('supportavailability', CONTACT_SUPPORT_ANYONE);
        set_config('showdataretentionsummary', 1, 'tool_dataprivacy');
        set_config('footerlinks', 'Accessibility|/a.php', 'theme_kenda');
        $CFG->sitepolicyhandler = 'tool_policy';
        $data = $get();
        $this->assertStringContainsString('contactsitesupport.php', $data['support']);
        $this->assertSame(['Policies', 'Data retention summary', 'Accessibility'], array_column($data['links'], 'name'));

        // Without the plugin for policies, there can be an address, and another one for guests.
        $CFG->sitepolicyhandler = '';
        $CFG->sitepolicy = 'https://example.com/policy';
        $CFG->sitepolicyguest = '';
        $this->assertNotContains('Policies', array_column($get()['links'], 'name'));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame('https://example.com/policy', $get()['links'][0]['url']);
    }
}
