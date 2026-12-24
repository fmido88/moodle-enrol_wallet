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

namespace enrol_wallet\local\wallet;

use enrol_wallet\event\transactions_triggered;
use enrol_wallet\exception\debit_exception;
use enrol_wallet\exception\negative_amount;
use enrol_wallet\exception\negative_balance;
use enrol_wallet\form\transfer_form;
use enrol_wallet\local\config;
use enrol_wallet\local\discounts\discount_rules as discounts;
use enrol_wallet\local\entities\cm;
use enrol_wallet\local\entities\instance;
use enrol_wallet\local\entities\section;
use enrol_wallet\local\utils\mobile;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\notifications;
use enrol_wallet\payment\item;
use enrol_wallet\task\turn_non_refundable;
use enrol_wallet\wordpress;
use stdClass;
use Throwable;

/**
 * Class balance_op.
 *
 * @package    enrol_wallet
 * @copyright  2024 2024, Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class balance_op extends balance {
    /**
     * Debit operation.
     */
    private const DEBIT = 'debit';

    /**
     * Credit operation.
     */
    private const CREDIT = 'credit';

    /**
     * The table of the money types taken by the debits and given back by the refunds.
     */
    public const PARTS_TABLE = 'enrol_wallet_tx_parts';

    /**
     * The operation done manually by user.
     */
    public const USER = 'user';

    /**
     * The operation done for other reason.
     */
    public const OTHER = 'other';

    /**
     * The debit operation done after enrolment with passing the course id.
     */
    public const D_ENROL_COURSE = 'enrol';

    /**
     * The debit operation done for enrolment with passing the instance id.
     */
    public const D_ENROL_INSTANCE = 'enrol_instance';

    /**
     * The debit operation done for accessing a course module.
     */
    public const D_CM_ACCESS = 'cm';

    /**
     * The debit operation done for access a course section.
     */
    public const D_SECTION_ACCESS = 'section';

    /**
     * The debit operation done for payment of signup fee.
     */
    public const D_AUTH_FEE = 'authfee';

    /**
     * The debit operation done for paying extra fee for signup.
     */
    public const D_AUTH_EXTRA_FEE = 'authextrafee';

    /**
     * The wallet has been charged by payment.
     */
    public const C_PAYMENT = 'payment';

    /**
     * The wallet has been charged by cashback.
     */
    public const C_CASHBACK = 'cashback';

    /**
     * The wallet has been charged by new user gift.
     */
    public const C_ACCOUNT_GIFT = 'newaccountgift';

    /**
     * The wallet has been charged by course completion award.
     */
    public const C_AWARD = 'award';

    /**
     * The wallet has been charged by referral gift.
     */
    public const C_REFERRAL = 'referral';

    /**
     * The wallet has been charged by vc block.
     */
    public const C_VC = 'vc';

    /**
     * The wallet has been charged by a coupon.
     */
    public const C_COUPON = 'coupon';

    /**
     * Credit happen after calculating the rest of the amount
     * granted due to conditional discount rules.
     */
    public const C_DISCOUNT = 'conditionaldiscount';

    /**
     * Refund after un-enrol.
     */
    public const C_UNENROL = 'unenrol';

    /**
     * Rollback in case of error in enrolment process.
     */
    public const C_ROLLBACK = 'rollback';

    /**
     * Transfered from another user.
     */
    public const C_TRANSFER = 'transfer';

    /**
     * Both transactions of money moved inside the wallet of a user: the total does not change.
     * @var string
     */
    public const MOVE = 'move';

    /**
     * A manual credit or debit that was undone, the thing id is the transaction that was undone.
     * @var string
     */
    public const UNDO = 'undo';

    /**
     * Money types of a move: keep them, or change the money to be non refundable or refundable.
     * @var string
     */
    public const MOVE_KEEP = 'keep';
    /** @var string */
    public const MOVE_TO_NONREFUNDABLE = 'nonrefundable';
    /** @var string */
    public const MOVE_TO_REFUNDABLE = 'refundable';

    /**
     * The amount per transaction.
     * @var float
     */
    private $amount;

    /**
     * The course id at which the operation done.
     * @var int
     */
    private $courseid;

    /**
     * Helper calss.
     * @var instance|cm|section
     */
    private $helper;

    /**
     * Transaction record id.
     * @var int
     */
    private $transactionid;

    /**
     * Did the last transfer to another user succeed.
     * @var bool
     */
    private bool $transferred = false;

    /**
     * The description of the debit of a transfer.
     * @var string
     */
    private string $transferdesc = '';

    /**
     * How many locked operations of this object are running (a credit can run a discount credit inside).
     * @var int
     */
    private int $lockdepth = 0;

    /**
     * How much of the free balance has been deducted.
     * @var float
     */
    protected $freecut;

    /**
     * Every amount is rounded once, to this number of decimals, when it is written (some currencies have 3).
     * @var int
     */
    public const DECIMALS = 3;

    /**
     * Save points to fallback to.
     * @var static[]
     */
    protected $savepoints = [];

    /**
     * Same as its parent constructor.
     * @see enrol_wallet\util\balance::__construct
     * Just unset the category if not specified in the operation.
     *
     * @param int        $userid
     * @param int|object $category
     */
    public function __construct(int $userid = 0, int|object $category = 0) {
        parent::__construct($userid, $category);

        if (empty($category)) {
            $this->catid = 0;
            unset($this->catop);
        }
        $this->freecut = 0;
    }

    /**
     * Cut amount from the main balance, this is not checking for negative balance.
     * Which means that the balance could be negative, so before using this validate if the new balance
     * could be negative of not.
     *
     * @param  float $amount
     * @return void
     */
    protected function cut_from_main(float $amount): void {
        $refundable = $this->details->refundable;
        $nonrefundable = $this->details->nonrefundable;
        $free = $this->details->freegift;

        if ($refundable >= $amount) {
            $refundable -= $amount;
        } else {
            $remain = $amount - $refundable;
            $refundable = 0;

            if ($remain > $nonrefundable) {
                $refundable = $nonrefundable - $remain;
                $nonrefundable = 0;
            } else {
                $nonrefundable -= $remain;
            }

            $newfree = max($free - $remain, 0);
            $this->freecut += $free - $newfree;
        }

        $this->details->refundable = $refundable;
        $this->details->nonrefundable = $nonrefundable;
        $this->details->freegift = $newfree ?? $free;
        $this->update(false);
    }

    /**
     * Cut balance from all categories and main.
     * @param float $remain
     */
    private function total_cut(float $remain): void {
        if (!empty($this->details->catbalance)) {
            foreach ($this->details->catbalance as $id => $detail) {
                $balance = $detail->balance;

                if (empty($balance)) {
                    continue;
                }

                $op = new catop($id, $this->details);
                $remain = $op->deduct($remain);

                $this->details->catbalance = $op->details;
                $this->freecut += $op->get_free_cut();

                $this->update(false);

                if ($remain == 0) {
                    break;
                }
            }
        }

        if (!empty($remain)) {
            $this->cut_from_main($remain);
        }
    }

    /**
     * Add an amount to the main balance.
     * @param float $amount
     * @param bool  $refundable
     * @param bool  $free
     */
    protected function add_to_main(float $amount, bool $refundable, bool $free = false): void {
        if ($refundable) {
            $this->details->refundable += $amount;
        } else {
            if ($free) {
                $this->details->freegift += $amount;
            }
            $this->details->nonrefundable += $amount;
        }
    }

    /**
     * Reset the balance of a single user to 0.
     * @param  string $reason Description for the reason of resetting.
     * @return void
     */
    public function reset_balance(string $reason = ''): void {
        $this->run_locked(fn() => $this->do_reset_balance($reason));
    }

    /**
     * The reset operation, to be run inside {@see ::run_locked}.
     *
     * @param  string $reason
     * @return void
     */
    private function do_reset_balance(string $reason): void {
        global $DB, $USER;
        $oldbalance = $this->get_valid_balance();
        $oldtotal = $this->get_total_balance();

        $this->details->refundable = 0;
        $this->details->nonrefundable = 0;
        $this->details->freegift = 0;

        if (!empty($this->catop)) {
            $this->catop->reset_all_balances();
            $this->details->catbalance = $this->catop->details;
        }

        $this->update();

        // What was really removed. The reset of a debt is a credit, and the amount of a transaction is never negative.
        $removed = $oldtotal - $this->get_total_balance();
        $this->amount = abs($removed);

        $desc = get_string('balance_reset_desc', 'enrol_wallet', fullname($USER));

        if (!empty($reason)) {
            $desc .= ": $reason";
        }

        $operation = $removed > 0 ? self::DEBIT : self::CREDIT;
        $recorddata = [
            'userid'      => $this->userid,
            'type'        => $operation,
            'amount'      => $this->amount,
            'balbefore'   => $oldbalance,
            'balance'     => 0,
            'norefund'    => 0,
            'category'    => $this->catid ?? 0,
            'opby'        => static::USER,
            'thingid'     => $USER->id,
            'descripe'    => $desc,
            'timecreated' => timedate::time(),
        ];

        $this->transactionid = $DB->insert_record('enrol_wallet_transactions', $recorddata);

        notifications::transaction_notify($recorddata);

        $this->trigger_transaction_event($operation, $USER->id, '', false);
    }

    /**
     * Basic function to debit balance from a user.
     * The parameter $for should be one of the constants balance_op::D_*** or balance_op::USER for manual debit
     * or balance_op::OTHER for other reason specified in the $desc param.
     * the parameter $thingid is the id of something corresponding to reason ($for)
     * for example: if $for = balance_op::USER so the $thingid = $user->id which done the debit operation,
     * balance_op::D_ENROL_COURSE --> course id
     * balance_op::D_ENROL_INSTANCE --> enrol wallet instance id
     * balance_op::D_CM_ACCESS --> course module id (cmid)
     * balance_op::D_SECTION_ACCESS --> section id.
     *
     * @param  float             $amount  the amount to be debit.
     * @param  string            $for     The reason that the amount has been debited, should be one of specific constants.
     * @param  int               $thingid the id corresponding to the reason, if balance_op::USER it will be the user id and so on.
     * @param  string            $desc    extra description for the reason of the debit, not optional if the reason is OTHER
     * @param  bool              $neg     if the operation allows negative balance or not.
     * @throws \moodle_exception
     * @return bool              true on success and false in failure.
     */
    public function debit(float $amount, string $for = self::USER, int $thingid = 0, string $desc = '', bool $neg = false): bool {
        return $this->run_locked(fn() => $this->do_debit($amount, $for, $thingid, $desc, $neg));
    }

    /**
     * The debit operation, to be run inside {@see ::run_locked}.
     *
     * @param  float  $amount
     * @param  string $for
     * @param  int    $thingid
     * @param  string $desc
     * @param  bool   $neg
     * @return bool
     */
    private function do_debit(float $amount, string $for, int $thingid, string $desc, bool $neg): bool {
        global $DB, $USER;

        negative_amount::check($amount);
        $amount = round($amount, self::DECIMALS);
        $cloned = $this->create_save_point();

        if ($for == self::USER) {
            $charger = !empty($thingid) ? $thingid : $USER->id;
        } else {
            $charger = !empty($USER->id) && !isguestuser() ? $USER->id : $this->userid;
        }

        if (!is_numeric($amount) || $amount < 0) {
            return false;
        }

        $this->amount = $amount;

        $this->set_category(self::DEBIT, $for, $thingid);

        $description = $this->get_debit_description($for, $thingid, $desc);

        if ($this->source == self::WP) {
            $before = $this->get_main_balance();

            $this->reset();
            $wordpress = new wordpress();

            $response = $wordpress->debit($this->userid, $amount, $desc, $charger);

            if (!is_numeric($response)) {
                debugging($response);

                return false;
            }

            $newbalance = $this->get_main_balance();
            $newnonrefund = $this->get_main_nonrefundable();

            // No debit occurs.
            if ($newbalance != $before - $amount) {
                return false;
            }
        } else if ($this->source == self::MOODLE) {
            $before = $this->get_valid_balance();

            $newbalance = $before - $amount;

            if ($newbalance < 0 && !$neg) {
                // This is mean that value to debit is greater than the balance and the new balance is negative.
                throw new negative_balance($before, $amount);
            }

            // The balances before the cut: the money types taken are kept with the transaction, for the refunds.
            $snapshot = $this->snapshot();

            $remain = $amount;

            if (!$this->catenabled) {
                $this->total_cut($amount);
            } else if (!empty($this->catop)) {
                $remain = $this->catop->deduct($amount);

                negative_amount::check($remain);

                $this->freecut += $this->catop->get_free_cut();
                $this->details->catbalance = $this->catop->details;

                if (!empty($remain)) {
                    negative_amount::check($amount);
                    $this->cut_from_main($remain);
                }
            } else {
                $this->cut_from_main($amount);
            }

            $this->update(false);

            $newbalance = $this->get_valid_balance();
            $newnonrefund = $this->get_valid_nonrefundable();
        }

        $testfallback = false;

        if (PHPUNIT_TEST && \defined('ENROL_WALLET_TESTFALLBACK')) {
            $testfallback = true;
        }

        // No debit occurs.
        if ($testfallback || (round($newbalance, self::DECIMALS) !== round($before - $amount, self::DECIMALS))) {
            $exception = new debit_exception($amount, $before, $newbalance);
            $this->fallback($exception, $cloned);
        }

        $this->update();

        $recorddata = [
            'userid'      => $this->userid,
            'type'        => self::DEBIT,
            'amount'      => $amount,
            'balbefore'   => $before,
            'balance'     => $newbalance,
            'norefund'    => $newnonrefund ?? 0,
            'category'    => $this->catid ?? 0,
            'opby'        => $for,
            'thingid'     => $thingid,
            'descripe'    => $description,
            'timecreated' => timedate::time(),
        ];

        $this->transactionid = $DB->insert_record('enrol_wallet_transactions', $recorddata);

        if (isset($snapshot)) {
            $this->save_debit_parts($snapshot);
        }

        notifications::transaction_notify($recorddata);

        $this->trigger_transaction_event('debit', $charger, $description, false);

        return true;
    }

    /**
     * Get the description of the debit operation based on the reason.
     *
     * @param  string $for     The reason for deduction {@see ::debit}
     * @param  int    $thingid
     * @param  string $desc    extra description
     * @return string
     */
    private function get_debit_description(string $for, int $thingid, string $desc) {
        global $DB, $USER;

        $a = ['amount' => $this->amount];

        switch ($for) {
            case self::USER:
                if ($this->transferdesc !== '') {
                    $description = $this->transferdesc;
                    break;
                }
                $chargerid = !empty($thingid) ? $thingid : $USER->id;
                $charger = \core_user::get_user($chargerid, '*', MUST_EXIST);
                $a['charger'] = fullname($charger);
                $description = get_string('debitdesc_user', 'enrol_wallet', $a);
                break;

            case self::D_ENROL_COURSE:
                $this->courseid = $thingid;
                $course = get_course($thingid);
                $a['coursename'] = $course->fullname;
                $description = get_string('debitdesc_course', 'enrol_wallet', $a);
                break;

            case self::D_ENROL_INSTANCE:
                $helper = $this->helper ?? new instance($thingid, $this->userid);
                $course = $helper->get_course();
                $this->courseid = $course->id;
                $a['coursename'] = $course->fullname;
                $a['instance'] = $helper->get_name();
                $description = get_string('debitdesc_course', 'enrol_wallet', $a);
                break;

            case self::D_CM_ACCESS:
                $helper = $this->helper ?? new cm($thingid, $this->userid);
                $course = $helper->get_course();
                $this->courseid = $course->id;
                $name = $course->fullname;
                $name .= ': ';
                $name .= get_string('module', 'availability_wallet');
                $name .= '(' . $helper->get_name() . ')';
                $description = get_string('debitdesc', 'availability_wallet', $name);
                break;

            case self::D_SECTION_ACCESS:
                $helper = $this->helper ?? new section($thingid, $this->userid);
                $section = $helper->section;
                $course = $helper->get_course();
                $this->courseid = $course->id;
                $name = $course->fullname;
                $name .= ': ';
                $name .= get_string('section');
                $name .= (!empty($section->name)) ? "($section->name)" : "($section->section)";
                $description = get_string('debitdesc', 'availability_wallet', $name);
                break;

            case self::D_AUTH_FEE:
                $desc = get_string('debitfee_desc', 'auth_wallet');
                break;

            case self::D_AUTH_EXTRA_FEE:
                $description = get_string('debitextrafee_desc', 'auth_wallet');
                break;

            case self::OTHER:
            default:
                $description = '';
        }

        if (empty($description) && !empty($desc)) {
            $description = $desc;
        } else if (!empty($desc)) {
            $separator = (empty($description)) ? '' : ', ';
            $description .= "{$separator}{$desc}";
        } else if (empty($description)) {
            // Should not happen.
            if (!isguestuser($USER) && \core\user::is_real_user($USER->id, true)) {
                $a['charger'] = fullname($USER);
                $description = get_string('debitdesc_user', 'enrol_wallet', $a);
            }
        }

        return $description;
    }

    /**
     * Add a certain amount to the wallet balance.
     *
     * @param  float  $amount     the amount to be added
     * @param  string $by         the method by which the credit done, should be one of constants C_***, USER or OTHER
     * @param  int    $thingid    the userid in case that the operation done manually
     *                            by a user or courseid in case of award or cashback
     * @param  string $desc       description of the reason of credit.
     * @param  bool   $refundable this amount is refundable or not.
     * @param  bool   $trigger    trigger the transaction event or not.
     * @return bool
     */
    public function credit(
        float $amount,
        string $by = self::OTHER,
        int $thingid = 0,
        string $desc = '',
        bool $refundable = true,
        bool $trigger = true
    ): bool {
        return $this->run_locked(fn() => $this->do_credit($amount, $by, $thingid, $desc, $refundable, $trigger));
    }

    /**
     * The credit operation, to be run inside {@see ::run_locked}.
     *
     * @param  float  $amount
     * @param  string $by
     * @param  int    $thingid
     * @param  string $desc
     * @param  bool   $refundable
     * @param  bool   $trigger
     * @return bool
     */
    private function do_credit(
        float $amount,
        string $by,
        int $thingid,
        string $desc,
        bool $refundable,
        bool $trigger
    ): bool {
        global $DB;

        if (\in_array($by, [self::USER, self::C_TRANSFER, self::C_REFERRAL])) {
            $charger = $thingid;
        } else {
            $charger = $this->userid;
        }

        negative_amount::check($amount);
        $amount = round($amount, self::DECIMALS);

        $this->amount = $amount;

        $this->set_category(self::CREDIT, $by, $thingid);

        $description = $this->get_credit_description($by, $thingid, $desc);

        // Turn all credit operations to nonrefundable if refund settings not enabled.
        $refundenabled = config::make()->enablerefund;

        if (empty($refundenabled)) {
            $refundable = false;
        }

        if ($this->source == self::WP) {
            $before = $this->get_main_balance();
            $this->reset();

            $wordpress = new wordpress();
            $responsedata = $wordpress->credit($amount, $this->userid, $description, $charger);

            if (\is_string($responsedata)) {
                debugging($responsedata);

                return false;
            }
            $newbalance = $this->get_main_balance();
            $newnonrefund = $this->get_main_nonrefundable();
        } else if (!empty($this->catop) && $this->catenabled) {
            $before = $this->catop->get_balance();
            $this->catop->add($amount, $refundable, $this->is_free($by, $refundable));
            $this->update(false);
            $newbalance = $this->catop->get_balance();
            $newnonrefund = $this->catop->get_non_refundable_balance();
        } else {
            $before = $this->get_main_balance();
            $this->add_to_main($amount, $refundable, $this->is_free($by, $refundable));
            $this->update(false);
            $newbalance = $this->get_main_balance();
            $newnonrefund = $this->get_main_nonrefundable();
        }

        // Check if it is a valid operation done.
        if ($newbalance <= $before) {
            return false;
        }

        $this->update();

        $recorddata = [
            'userid'      => $this->userid,
            'type'        => self::CREDIT,
            'amount'      => $amount,
            'balbefore'   => $before,
            'balance'     => $newbalance,
            'norefund'    => $newnonrefund,
            'category'    => $this->catid ?? 0,
            'opby'        => $by,
            'thingid'     => $thingid,
            'descripe'    => $description,
            'timecreated' => timedate::time(),
        ];

        $this->transactionid = $DB->insert_record('enrol_wallet_transactions', $recorddata);

        if ($refundable) {
            $this->queue_transaction_transformation();
        }

        notifications::transaction_notify($recorddata);

        if ($trigger) {
            $this->trigger_transaction_event(self::CREDIT, $charger, $description, $refundable);
        }

        return $this->apply_conditional_discount($by);
    }

    /**
     * Check if this type of credit transaction should be marked
     * as free credit.
     * @param  string $by
     * @param  bool   $refundable
     * @return bool
     */
    private function is_free(string $by, bool $refundable) {
        if ($refundable) {
            return false;
        }

        switch ($by) {
            case self::USER:
            case self::C_PAYMENT:
            case self::C_TRANSFER:
            case self::C_VC:
            case self::OTHER:
            case self::C_COUPON:
                return false;

            case self::C_ROLLBACK:
            case self::C_DISCOUNT:
            case self::C_UNENROL:
            case self::C_ACCOUNT_GIFT:
            case self::C_REFERRAL:
            case self::C_AWARD:
            case self::C_CASHBACK:
                return true;

            default:
                return false;
        }
    }

    /**
     * Get the discription of the credit transaction.
     *
     * @param  string $by
     * @param  int    $thingid
     * @param  string $desc
     * @return string
     */
    private function get_credit_description(string $by, int $thingid, string $desc): string {
        $description = '';

        switch ($by) {
            case self::C_CASHBACK:
                $course = get_course($thingid);
                $this->courseid = $course->id;
                $description = get_string('cashbackdesc', 'enrol_wallet', $course->fullname);
                break;

            case self::C_ACCOUNT_GIFT:
                $a = new \stdClass();
                $a->userid = $this->userid;
                $a->time = userdate(timedate::time());
                $a->amount = $this->amount;
                $description = get_string('giftdesc', 'enrol_wallet', $a);
                break;

            case self::C_DISCOUNT:
            case self::USER:
            case self::C_TRANSFER:
            case self::C_AWARD:
            case self::C_COUPON:
            case self::C_PAYMENT:
            case self::C_ROLLBACK:
            case self::C_UNENROL:
            case self::C_REFERRAL:
            case self::C_VC:
            default:
        }

        if (empty($description)) {
            return $desc;
        }

        if (!empty($desc)) {
            $description .= " \n$desc";
        }

        return $description;
    }

    /**
     * Automatic set the category according to the reason of operation.
     *
     * @param  string $op      credit or debit
     * @param  string $reason
     * @param  int    $thingid
     * @return void
     */
    private function set_category(string $op, string $reason, int $thingid): void {
        global $DB;

        if ($this->source == self::WP || !empty($this->catop)) {
            return;
        }

        if (!empty($this->catop)) {
            return;
        }

        if ($op == self::DEBIT) {
            switch ($reason) {
                case self::D_ENROL_COURSE:
                    $this->courseid = $thingid;
                    $category = get_course($thingid)->category;
                    break;

                case self::D_ENROL_INSTANCE:
                    $this->helper = new instance($thingid, $this->userid);
                    $category = $this->helper->get_course_category();
                    break;

                case self::D_CM_ACCESS:
                    $this->helper = new cm($thingid, $this->userid);
                    $category = $this->helper->get_course_category();
                    break;

                case self::D_SECTION_ACCESS:
                    $this->helper = new section($thingid, $this->userid);
                    $category = $this->helper->get_course_category();
                    break;

                default:
            }

            if (!empty($category)) {
                $this->catid = (is_number($category)) ? $category : $category->id;
                $this->catop = new catop($category, $this->details);
            }
        } else if ($op == self::CREDIT) {
            if (!$this->catenabled) {
                return;
            }

            switch ($reason) {
                case self::C_AWARD:
                case self::C_CASHBACK:
                    $this->courseid = $thingid;
                    $this->catid = get_course($thingid)->category;
                    $this->catop = new catop($this->catid, $this->details);
                    break;

                case self::C_UNENROL:
                case self::C_ROLLBACK:
                    $this->helper = new instance($thingid, $this->userid);
                    $category = $this->helper->get_course_category();
                    $this->catid = $category->id;
                    $this->catop = new catop($category, $this->details);
                    break;

                case self::C_PAYMENT:
                    // Credit done by payment, Check for the category id from the item.
                    // The category could be directly specified in the record or could be extracted from..
                    // ...the enrolment instance.
                    $item = item::get_record(['id' => $thingid], MUST_EXIST);

                    $this->userid = $item->userid;

                    if (!empty($item->category)) {
                        $this->catid = $item->category;
                        $this->catop = new catop($this->catid, $this->details);
                    } else if (!empty($item->instanceid)) {
                        $this->helper = new instance($item->instanceid, $this->userid);
                        $category = $this->helper->get_course_category();
                        $this->catid = $category->id;
                        $this->catop = new catop($category, $this->details);
                    }
                    break;

                case self::C_COUPON:
                    // We need to check for the type of the coupon, only if it is category.
                    // No category coupons in wordpress.
                    if ($this->source == self::MOODLE) {
                        global $DB;
                        $record = $DB->get_record('enrol_wallet_coupons', ['id' => $thingid]);

                        if ($record && $record->type == 'category' && !empty($record->category)) {
                            $this->catid = $record->category;
                            $this->catop = new catop($this->catid, $this->details);
                        }
                    }
                    break;

                case self::USER:
                case self::C_TRANSFER:
                    // The charger should specify the category id in the form.
                    break;

                case self::C_VC:
                    // NOTE update the vc form to pass the category id.
                case self::C_ACCOUNT_GIFT:
                case self::OTHER:
                default:
                    // Do nothing.
            }
        }

        if (!empty($this->helper) && empty($this->courseid)) {
            $this->courseid = $this->helper->get_course_id();
        }

        if (!empty($this->catop)) {
            $this->details->catids = $this->catop->get_catids();
        }
    }

    /**
     * Apply the conditional discount rule to credit the user with the rest amount.
     * @param  string $by The reason for credit.
     * @return bool
     */
    private function apply_conditional_discount(string $by): bool {
        global $DB;
        $forbidden = [
            self::C_ACCOUNT_GIFT,
            self::C_AWARD,
            self::C_CASHBACK,
            self::C_DISCOUNT,
            self::C_REFERRAL,
            self::C_UNENROL,
            self::C_TRANSFER,
        ];

        if (\in_array($by, $forbidden)) {
            return true;
        }

        $amount = $this->amount;

        [$rest, $condition] = discounts::get_the_rest($amount, $this->catid ?? 0);

        if (empty($rest)) {
            return true;
        }

        $desc = get_string('conditionaldiscount_desc', 'enrol_wallet', ['rest' => $rest, 'condition' => $condition]);

        // Credit the user with the rest amount.
        return $this->credit($rest, self::C_DISCOUNT, 0, $desc, false);
    }

    /**
     * Get how much amount has been cut from the free balance.
     * @param  bool  $reset
     * @return float
     */
    protected function get_free_cut(bool $reset = true): float {
        $return = $this->freecut;

        if ($reset) {
            $this->freecut = 0;
        }

        return $return;
    }

    /**
     * Apply cashback after course purchase.
     * Called from enrol_self method.
     * @return void
     */
    public function apply_cashback(): void {
        // Now apply the cashback if enabled.
        $config = config::make();
        $cashbackenabled = $config->cashback;

        if ($cashbackenabled) {
            $percent = $config->cashbackpercent;

            $value = $this->amount * $percent / 100;
            $this->credit($value, self::C_CASHBACK, $this->courseid, '', false, false);

            // Trigger cashback event.
            $eventdata = [
                'context'       => \context_course::instance($this->courseid),
                'courseid'      => $this->courseid,
                'objectid'      => $this->transactionid,
                'userid'        => $this->userid,
                'relateduserid' => $this->userid,
                'other'         => [
                    'amount'   => $value,
                    'original' => $this->amount,
                ],
            ];
            $event = \enrol_wallet\event\cashback_applied::create($eventdata);
            $event->trigger();
        }
    }

    /**
     * Triggering transactions event.
     *
     * @param  string $type       credit or debit
     * @param  int    $charger    id of the charger user
     * @param  string $desc       reason of the transaction
     * @param  bool   $refundable is the transaction is refundable
     * @return void
     */
    private function trigger_transaction_event(string $type, int $charger, string $desc, bool $refundable): void {
        if (empty($this->courseid)) {
            $context = \context_system::instance();
        } else {
            $context = \context_course::instance($this->courseid);
        }

        $eventarray = [
            'context'       => $context,
            'objectid'      => $this->transactionid,
            'userid'        => $charger,
            'relateduserid' => $this->userid,
            'other'         => [
                'type'       => $type,
                'amount'     => $this->amount,
                'refundable' => $refundable,
                'freecut'    => $type === self::DEBIT ? $this->get_free_cut(false) : 0,
                'desc'       => $desc,
            ],
        ];

        $event = transactions_triggered::create($eventarray);
        $event->trigger();
    }

    /**
     * Queue the task to Transform the amount of a certain credit transaction to be nonrefundable
     * after the grace period is over.
     * @return void
     */
    private function queue_transaction_transformation(): void {
        $period = config::make()->refundperiod;

        if (empty($period)) {
            return;
        }

        $runtime = timedate::time() + $period;

        $task = new turn_non_refundable();
        $task->set_custom_data(
            [
                'id'     => $this->transactionid,
                'userid' => $this->userid,
                'amount' => $this->amount,
                'catid'  => $this->catid ?? 0,
            ]
        );

        $task->set_next_run_time($runtime);

        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * Used to transform a certain amount from refundable to nonrefundable.
     * @param float $amount
     */
    public function turn_to_nonrefundable(float $amount): void {
        $this->run_locked(fn() => $this->do_turn_to_nonrefundable($amount));
    }

    /**
     * The turn to non refundable operation, to be run inside {@see ::run_locked}.
     *
     * @param  float $amount
     * @return void
     */
    private function do_turn_to_nonrefundable(float $amount): void {
        if ($this->source == self::WP) {
            return;
        }

        if (!empty($this->catop)) {
            $transform = min($amount, $this->catop->get_refundable_balance());
            $this->catop->deduct($transform);

            $this->update(false);

            $this->catop->add($transform, false);

            $this->details->catbalance = $this->catop->details;
        } else {
            $transform = min($amount, $this->get_main_refundable());
            $this->cut_from_main($transform);
            $this->update(false);
            $this->add_to_main($transform, false);
        }
        $this->update();
    }

    /**
     * Transfer balance to another user.
     * @param  stdClass       $data  the data submited by the form.
     * @param  ?transfer_form $mform
     * @return string
     */
    public function transfer_to_other(stdClass $data, ?transfer_form $mform = null): string {
        global $USER;

        $this->transferred = false;

        if (empty($mform)) {
            $mform = new transfer_form();
        }

        $config = $mform->config;

        if (empty($config->transfer_enabled) || $this->userid != $USER->id) {
            throw new \moodle_exception('transfer_notenabled', 'enrol_wallet');
        }

        if (!$mform->get_data()) {
            $errors = $mform->validation((array)$data, []);

            if (!empty($errors)) {
                return reset($errors);
            }
        }

        $email = $data->email;
        $amount = $data->amount;
        $catid = $data->category ?? 0;

        if ($this->catid != $catid) {
            $this->catid = $catid;

            if (!empty($this->catid)) {
                $this->catop = new catop($this->catid, $this->details);
            } else {
                unset($this->catop);
            }
        }

        $receiver = \core_user::get_user_by_email($email);

        [$debit, $credit] = $mform->get_debit_credit($amount);
        $fee = abs($credit - $debit);

        $unknownerror = get_string('error');

        // Debit the sender.
        $this->transferdesc = get_string($fee > 0 ? 'transferout_fee_desc' : 'transferout_desc', 'enrol_wallet', [
            'amount' => mobile::format_amount($credit),
            'user'   => fullname($receiver),
            'fee'    => mobile::format_amount($fee),
        ]);

        try {
            $debited = $this->debit($debit, self::USER, $receiver->id);
        } finally {
            $this->transferdesc = '';
        }

        if (!$debited) {
            return $unknownerror;
        }
        $debitid = (int)$this->transactionid;

        $this->get_free_cut();
        // Credit the receiver.
        $a = [
            'fee'      => $fee,
            'amount'   => $credit,
            'receiver' => fullname($receiver),
        ];
        $desc = get_string('transferop_desc', 'enrol_wallet', $a);
        $op = new self($receiver->id, $catid);
        $done = false;

        try {
            $received = ['amount' => mobile::format_amount($credit), 'user' => fullname($USER)];
            $received = get_string('transferin_desc', 'enrol_wallet', $received);
            $done = $op->credit($credit, self::C_TRANSFER, $this->userid, $received, false);
        } catch (\moodle_exception $e) {
            $unknownerror = $e->getMessage();
        }

        if (!$done) {
            // Give the sender back the money as it was taken, else (no record of it) as before.
            $this->restore($debit, self::C_ROLLBACK, 0, $debitid) ?? $this->credit($debit, self::C_ROLLBACK);

            return $unknownerror;
        }

        $this->transferred = true;

        return $desc;
    }

    /**
     * Whether the last call to {@see self::transfer_to_other()} moved the money.
     * The message it returns is translated, so it cannot tell.
     * @return bool
     */
    public function is_transferred(): bool {
        return $this->transferred;
    }

    /**
     * The balances of the user, by money type: the main balance (key 0) and each category balance.
     * The free gift is a part of the non refundable balance.
     *
     * @return array[] catid => ['refundable' => float, 'nonrefundable' => float, 'free' => float]
     */
    protected function snapshot(): array {
        $this->check();
        $snapshot = [0 => [
            'refundable'    => (float)$this->details->refundable,
            'nonrefundable' => (float)$this->details->nonrefundable,
            'free'          => (float)$this->details->freegift,
        ]];
        foreach ($this->details->catbalance as $catid => $cat) {
            $snapshot[(int)$catid] = [
                'refundable'    => (float)$cat->refundable,
                'nonrefundable' => (float)$cat->nonrefundable,
                'free'          => (float)$cat->free,
            ];
        }
        return $snapshot;
    }

    /**
     * Keep the money types the last debit took from each balance: compared with the balances before it.
     *
     * Of the non refundable money taken, the gift is apart (free); what was taken beyond the balance (a negative
     * balance allowed) is borrowed.
     *
     * @param array[] $before the balances before the debit, {@see self::snapshot()}
     */
    protected function save_debit_parts(array $before): void {
        global $DB;
        $after = $this->snapshot();
        $empty = ['refundable' => 0.0, 'nonrefundable' => 0.0, 'free' => 0.0];
        foreach (array_keys($before + $after) as $catid) {
            $old = $before[$catid] ?? $empty;
            $new = $after[$catid] ?? $empty;
            $borrowed = max(0, -$new['refundable']) - max(0, -$old['refundable']);
            $free = $old['free'] - $new['free'];
            $parts = [
                'refundable'    => round($old['refundable'] - $new['refundable'] - $borrowed, 5),
                'nonrefundable' => round($old['nonrefundable'] - $new['nonrefundable'] - $free, 5),
                'free'          => round($free, 5),
                'borrowed'      => round($borrowed, 5),
            ];
            if (max(array_map('abs', $parts)) < 0.00001) {
                continue;
            }
            $DB->insert_record(self::PARTS_TABLE, $parts + [
                'transactionid' => $this->transactionid,
                'relatedid'     => 0,
                'userid'        => $this->userid,
                'catid'         => $catid,
                'timecreated'   => timedate::time(),
            ]);
        }
    }

    /**
     * The money a debit took that was not given back yet, by balance and money type.
     *
     * @param  int $debitid the debit transaction
     * @return array[] catid => ['refundable', 'nonrefundable', 'free', 'borrowed']
     */
    public static function get_unrefunded_parts(int $debitid): array {
        global $DB;
        $remaining = [];
        $fields = ['refundable', 'nonrefundable', 'free', 'borrowed'];
        $records = $DB->get_records_select(
            self::PARTS_TABLE,
            'transactionid = :debit OR relatedid = :related',
            ['debit' => $debitid, 'related' => $debitid],
            'id ASC'
        );
        foreach ($records as $record) {
            // The parts of the debit, less the parts the refunds of it gave back.
            $sign = (int)$record->relatedid === $debitid ? -1 : 1;
            $catid = (int)$record->catid;
            $remaining[$catid] ??= array_fill_keys($fields, 0.0);
            foreach ($fields as $field) {
                $remaining[$catid][$field] += $sign * (float)$record->$field;
            }
        }
        foreach ($remaining as $catid => $parts) {
            $remaining[$catid] = array_map(fn($value) => max(0, round($value, 5)), $parts);
        }
        return $remaining;
    }

    /**
     * Give back (a part of) a debit as the money it took: the refundable money as refundable, the non refundable as non
     * refundable, the gift as gift, each in the balance (main or category) it came from.
     *
     * A part of the debit is given back in the same ratio from each money type: a refund of 80 of a payment of 100 made
     * of 60 refundable and 40 gift gives back 48 refundable and 32 gift. What was given back already by an earlier
     * refund of the same debit is not given again; more than the rest of the debit is given as gift (as before).
     *
     * The refundable money given back becomes non refundable at the end of the refund period counted from the debit
     * (not from the refund): given back after the period, it is non refundable at once.
     *
     * No event, no conditional discount: a refund is not a top-up.
     *
     * @param  float  $amount  the amount to give back
     * @param  string $by      the reason, C_UNENROL or C_ROLLBACK
     * @param  int    $thingid the enrol instance (0 for a transfer)
     * @param  int    $debitid the debit given back
     * @param  string $desc
     * @return bool|null null when the debit has no record of its money types (older than this feature, or a balance
     *                   kept in WordPress): the caller gives the amount back as before
     */
    public function restore(float $amount, string $by, int $thingid, int $debitid, string $desc = ''): ?bool {
        return $this->run_locked(fn() => $this->do_restore($amount, $by, $thingid, $debitid, $desc));
    }

    /**
     * The restore operation, to be run inside {@see ::run_locked}.
     *
     * @param  float  $amount
     * @param  string $by
     * @param  int    $thingid
     * @param  int    $debitid
     * @param  string $desc
     * @return bool|null
     */
    private function do_restore(float $amount, string $by, int $thingid, int $debitid, string $desc): ?bool {
        global $DB;
        negative_amount::check($amount);

        $debit = $this->source == self::MOODLE ? $DB->get_record(
            'enrol_wallet_transactions',
            ['id' => $debitid, 'userid' => $this->userid, 'type' => self::DEBIT]
        ) : false;
        $remaining = $debit ? self::get_unrefunded_parts($debitid) : [];
        $total = 0.0;
        foreach ($remaining as $parts) {
            $total += array_sum($parts);
        }
        if ($amount < 0.00001 || $total < 0.00001) {
            return null;
        }

        // In the same ratio from each money type; the rounding difference goes to the largest part.
        $ratio = min(1, $amount / $total);
        $given = [];
        $largest = null;
        foreach ($remaining as $catid => $parts) {
            foreach ($parts as $type => $value) {
                $given[$catid][$type] = round($value * $ratio, 5);
                if ($largest === null || $value > $remaining[$largest[0]][$largest[1]]) {
                    $largest = [$catid, $type];
                }
            }
        }
        $sum = array_sum(array_map('array_sum', $given));
        $target = round(min($amount, $total), 5);
        $given[$largest[0]][$largest[1]] = round($given[$largest[0]][$largest[1]] + $target - $sum, 5);
        $excess = round($amount - $target, 5);

        // The refundable money keeps the refund period of the payment.
        $config = config::make();
        $period = (int)$config->refundperiod;
        $deadline = empty($period) ? 0 : (int)$debit->timecreated + $period;
        $keeprefundable = !empty($config->enablerefund) && (empty($period) || $deadline > timedate::time());

        $before = new balance($this->userid, (int)$debit->category);
        $balbefore = $before->get_valid_balance();

        $this->check();
        $catid = (int)$debit->category;
        if ($excess > 0) {
            $given[$catid]['free'] = ($given[$catid]['free'] ?? 0) + $excess;
        }
        $requeue = [];
        foreach ($given as $bucket => $parts) {
            $refundable = ($parts['refundable'] ?? 0) + ($parts['borrowed'] ?? 0);
            $nonrefundable = $parts['nonrefundable'] ?? 0;
            if (!$keeprefundable) {
                // The refund period of the payment is over: its refundable money comes back non refundable.
                $nonrefundable += $parts['refundable'] ?? 0;
                $refundable = $parts['borrowed'] ?? 0;
            } else if (!empty($parts['refundable']) && !empty($period)) {
                $requeue[$bucket] = $parts['refundable'];
            }
            $free = $parts['free'] ?? 0;
            $this->add_parts((int)$bucket, $refundable, $nonrefundable, $free);
        }
        $this->update();
        $this->reset();

        $after = new balance($this->userid, $catid);
        $recorddata = [
            'userid'      => $this->userid,
            'type'        => self::CREDIT,
            'amount'      => $amount,
            'balbefore'   => $balbefore,
            'balance'     => $after->get_valid_balance(),
            'norefund'    => $after->get_valid_nonrefundable(),
            'category'    => $catid,
            'opby'        => $by,
            'thingid'     => $thingid,
            'descripe'    => $desc,
            'timecreated' => timedate::time(),
        ];
        $this->transactionid = $DB->insert_record('enrol_wallet_transactions', $recorddata);
        $this->amount = $amount;

        foreach ($given as $bucket => $parts) {
            $DB->insert_record(self::PARTS_TABLE, [
                'transactionid' => $this->transactionid,
                'relatedid'     => $debitid,
                'userid'        => $this->userid,
                'catid'         => (int)$bucket,
                'refundable'    => $parts['refundable'] ?? 0,
                'nonrefundable' => $parts['nonrefundable'] ?? 0,
                'free'          => $parts['free'] ?? 0,
                'borrowed'      => $parts['borrowed'] ?? 0,
                'timecreated'   => timedate::time(),
            ]);
        }

        foreach ($requeue as $bucket => $refundable) {
            $this->queue_refund_transformation($refundable, (int)$bucket, $deadline);
        }

        notifications::transaction_notify($recorddata);

        return true;
    }

    /**
     * Add money of each type to a balance: a category balance (when the category balances are enabled and the category
     * exists), else the main balance.
     *
     * @param int   $catid         0 for the main balance
     * @param float $refundable
     * @param float $nonrefundable the non refundable money, the gift excluded
     * @param float $free          the gift
     */
    private function add_parts(int $catid, float $refundable, float $nonrefundable, float $free): void {
        $catop = null;
        if ($catid && $this->catenabled && \core_course_category::get($catid, IGNORE_MISSING, true)) {
            $catop = new catop($catid, $this->details);
        }
        $kinds = [[$refundable, true, false], [$nonrefundable, false, false], [$free, false, true]];
        foreach ($kinds as [$value, $isrefund, $isfree]) {
            if ($value < 0.00001) {
                continue;
            }
            if ($catop) {
                $catop->add($value, $isrefund, $isfree);
            } else {
                $this->add_to_main($value, $isrefund, $isfree);
            }
        }
        if ($catop) {
            $this->details->catbalance = $catop->details;
        }
    }

    /**
     * Queue the transformation of refundable money given back by a refund to non refundable at a given time.
     * Only the debits after the refund transaction use it up (the refunded debit used up the money it was paid with).
     *
     * @param float $amount
     * @param int   $catid
     * @param int   $runtime
     */
    private function queue_refund_transformation(float $amount, int $catid, int $runtime): void {
        $task = new turn_non_refundable();
        $task->set_custom_data([
            'id'      => $this->transactionid,
            'userid'  => $this->userid,
            'amount'  => $amount,
            'catid'   => $catid,
            'afterid' => $this->transactionid,
        ]);
        $task->set_next_run_time($runtime);
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * Move money inside the wallet of the user: from the balance of a category to another one (0 is the main balance), or
     * between refundable and non refundable in the same balance. The total of the wallet does not change.
     *
     * The refundable money is taken first, as a payment does, then the non refundable, the gift at last. A move is not a
     * top-up: no conditional discount. When a refund period is set, the moved refundable money gets a new one from now.
     *
     * @param  int    $from   category id, it may be a deleted category: this is how its balance is rescued
     * @param  int    $to     category id
     * @param  float  $amount
     * @param  string $reason
     * @param  string $type   one of the constants MOVE_KEEP, MOVE_TO_NONREFUNDABLE or MOVE_TO_REFUNDABLE
     * @return int[]  the ids of the debit and the credit transactions
     */
    public function move(int $from, int $to, float $amount, string $reason, string $type = self::MOVE_KEEP): array {
        return $this->run_locked(fn() => $this->do_move($from, $to, $amount, $reason, $type));
    }

    /**
     * The most that can be moved from a balance.
     *
     * @param  int    $from
     * @param  string $type
     * @return float
     */
    public function get_movable(int $from, string $type = self::MOVE_KEEP): float {
        $parts = $this->snapshot()[$from] ?? ['refundable' => 0.0, 'nonrefundable' => 0.0];

        return round(max(0, match ($type) {
            self::MOVE_TO_NONREFUNDABLE => $parts['refundable'],
            self::MOVE_TO_REFUNDABLE    => $parts['nonrefundable'],
            // A negative refundable balance is a debt.
            default                     => $parts['refundable'] + $parts['nonrefundable'],
        }), 5);
    }

    /**
     * The move operation, to be run inside {@see ::run_locked}.
     *
     * @param  int    $from
     * @param  int    $to
     * @param  float  $amount
     * @param  string $reason
     * @param  string $type
     * @return int[]
     */
    private function do_move(int $from, int $to, float $amount, string $reason, string $type): array {
        global $DB, $USER;

        negative_amount::check($amount);
        $amount = round($amount, self::DECIMALS);
        $types = [self::MOVE_KEEP, self::MOVE_TO_NONREFUNDABLE, self::MOVE_TO_REFUNDABLE];
        $config = config::make();

        if (
            $this->source != self::MOODLE
            || !\in_array($type, $types, true)
            || ($from === $to && $type === self::MOVE_KEEP)
            || ($type === self::MOVE_TO_REFUNDABLE && empty($config->enablerefund))
            || ($to && (!$this->catenabled || !\core_course_category::get($to, IGNORE_MISSING, true)))
        ) {
            throw new \moodle_exception('move_invalid', 'enrol_wallet');
        }

        if ($amount <= 0 || $amount > $this->get_movable($from, $type)) {
            throw new negative_balance($this->get_movable($from, $type), $amount);
        }

        $before = $this->snapshot();
        $parts = $before[$from];

        // What is taken of each type.
        $refundable = $type === self::MOVE_TO_REFUNDABLE ? 0 : round(min($amount, max(0, $parts['refundable'])), 5);
        $nonrefundable = round($amount - $refundable, 5);
        // The gift is a part of the non refundable money, and it is taken after the rest of it.
        $free = round(max(0, $nonrefundable - ($parts['nonrefundable'] - $parts['free'])), 5);

        $taken = ['refundable' => $refundable, 'nonrefundable' => round($nonrefundable - $free, 5), 'free' => $free];

        $this->change_bucket($from, -$refundable, -$nonrefundable, -$free);

        if ($type === self::MOVE_TO_REFUNDABLE) {
            [$refundable, $nonrefundable, $free] = [$amount, 0, 0];
        } else if ($type === self::MOVE_TO_NONREFUNDABLE) {
            [$refundable, $nonrefundable] = [0, $amount];
        }

        $middle = $this->snapshot();
        $this->change_bucket($to, $refundable, $nonrefundable, $free);
        $this->update();
        $after = $this->snapshot();

        $this->amount = $amount;
        $ids = [];
        $sides = [[self::DEBIT, $from, $before, $middle], [self::CREDIT, $to, $middle, $after]];

        foreach ($sides as [$side, $catid, $old, $new]) {
            $recorddata = [
                'userid'      => $this->userid,
                'type'        => $side,
                'amount'      => $amount,
                'balbefore'   => ($old[$catid]['refundable'] ?? 0) + ($old[$catid]['nonrefundable'] ?? 0),
                'balance'     => $new[$catid]['refundable'] + $new[$catid]['nonrefundable'],
                'norefund'    => $new[$catid]['nonrefundable'],
                'category'    => $catid,
                'opby'        => self::MOVE,
                'thingid'     => $USER->id,
                'descripe'    => get_string('move_desc', 'enrol_wallet', [
                    'from'   => self::get_bucket_name($from),
                    'to'     => self::get_bucket_name($to),
                    'type'   => $type === self::MOVE_KEEP ? '' : ' (' . get_string("move_type_$type", 'enrol_wallet') . ')',
                    'reason' => $reason,
                ]),
                'timecreated' => timedate::time(),
            ];
            $this->transactionid = $ids[] = $DB->insert_record('enrol_wallet_transactions', $recorddata);
            $this->trigger_transaction_event($side, (int)$USER->id, $recorddata['descripe'], $refundable > 0);
        }

        // The end of the refund period counts how much refundable money was taken, {@see turn_non_refundable}.
        $DB->insert_record(self::PARTS_TABLE, $taken + [
            'borrowed'      => 0,
            'transactionid' => $ids[0],
            'relatedid'     => 0,
            'userid'        => $this->userid,
            'catid'         => $from,
            'timecreated'   => timedate::time(),
        ]);

        notifications::transaction_notify($recorddata);

        if ($refundable > 0 && !empty($config->refundperiod)) {
            $this->queue_refund_transformation($refundable, $to, timedate::time() + (int)$config->refundperiod);
        }

        return $ids;
    }

    /**
     * What the undo of a transaction would do.
     *
     * Only what a user or manager did by hand can be undone: a payment, an enrolment or a coupon has its own way back.
     *
     * @param  stdClass $record the transaction
     * @return array with: problem (key of the string which tells why it cannot be undone, or null), amount and extra: the
     *               part of the amount that the discount rules added.
     */
    public static function get_undo_info(stdClass $record): array {
        global $DB;

        $info = ['problem' => null, 'amount' => (float)$record->amount, 'extra' => 0.0];

        if ($record->opby !== self::USER || (float)$record->amount <= 0) {
            $info['problem'] = 'undo_notmanual';
        } else if ($DB->record_exists('enrol_wallet_transactions', ['opby' => self::UNDO, 'thingid' => $record->id])) {
            $info['problem'] = 'undo_already';
        } else if ($record->type === self::DEBIT) {
            $left = array_sum(array_map('array_sum', self::get_unrefunded_parts((int)$record->id)));

            // The resets and the debits before the version 6.3 did not save what they took from each balance.
            if (abs($left - (float)$record->amount) > 0.001) {
                $info['problem'] = 'undo_noparts';
            }
        } else {
            // The extra of the discount rules is the next transaction of the user: both are saved under one lock.
            $select = 'userid = :userid AND id > :id';
            $params = ['userid' => $record->userid, 'id' => $record->id];
            $next = $DB->get_records_select('enrol_wallet_transactions', $select, $params, 'id ASC', '*', 0, 1);
            $next = reset($next);

            if ($next && $next->opby === self::C_DISCOUNT && (int)$next->category === (int)$record->category) {
                $info['extra'] = (float)$next->amount;
                $info['amount'] = round($info['amount'] + $info['extra'], 5);
            }
        }

        return $info;
    }

    /**
     * Undo a credit or a debit that was done by hand, one time only.
     *
     * A debit is given back as the same types of money to the same balances. A credit is taken, with the extra of the
     * discount rules, from the balance it was added to: it is refused if the user has already spent the money.
     *
     * @param  int    $id     the transaction to undo
     * @param  string $reason
     * @return int the id of the new transaction
     * @throws \moodle_exception if it cannot be undone
     */
    public function undo(int $id, string $reason): int {
        return $this->run_locked(fn() => $this->do_undo($id, $reason));
    }

    /**
     * The undo operation, to be run inside {@see ::run_locked}.
     *
     * @param  int    $id
     * @param  string $reason
     * @return int
     */
    private function do_undo(int $id, string $reason): int {
        global $DB, $USER;

        if ($this->source != self::MOODLE) {
            throw new \moodle_exception('move_invalid', 'enrol_wallet');
        }

        $record = $DB->get_record('enrol_wallet_transactions', ['id' => $id, 'userid' => $this->userid], '*', MUST_EXIST);
        $info = self::get_undo_info($record);

        if ($info['problem']) {
            throw new \moodle_exception($info['problem'], 'enrol_wallet');
        }

        $amount = $info['amount'];
        $desc = get_string('undo_desc', 'enrol_wallet', ['id' => $id, 'user' => fullname($USER), 'reason' => $reason]);

        if ($record->type === self::DEBIT) {
            if (!$this->do_restore($amount, self::UNDO, $id, $id, $desc)) {
                throw new \moodle_exception('undo_noparts', 'enrol_wallet');
            }

            $this->trigger_transaction_event(self::CREDIT, (int)$USER->id, $desc, false);

            return $this->transactionid;
        }

        $catid = (int)$record->category;
        $before = $this->snapshot();
        $parts = $before[$catid] ?? ['refundable' => 0.0, 'nonrefundable' => 0.0, 'free' => 0.0];

        if ($amount > $this->get_movable($catid)) {
            throw new negative_balance($this->get_movable($catid), $amount);
        }

        // The refundable money first, then the non refundable, the gift at last: as any debit.
        $refundable = round(min($amount, max(0, $parts['refundable'])), 5);
        $nonrefundable = round($amount - $refundable, 5);
        $free = round(max(0, $nonrefundable - ($parts['nonrefundable'] - $parts['free'])), 5);
        $this->change_bucket($catid, -$refundable, -$nonrefundable, -$free);
        $this->save_correction(self::DEBIT, $catid, $amount, $before, self::UNDO, $id, $desc);
        $this->save_debit_parts($before);

        return $this->transactionid;
    }

    /**
     * What the user owes on the main balance: a debit can make it negative when a manager allows that.
     *
     * @return float 0 if there is no debt
     */
    public function get_debt(): float {
        $main = $this->snapshot()[0];

        return round(max(0, -($main['refundable'] + $main['nonrefundable'])), 5);
    }

    /**
     * Drop the debt of the user: the main balance goes from negative to 0. The category balances do not change, and it is
     * not a top-up, so the discount rules are not applied.
     *
     * @param  string $reason
     * @return int the id of the transaction
     * @throws \moodle_exception if there is no debt
     */
    public function clear_debt(string $reason): int {
        return $this->run_locked(function () use ($reason) {
            global $USER;

            $debt = $this->get_debt();

            if ($this->source != self::MOODLE || $debt <= 0) {
                throw new \moodle_exception('cleardebt_nodebt', 'enrol_wallet');
            }

            $before = $this->snapshot();
            $desc = get_string('cleardebt_desc', 'enrol_wallet', ['user' => fullname($USER), 'reason' => $reason]);
            $this->change_bucket(0, $debt, 0, 0);
            $this->save_correction(self::CREDIT, 0, $debt, $before, self::USER, (int)$USER->id, $desc);

            return $this->transactionid;
        });
    }

    /**
     * Save the balance after a correction on one balance, with its transaction, event and notification.
     *
     * @param string  $type    DEBIT or CREDIT
     * @param int     $catid
     * @param float   $amount
     * @param array[] $before  the balances before it, {@see self::snapshot()}
     * @param string  $by
     * @param int     $thingid
     * @param string  $desc
     */
    private function save_correction(
        string $type,
        int $catid,
        float $amount,
        array $before,
        string $by,
        int $thingid,
        string $desc
    ): void {
        global $DB, $USER;

        $this->update();
        $this->amount = $amount;
        $after = $this->snapshot();
        $recorddata = [
            'userid'      => $this->userid,
            'type'        => $type,
            'amount'      => $amount,
            'balbefore'   => $before[$catid]['refundable'] + $before[$catid]['nonrefundable'],
            'balance'     => ($after[$catid]['refundable'] ?? 0) + ($after[$catid]['nonrefundable'] ?? 0),
            'norefund'    => $after[$catid]['nonrefundable'] ?? 0,
            'category'    => $catid,
            'opby'        => $by,
            'thingid'     => $thingid,
            'descripe'    => $desc,
            'timecreated' => timedate::time(),
        ];
        $this->transactionid = $DB->insert_record('enrol_wallet_transactions', $recorddata);

        notifications::transaction_notify($recorddata);
        $this->trigger_transaction_event($type, (int)$USER->id, $desc, false);
    }

    /**
     * Add (or take, when negative) money of each type to exactly one balance, never to its parent categories.
     *
     * @param int   $catid         0 for the main balance
     * @param float $refundable
     * @param float $nonrefundable the gift included
     * @param float $free          the gift
     */
    private function change_bucket(int $catid, float $refundable, float $nonrefundable, float $free): void {
        if ($catid === 0) {
            $this->details->refundable = round($this->details->refundable + $refundable, 5);
            $this->details->nonrefundable = round($this->details->nonrefundable + $nonrefundable, 5);
            $this->details->freegift = round($this->details->freegift + $free, 5);

            return;
        }

        $bucket = $this->details->catbalance[$catid] ??= new catdetails(0, 0, 0);
        $bucket->refundable = round($bucket->refundable + $refundable, 5);
        $bucket->nonrefundable = round($bucket->nonrefundable + $nonrefundable, 5);
        $bucket->free = round($bucket->free + $free, 5);
    }

    /**
     * The name of a balance of the wallet: the main one, or a category.
     *
     * @param  int    $catid
     * @return string
     */
    public static function get_bucket_name(int $catid): string {
        if ($catid === 0) {
            return get_string('mobile_mainbalance', 'enrol_wallet');
        }
        $category = \core_course_category::get($catid, IGNORE_MISSING, true);

        return $category ? $category->get_nested_name(false) : get_string('move_deletedcategory', 'enrol_wallet', $catid);
    }

    /**
     * Get the transaction id in the transactions table
     * must be called only after credit or debit operations.
     * @return int|null
     */
    public function get_transaction_id(): ?int {
        return $this->transactionid ?? null;
    }

    /**
     * Run an operation that changes the balance of the user: the balance row is locked and loaded again,
     * and everything the operation writes is committed together or not at all.
     *
     * @param  callable $operation
     * @return mixed    what the operation returns.
     */
    private function run_locked(callable $operation): mixed {
        global $DB;

        if ($this->lockdepth === 0) {
            // A failed operation must not show the id of an earlier one (the callers check it).
            $this->transactionid = null;
        }

        $transaction = $DB->start_delegated_transaction();
        $this->lockdepth++;

        try {
            $this->lock_and_reload();
            $result = $operation();
            $transaction->allow_commit();

            return $result;
        } catch (negative_balance | negative_amount $e) {
            // Refused before anything was written: it must not cancel the transaction of the caller.
            $transaction->allow_commit();

            throw $e;
        } catch (Throwable $e) {
            $this->reset();
            $transaction->rollback($e);
        } finally {
            $this->lockdepth--;
        }
    }

    /**
     * Create a savepoint to fallback to.
     * @return static a cloned instance.
     */
    public function create_save_point(): static {
        $cloned = clone $this;

        array_push($this->savepoints, $cloned);

        return $cloned;
    }

    /**
     * Fallback in case of transaction fail: the numbers held by this object are dropped, so the next inquiry
     * reads what is really in the database, then the exception is thrown again.
     * The database changes are cancelled by the transaction that is running the operation.
     *
     * @param  Throwable $e
     * @param  self|null $cloned kept for the old callers, not used.
     * @return never
     */
    public function fallback(Throwable $e, ?self $cloned = null): never {
        $this->reset();

        throw $e;
    }
}
