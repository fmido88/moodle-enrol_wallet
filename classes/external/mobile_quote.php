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

namespace enrol_wallet\external;

use core\context\course as context_course;
use core\context\system;
use core\exception\moodle_exception;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\urls\pages;
use enrol_wallet\local\utils\mobile;

/**
 * The price of a course for the current user, displayed by the Moodle app before the enrolment.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile_quote extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'instanceid' => new external_value(PARAM_INT, 'The id of the wallet enrolment instance'),
            'coupon'     => new external_value(PARAM_RAW, 'The code of a discount coupon', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Get the price. Nothing is charged and the coupon is not used.
     *
     * @param  int    $instanceid
     * @param  string $coupon
     * @return array
     */
    public static function execute(int $instanceid, string $coupon = ''): array {
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['instanceid' => $instanceid, 'coupon' => $coupon]
        );
        self::validate_context(system::instance());

        if (!mobile::can_spend()) {
            throw new moodle_exception('mobile_spenddisabled', 'enrol_wallet');
        }

        $instance = mobile::get_instance($params['instanceid']);
        $coupon = trim($params['coupon']);
        $couponerror = null;

        try {
            if ($coupon !== '') {
                $couponerror = mobile::use_discount_coupon($coupon, (int)$instance->id);
            }
            $quote = mobile::get_quote($instance);
        } finally {
            coupons::unset_session_coupon();
        }

        $course = get_course($instance->courseid);
        $coursename = format_string($course->fullname, true, ['context' => context_course::instance($course->id)]);

        return [
            'coursename'    => mobile::clean_text($coursename),
            'cost'          => $quote['cost'],
            'costafter'     => $quote['costafter'],
            'costtext'      => mobile::format_amount($quote['cost']),
            'costaftertext' => mobile::format_amount($quote['costafter']),
            'balancetext'   => mobile::format_amount($quote['balance']),
            'canenrol'      => $quote['canenrol'],
            'lowbalance'    => $quote['lowbalance'],
            'message'       => $quote['message'],
            'coupons'       => mobile::can_use_coupons(),
            'couponerror'   => $couponerror ?? '',
            'topupurl'      => mobile::can_link_website() ? pages::WALLET->url()->out(false) : '',
        ];
    }

    /**
     * Return values. The texts are plain and can have any character, the script of the app escapes them.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'coursename'    => new external_value(PARAM_RAW, 'The name of the course'),
            'cost'          => new external_value(PARAM_FLOAT, 'The price before discount'),
            'costafter'     => new external_value(PARAM_FLOAT, 'The price after discount'),
            'costtext'      => new external_value(PARAM_TEXT, 'The price before discount with the currency'),
            'costaftertext' => new external_value(PARAM_TEXT, 'The price after discount with the currency'),
            'balancetext'   => new external_value(PARAM_TEXT, 'The balance that can pay for this course, with the currency'),
            'canenrol'      => new external_value(PARAM_BOOL, 'If the user can enrol now'),
            'lowbalance'    => new external_value(PARAM_BOOL, 'If only the balance prevents the enrolment'),
            'message'       => new external_value(PARAM_RAW, 'Why the user cannot enrol, or empty'),
            'coupons'       => new external_value(PARAM_BOOL, 'If a discount coupon can be typed in the app'),
            'couponerror'   => new external_value(PARAM_RAW, 'Why the coupon was refused, or empty'),
            'topupurl'      => new external_value(PARAM_URL, 'The wallet page of the site, empty if the app must not link to it'),
        ]);
    }
}
