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

use auth_plugin_base;

/**
 * The way to sign in that comes first on the login page.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sign_in {
    /** @var string Setting with the name of the login. */
    public const SETTING = 'signinmain';

    /**
     * Returns the logins of other systems that the site offers, for the setting.
     *
     * @return string[] Names by name, first the form of Moodle.
     */
    public static function get_choices(): array {
        $choices = ['' => get_string('signinform', 'theme_kenda')];
        try {
            foreach (auth_plugin_base::get_identity_providers(get_enabled_auth_plugins()) as $provider) {
                $choices[(string) $provider['name']] = (string) $provider['name'];
            }
        } catch (\Throwable $e) {
            debugging("The ways to sign in are not known: {$e->getMessage()}", DEBUG_DEVELOPER, $e->getTrace());
        }
        $current = self::get_main();
        return $choices + [$current => get_string('signingone', 'theme_kenda', $current)];
    }

    /**
     * Returns the name of the login that comes first.
     *
     * @return string Empty for the form of Moodle.
     */
    public static function get_main(): string {
        return (string) get_config('theme_kenda', self::SETTING);
    }

    /**
     * Takes the main login out of the data for the login page.
     *
     * @param \stdClass $data The data of the template core/loginform. It is only changed if the login is there.
     * @return array|null The login with name, url and iconurl. Null if the page stays as it is.
     */
    public static function take_main(\stdClass $data): ?array {
        $main = self::get_main();
        // Somebody who allows another program to sign in for them has to see which one it is first.
        if ($main === '' || !features::is_enabled('signin') || !empty($data->hasoauth2client)) {
            return null;
        }
        foreach ($data->identityproviders as $index => $provider) {
            $provider = (array) $provider;
            if ((string) $provider['name'] === $main) {
                unset($data->identityproviders[$index]);
                $data->identityproviders = array_values($data->identityproviders);
                $data->hasidentityproviders = (bool) $data->identityproviders;
                // The page would scroll past the button, or read out the field first.
                $data->autofocusform = false;
                return $provider;
            }
        }
        return null;
    }
}
