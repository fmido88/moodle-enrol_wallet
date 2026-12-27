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
use core\lock\lock_config;
use core_course_category;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_wallet\local\config;
use enrol_wallet\local\coupons\areas\enrol as enrol_area;
use enrol_wallet\local\coupons\areas\topup as topup_area;
use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\urls\pages;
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
     * Seconds in which the same coupon typed again by the same user is a repeated request, not another use.
     * @var int
     */
    public const REPEAT_TIME = 60;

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
     * Keep only the lists of a html and make the rest plain text, escaped. The words between the conditions of an offer are
     * left out: in the app each condition is a line of the list.
     *
     * @param  string|null $html
     * @return string safe html, to be printed as it is.
     */
    public static function clean_list(?string $html): string {
        $html = preg_replace('/<li class="enrol-wallet-offer-join".*?<\/li>/s', '', (string)$html);
        $parts = preg_split('/<(\/?(?:ul|li))\b[^>]*>/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $clean = '';
        $open = [];

        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                $clean .= s(self::clean_text($part));
                continue;
            }

            $tag = strtolower($part);

            if ($tag[0] !== '/') {
                $open[] = $tag;
            } else if (array_pop($open) !== substr($tag, 1)) {
                // The app cannot show a page with a tag that is not closed well.
                return s(self::clean_text($html));
            }
            $clean .= "<$tag>";
        }

        return $open ? s(self::clean_text($html)) : $clean;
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
     * A script of the app with its strings and the common functions.
     *
     * @param  string[] $files   the scripts of the page, as paths in the directory of the site.
     * @param  string[] $names   the strings of enrol_wallet that they use, without "mobile_".
     * @param  string[] $strings other values for the scripts by name. A "%a%" is replaced by the script.
     * @return string
     */
    public static function get_script(array $files, array $names, array $strings = []): string {
        global $CFG;

        $strings['cancel'] = get_string('cancel');

        foreach ($names as $name) {
            $strings[$name] = get_string('mobile_' . $name, 'enrol_wallet', '%a%');
        }

        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
        $files = ['/enrol/wallet/mobile/common.js', '/enrol/wallet/mobile/pay.js', ...$files];

        return 'const WALLET_STRINGS = ' . json_encode($strings, $flags) . ";\n"
            . implode("\n", array_map(fn($file) => file_get_contents($CFG->dirroot . $file), $files));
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
     * @param  int         $areaid the id of the enrolment instance, the activity or the section.
     * @param  int         $area   what the coupon is used for: a wallet enrolment by default.
     * @return string|null the error, or null if the coupon was accepted.
     */
    public static function use_discount_coupon(string $code, int $areaid, int $area = enrol_area::AREA): ?string {
        if (!self::can_use_coupons()) {
            return get_string('mobile_couponsdisabled', 'enrol_wallet');
        }

        $code = coupons::resolve_code($code);
        $coupon = new coupons($code);
        $valid = $coupon->validate_coupon($area, $areaid);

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
     * Add the money of a coupon to the wallet of the current user.
     *
     * Phones repeat a request when the network is slow, so the same code is not used again at once: a coupon that can be
     * used many times would lose a use, and one that can be used one time would look refused although it was accepted.
     *
     * @param  string $code
     * @return array  if the money is in the wallet (bool), and the message for the user.
     */
    public static function topup_by_coupon(string $code): array {
        global $DB, $USER;

        if (!self::can_use_coupons()) {
            return [false, get_string('mobile_couponsdisabled', 'enrol_wallet')];
        }

        $code = coupons::resolve_code($code);

        if ($code === '') {
            return [false, get_string('coupon_notexist', 'enrol_wallet')];
        }

        $lock = lock_config::get_lock_factory('enrol_wallet')->get_lock("mobile_coupon_{$USER->id}", 10);

        if (!$lock) {
            return [false, get_string('mobile_couponerror', 'enrol_wallet')];
        }

        try {
            $repeated = $DB->record_exists_select(
                'enrol_wallet_coupons_usage',
                'code = :code AND userid = :userid AND area = :area AND timeused > :since',
                [
                    'code'   => $code,
                    'userid' => $USER->id,
                    'area'   => topup_area::AREA,
                    'since'  => timedate::time() - self::REPEAT_TIME,
                ]
            );

            if ($repeated) {
                return [true, get_string('mobile_couponrepeated', 'enrol_wallet')];
            }

            $coupon = new coupons($code);
            $valid = $coupon->validate_coupon(topup_area::AREA);

            if ($valid !== true) {
                $nothere = $valid === get_string('coupon_applynothere', 'enrol_wallet');
                $message = $nothere && $coupon->coupon->is_discount_coupon()
                    ? get_string('mobile_couponisdiscount', 'enrol_wallet')
                    : (string)$valid;

                return [false, self::clean_text($message) ?: get_string('coupon_notexist', 'enrol_wallet')];
            }

            if (!$coupon->apply_coupon(topup_area::AREA)) {
                // The coupon was used up by another request, or the money was not added.
                $error = $coupon->is_valid() ? '' : (string)$coupon->get_error();

                return [false, self::clean_text($error) ?: get_string('mobile_couponerror', 'enrol_wallet')];
            }

            return [true, get_string('mobile_couponadded', 'enrol_wallet', self::format_amount($coupon->get_value()))];
        } finally {
            $lock->release();
        }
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
     * A price as an answer to the app, see get_quote_structure().
     *
     * @param  string $name  what is paid for, formatted as html.
     * @param  array  $quote cost, costafter, balance (floats), canpay, lowbalance (bool), message and couponerror
     * @return array
     */
    public static function export_quote(string $name, array $quote): array {
        return [
            'name'          => self::clean_text($name),
            'cost'          => $quote['cost'],
            'costafter'     => $quote['costafter'],
            'costtext'      => self::format_amount($quote['cost']),
            'costaftertext' => self::format_amount($quote['costafter']),
            'balancetext'   => self::format_amount($quote['balance']),
            'canpay'        => $quote['canpay'],
            'lowbalance'    => $quote['lowbalance'],
            'message'       => $quote['message'],
            'coupons'       => self::can_use_coupons(),
            'couponerror'   => $quote['couponerror'],
            'topupurl'      => self::can_link_website() ? pages::WALLET->url()->out(false) : '',
        ];
    }

    /**
     * The answer of the web services that give a price to the app. The texts are plain and can have any character, the
     * script of the app escapes them.
     *
     * @return external_single_structure
     */
    public static function get_quote_structure(): external_single_structure {
        return new external_single_structure([
            'name'          => new external_value(PARAM_RAW, 'What is paid for'),
            'cost'          => new external_value(PARAM_FLOAT, 'The price before discount'),
            'costafter'     => new external_value(PARAM_FLOAT, 'The price after discount'),
            'costtext'      => new external_value(PARAM_TEXT, 'The price before discount with the currency'),
            'costaftertext' => new external_value(PARAM_TEXT, 'The price after discount with the currency'),
            'balancetext'   => new external_value(PARAM_TEXT, 'The balance that can pay for it, with the currency'),
            'canpay'        => new external_value(PARAM_BOOL, 'If the user can pay now'),
            'lowbalance'    => new external_value(PARAM_BOOL, 'If only the balance prevents the payment'),
            'message'       => new external_value(PARAM_RAW, 'Why the user cannot pay, or empty'),
            'coupons'       => new external_value(PARAM_BOOL, 'If a discount coupon can be typed in the app'),
            'couponerror'   => new external_value(PARAM_RAW, 'Why the coupon was refused, or empty'),
            'topupurl'      => new external_value(PARAM_URL, 'The wallet page of the site, empty if the app must not link to it'),
        ]);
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
