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
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_wallet\local\utils\mobile;

/**
 * Add the money of a coupon to the wallet of the current user from the Moodle app.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile_coupon extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'coupon' => new external_value(PARAM_RAW, 'The code of the coupon'),
        ]);
    }

    /**
     * Use the coupon.
     *
     * @param  string $coupon
     * @return array
     */
    public static function execute(string $coupon): array {
        ['coupon' => $coupon] = self::validate_parameters(self::execute_parameters(), ['coupon' => $coupon]);
        self::validate_context(system::instance());

        [$status, $message] = mobile::topup_by_coupon($coupon);

        return ['status' => $status, 'message' => $message];
    }

    /**
     * Return values. The texts are plain and can have any character, the script of the app escapes them.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status'  => new external_value(PARAM_BOOL, 'If the money of the coupon is in the wallet'),
            'message' => new external_value(PARAM_RAW, 'What to tell the user'),
        ]);
    }
}
