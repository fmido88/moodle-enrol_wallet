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

use core\context\system;
use core\exception\moodle_exception;
use core\lock\lock_config;
use core_user;
use enrol_wallet\form\transfer_form;
use enrol_wallet\local\config;
use enrol_wallet\local\wallet\balance_op;
use stdClass;

/**
 * Send balance to another user from the Moodle app, with the rules of the transfer form of the website.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile_transfer {
    /**
     * Seconds in which the same transfer is a repeated request of the phone, not another transfer.
     * @var int
     */
    public const REPEAT_TIME = 60;

    /**
     * Can the current user transfer balance in the app?
     * @return bool
     */
    public static function is_allowed(): bool {
        return mobile::can_spend()
            && !empty(config::make()->transfer_enabled)
            && !isguestuser()
            && has_capability('enrol/wallet:transfer', system::instance());
    }

    /**
     * The only users that a parent can send to, null for the users who can send to anyone.
     *
     * @return string[]|null names by email.
     */
    public static function get_receivers(): ?array {
        global $USER;

        if (!(new transfer_form())->parent) {
            return null;
        }

        $receivers = [];

        foreach (auth_parent_get_children($USER) as $childid) {
            $child = core_user::get_user($childid);
            $receivers[$child->email] = fullname($child);
        }

        return $receivers;
    }

    /**
     * Check a transfer, and do it if the user confirmed what will be taken.
     *
     * @param  string     $email    of the receiver.
     * @param  float      $amount
     * @param  int        $category 0 for the main balance.
     * @param  float|null $expected what the user confirmed to be taken from the wallet, null to only check.
     * @return array      status (bool), message, debit and credit (floats)
     */
    public static function transfer(string $email, float $amount, int $category, ?float $expected): array {
        global $USER;

        if (!self::is_allowed()) {
            throw new moodle_exception('transfer_notenabled', 'enrol_wallet');
        }

        $data = (object)['email' => trim($email), 'amount' => round($amount, 2), 'category' => $category];
        $lock = lock_config::get_lock_factory('enrol_wallet')->get_lock("mobile_transfer_{$USER->id}", 10);

        if (!$lock) {
            return self::result(false, get_string('mobile_transfererror', 'enrol_wallet'));
        }

        try {
            $form = new transfer_form();
            [$debit, $credit] = array_map(fn($value) => round($value, 5), $form->get_debit_credit($data->amount));

            if ($expected !== null && self::is_repeated($data->email, $credit)) {
                return self::result(true, get_string('mobile_transferrepeated', 'enrol_wallet'), $debit, $credit);
            }

            $receivers = self::get_receivers();
            $errors = $form->validation((array)$data, []);

            if ($receivers !== null && !\array_key_exists($data->email, $receivers)) {
                $errors['email'] = get_string('usernotfound', 'enrol_wallet', $data->email);
            }

            if ($errors) {
                return self::result(false, mobile::clean_text(reset($errors)), $debit, $credit);
            }

            if ($expected === null) {
                return self::result(true, '', $debit, $credit);
            }

            if (abs($expected - $debit) >= 0.005) {
                return self::result(false, get_string('mobile_pricechanged', 'enrol_wallet'), $debit, $credit);
            }

            return self::send($data, $debit, $credit);
        } finally {
            $lock->release();
        }
    }

    /**
     * Move the money.
     *
     * @param  stdClass $data
     * @param  float    $debit
     * @param  float    $credit
     * @return array
     */
    protected static function send(stdClass $data, float $debit, float $credit): array {
        $op = new balance_op(0, $data->category);

        try {
            $message = $op->transfer_to_other($data);
        } catch (moodle_exception $e) {
            $message = $e->getMessage();
        }

        return self::result($op->is_transferred(), mobile::clean_text($message), $debit, $credit);
    }

    /**
     * Did the receiver get the same amount from the current user a moment ago?
     *
     * @param  string $email
     * @param  float  $credit
     * @return bool
     */
    protected static function is_repeated(string $email, float $credit): bool {
        global $DB, $USER;

        $receiver = core_user::get_user_by_email($email, 'id');

        return $receiver && $DB->record_exists_select(
            'enrol_wallet_transactions',
            'userid = :receiver AND type = :type AND opby = :by AND thingid = :sender AND timecreated > :since
             AND amount > :min AND amount < :max',
            [
                'receiver' => $receiver->id,
                'type'     => balance_op::CREDIT,
                'by'       => balance_op::C_TRANSFER,
                'sender'   => $USER->id,
                'since'    => timedate::time() - self::REPEAT_TIME,
                'min'      => $credit - 0.005,
                'max'      => $credit + 0.005,
            ]
        );
    }

    /**
     * The answer for the app.
     *
     * @param  bool   $status
     * @param  string $message
     * @param  float  $debit
     * @param  float  $credit
     * @return array
     */
    protected static function result(bool $status, string $message, float $debit = 0, float $credit = 0): array {
        return ['status' => $status, 'message' => $message, 'debit' => $debit, 'credit' => $credit];
    }
}
