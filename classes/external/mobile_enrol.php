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

use core\context\system;
use core\exception\moodle_exception;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\utils\mobile;
use enrol_wallet_plugin;
use stdClass;

/**
 * Enrol the current user from the Moodle app and pay from the wallet.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile_enrol extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'instanceid'   => new external_value(PARAM_INT, 'The id of the wallet enrolment instance'),
            'expectedcost' => new external_value(PARAM_FLOAT, 'The price after discount that the user confirmed'),
            'coupon'       => new external_value(PARAM_TEXT, 'The code of a discount coupon', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Charge the wallet and enrol the user. Nothing is charged if the price is not the one that the user confirmed.
     *
     * @param  int    $instanceid
     * @param  float  $expectedcost
     * @param  string $coupon
     * @return array
     */
    public static function execute(int $instanceid, float $expectedcost, string $coupon = ''): array {
        global $USER;

        $params = self::validate_parameters(
            self::execute_parameters(),
            ['instanceid' => $instanceid, 'expectedcost' => $expectedcost, 'coupon' => $coupon]
        );
        self::validate_context(system::instance());

        if (!mobile::can_spend()) {
            throw new moodle_exception('mobile_spenddisabled', 'enrol_wallet');
        }

        $instance = mobile::get_instance($params['instanceid']);
        $result = self::enrol($instance, $params['expectedcost'], trim($params['coupon']));

        // Phones repeat a request when the network is slow. The first one did it, so tell the app that the user is in.
        if (!$result['status'] && enrol_wallet_plugin::get_plugin()->has_running_enrolment((int)$instance->id, (int)$USER->id)) {
            return ['status' => true, 'message' => ''];
        }

        return $result;
    }

    /**
     * Check the coupon and the price, then charge and enrol.
     *
     * @param  stdClass $instance
     * @param  float    $expectedcost
     * @param  string   $coupon
     * @return array    status and message
     */
    private static function enrol(stdClass $instance, float $expectedcost, string $coupon): array {
        global $USER;

        try {
            if ($coupon !== '') {
                $error = mobile::use_discount_coupon($coupon, (int)$instance->id);

                if ($error !== null) {
                    return ['status' => false, 'message' => $error];
                }
            }

            $quote = mobile::get_quote($instance);

            if (!$quote['canenrol']) {
                return ['status' => false, 'message' => $quote['message']];
            }

            if (abs($quote['costafter'] - $expectedcost) >= 0.005) {
                return ['status' => false, 'message' => get_string('mobile_pricechanged', 'enrol_wallet')];
            }

            $enrolled = enrol_wallet_plugin::get_plugin()->enrol_self($instance, $USER) === true;
        } catch (moodle_exception $e) {
            if ($e->errorcode !== 'coupon_used_up') {
                throw $e;
            }

            return ['status' => false, 'message' => $e->getMessage()];
        } finally {
            coupons::unset_session_coupon();
        }

        return [
            'status'  => $enrolled,
            'message' => $enrolled ? '' : get_string('canntenrol', 'enrol_wallet'),
        ];
    }

    /**
     * Return values.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status'  => new external_value(PARAM_BOOL, 'If the user is enrolled'),
            'message' => new external_value(PARAM_TEXT, 'Why the user was not enrolled, or empty'),
        ]);
    }
}
