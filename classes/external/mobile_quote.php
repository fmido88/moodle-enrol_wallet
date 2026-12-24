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

        $quote['canpay'] = $quote['canenrol'];
        $quote['couponerror'] = (string)$couponerror;

        return mobile::export_quote($coursename, $quote);
    }

    /**
     * Return values.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return mobile::get_quote_structure();
    }
}
