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
use enrol_wallet\local\utils\mobile_transfer as transfer;

/**
 * Send balance of the current user to another user from the Moodle app.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile_transfer extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'email'    => new external_value(PARAM_RAW, 'The email address of the receiver'),
            'amount'   => new external_value(PARAM_FLOAT, 'The amount to send'),
            'category' => new external_value(PARAM_INT, 'The category of the balance, 0 for the main balance', VALUE_DEFAULT, 0),
            'confirm'  => new external_value(PARAM_BOOL, 'Send it. If false, it is only checked', VALUE_DEFAULT, false),
            'expected' => new external_value(PARAM_FLOAT, 'What the user confirmed to be taken', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Check or send.
     *
     * @param  string $email
     * @param  float  $amount
     * @param  int    $category
     * @param  bool   $confirm
     * @param  float  $expected
     * @return array
     */
    public static function execute(
        string $email,
        float $amount,
        int $category = 0,
        bool $confirm = false,
        float $expected = 0
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'email'    => $email,
            'amount'   => $amount,
            'category' => $category,
            'confirm'  => $confirm,
            'expected' => $expected,
        ]);
        self::validate_context(system::instance());

        $result = transfer::transfer(
            $params['email'],
            $params['amount'],
            $params['category'],
            $params['confirm'] ? $params['expected'] : null
        );

        return $result + [
            'debittext'  => mobile::format_amount($result['debit']),
            'credittext' => mobile::format_amount($result['credit']),
        ];
    }

    /**
     * Return values. The message is plain and can have any character, the script of the app escapes it.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status'     => new external_value(PARAM_BOOL, 'If it can be sent, or was sent'),
            'message'    => new external_value(PARAM_RAW, 'What to tell the user'),
            'debit'      => new external_value(PARAM_FLOAT, 'What is taken from the wallet, with the fee'),
            'credit'     => new external_value(PARAM_FLOAT, 'What the receiver gets'),
            'debittext'  => new external_value(PARAM_TEXT, 'The debit with the currency'),
            'credittext' => new external_value(PARAM_TEXT, 'The credit with the currency'),
        ]);
    }
}
