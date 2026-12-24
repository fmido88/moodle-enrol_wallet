<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace enrol_wallet\local\utils;

use core\exception\moodle_exception;
use core_course_category;
use enrol_wallet\local\config;
use enrol_wallet\local\coupons\areas\enrol as enrol_area;
use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\wallet\balance;
use enrol_wallet_plugin;
use stdClass;

/**
 * What the Moodle app may do with the wallet, and the price of a course for the app.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /**
     * Can the balance be spent inside the app?
     * @return bool
     */
    public static function can_spend(): bool {
        return enrol_is_enabled('wallet') && !empty(config::make()->mobile_spend);
    }

    /**
     * Can coupons be used inside the app?
     * @return bool
     */
    public static function can_use_coupons(): bool {
        return !empty(config::make()->mobile_coupons) && coupons::is_enabled();
    }

    /**
     * May the app show links to the pages of the site where the wallet is topped up?
     * @return bool
     */
    public static function can_link_website(): bool {
        return !empty(config::make()->mobile_weblink);
    }

    /**
     * How the app enrols in the courses with a wallet enrolment: "self" is inside the app, "browser" opens the enrolment
     * page of the site, and null means the app does not offer it.
     *
     * @return string|null
     */
    public static function get_enrolment_action(): ?string {
        return match (true) {
            self::can_spend()        => 'self',
            self::can_link_website() => 'browser',
            default                  => null,
        };
    }

    /**
     * The list of app add-ons is cached by Moodle: build it again after a change of the settings.
     * @return void
     */
    public static function settings_updated(): void {
        \cache::make('tool_mobile', 'plugininfo')->purge();
    }

    /**
     * Plain text for the app. The curly brackets are removed: the app compiles the pages as templates.
     *
     * @param  string|null $text
     * @return string
     */
    public static function clean_text(?string $text): string {
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', (string)$text)), ENT_QUOTES);

        return trim(preg_replace('/\s+/u', ' ', str_replace(['{', '}'], '', $text)));
    }

    /**
     * What a method of the app returns. The app compiles the html as an Angular template, where "@" starts a block: an email
     * address in a text would break the whole page.
     *
     * @param  string $html
     * @param  string $javascript
     * @return array
     */
    public static function page(string $html, string $javascript = ''): array {
        return [
            'templates'  => [['id' => 'main', 'html' => str_replace('@', '&#64;', $html)]],
            'javascript' => $javascript,
            'otherdata'  => [],
            'files'      => [],
        ];
    }

    /**
     * Format an amount with the currency of the wallet.
     *
     * @param  float  $amount
     * @return string
     */
    public static function format_amount(float $amount): string {
        return trim(format_float($amount, 2) . ' ' . self::clean_text(config::make()->currency));
    }

    /**
     * Get an enabled wallet instance of a course that the current user may see.
     *
     * @param  int      $instanceid
     * @return stdClass
     */
    public static function get_instance(int $instanceid): stdClass {
        global $DB;

        $params = ['id' => $instanceid, 'enrol' => 'wallet', 'status' => ENROL_INSTANCE_ENABLED];
        $instance = $DB->get_record('enrol', $params);

        if (!$instance) {
            throw new moodle_exception('canntenrol', 'enrol_wallet');
        }

        if (!core_course_category::can_view_course_info(get_course($instance->courseid))) {
            throw new moodle_exception('coursehidden');
        }

        return $instance;
    }

    /**
     * Use a discount coupon for the rest of this request. The website keeps the coupon in the session, but each call from
     * the app is alone. The caller must call coupons::unset_session_coupon() at the end.
     *
     * @param  string      $code
     * @param  int         $instanceid
     * @return string|null the error, or null if the coupon was accepted.
     */
    public static function use_discount_coupon(string $code, int $instanceid): ?string {
        if (!self::can_use_coupons()) {
            return get_string('mobile_couponsdisabled', 'enrol_wallet');
        }

        $code = coupons::resolve_code($code);
        $coupon = new coupons($code);
        $valid = $coupon->validate_coupon(enrol_area::AREA, $instanceid);

        if ($valid !== true) {
            return self::clean_text(\is_string($valid) ? $valid : get_string('coupon_notexist', 'enrol_wallet'));
        }

        if (!$coupon->coupon->is_discount_coupon()) {
            return get_string('mobile_coupondiscountonly', 'enrol_wallet');
        }

        coupons::set_session_coupon($code);

        return null;
    }

    /**
     * The price of a course for the current user and if the user can enrol now.
     *
     * @param  stdClass $instance
     * @return array cost, costafter, balance, missing (floats), canenrol, lowbalance (bool) and message
     */
    public static function get_quote(stdClass $instance): array {
        global $USER;

        $plugin = enrol_wallet_plugin::get_plugin();
        // Calculate the price first: can_self_enrol() uses the last price, which may be without the coupon.
        $costafter = (float)$plugin->get_cost_after_discount($USER->id, $instance, true);
        $status = $plugin->can_self_enrol($instance);
        $balance = balance::create_from_instance($instance)->get_valid_balance();
        $lowbalance = self::is_low_balance($status);
        $missing = $lowbalance ? max(0, $costafter - $balance) : 0;

        $message = match (true) {
            $status === true => '',
            $lowbalance      => get_string('mobile_missing', 'enrol_wallet', self::format_amount($missing)),
            default          => self::clean_text((string)$status) ?: get_string('canntenrol', 'enrol_wallet'),
        };

        return [
            'cost'       => (float)$instance->cost,
            'costafter'  => $costafter,
            'balance'    => $balance,
            'missing'    => $missing,
            'canenrol'   => $status === true,
            'lowbalance' => $lowbalance,
            'message'    => $message,
        ];
    }

    /**
     * Is the balance the only thing that prevents the enrolment?
     *
     * @param  mixed $status the result of enrol_wallet_plugin::can_self_enrol()
     * @return bool
     */
    public static function is_low_balance(mixed $status): bool {
        $codes = [enrol_wallet_plugin::INSUFFICIENT_BALANCE, enrol_wallet_plugin::INSUFFICIENT_BALANCE_DISCOUNTED];

        return \in_array($status, $codes, true);
    }
}
