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

use enrol_wallet\local\config;
use enrol_wallet\task\turn_non_refundable;
use enrol_wallet_plugin;

/**
 * The refunds give the money back as it was paid: refundable, non refundable or gift, in the balance it came from.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(balance_op::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(turn_non_refundable::class)]
final class refund_parts_test extends \advanced_testcase {
    /** @var int the refund period of the refundable money */
    private const PERIOD = 14 * DAYSECS;

    /** @var \stdClass the wallet instance of the course, costing 100 */
    private \stdClass $instance;
    /** @var \core_course_category the category of the course */
    private \core_course_category $category;
    /** @var \stdClass the student */
    private \stdClass $student;

    /**
     * A course of 100 in a category, a student, refunds on unenrolment without fee.
     * @param bool $catbalance the category balances enabled
     */
    private function setup_course(bool $catbalance = false): void {
        global $DB;
        $this->resetAfterTest();
        $config = config::make();
        $config->enablerefund = 1;
        $config->refundperiod = self::PERIOD;
        $config->catbalance = (int)$catbalance;
        $config->unenrolrefund = 1;
        $config->unenrolrefundperiod = 0;
        $config->unenrolrefundfee = 0;
        $config->cashback = 0;

        $this->category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $this->category->id]);
        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $instance->customint6 = 1;
        $instance->cost = 100;
        $DB->update_record('enrol', $instance);
        enrol_wallet_plugin::get_plugin()->update_status($instance, ENROL_INSTANCE_ENABLED);
        $this->instance = $DB->get_record('enrol', ['id' => $instance->id]);

        $this->student = $this->getDataGenerator()->create_user();
        $this->setUser($this->student);
    }

    /**
     * Enrol the student, then unenrol: the refund.
     * @return int the id of the debit of the enrolment
     */
    private function enrol_and_unenrol(): int {
        global $DB;
        $wallet = enrol_wallet_plugin::get_plugin();
        $this->assertTrue($wallet->enrol_self($this->instance, $this->student));
        $debitid = (int)$DB->get_field('enrol_wallet_transactions', 'MAX(id)', ['userid' => $this->student->id, 'type' => 'debit']);
        $wallet->unenrol_user($this->instance, $this->student->id);
        return $debitid;
    }

    /**
     * The main balance of the student by money type.
     * @return float[] [refundable, non refundable with the gift, gift]
     */
    private function main_parts(): array {
        $balance = new balance($this->student->id);
        return [
            round($balance->get_main_refundable(), 2),
            round($balance->get_main_nonrefundable(), 2),
            round($balance->get_main_free(), 2),
        ];
    }

    /**
     * Refundable money comes back refundable, to be non refundable at the end of the refund period of the payment.
     */
    public function test_refundable_payment(): void {
        global $DB;
        $this->setup_course();
        (new balance_op($this->student->id))->credit(100);

        $debitid = $this->enrol_and_unenrol();

        $this->assertSame([100.0, 0.0, 0.0], $this->main_parts());
        $refund = $DB->get_record('enrol_wallet_transactions', ['userid' => $this->student->id, 'opby' => balance_op::C_UNENROL]);
        $this->assertEquals(100, $refund->amount, 'One refund transaction, of the whole amount.');
        $this->assertEquals(1, $DB->count_records(balance_op::PARTS_TABLE, ['relatedid' => $debitid]));

        // The refunded money becomes non refundable when the payment's money would have.
        $debittime = (int)$DB->get_field('enrol_wallet_transactions', 'timecreated', ['id' => $debitid]);
        $tasks = array_filter(
            \core\task\manager::get_adhoc_tasks(turn_non_refundable::class),
            fn($task) => isset($task->get_custom_data()->afterid)
        );
        $this->assertCount(1, $tasks);
        $task = reset($tasks);
        $this->assertEquals($debittime + self::PERIOD, $task->get_next_run_time());
        $this->assertEquals(100, $task->get_custom_data()->amount);
        $this->assertEquals($refund->id, $task->get_custom_data()->afterid);
    }

    /**
     * The tasks at the end of the period: the refunded money becomes non refundable once; the task of the credit
     * the payment used finds it spent.
     */
    public function test_refunded_money_turns_non_refundable_once(): void {
        $this->setup_course();
        (new balance_op($this->student->id))->credit(100);
        $this->enrol_and_unenrol();

        foreach (\core\task\manager::get_adhoc_tasks(turn_non_refundable::class) as $task) {
            $task->execute();
        }
        $this->assertSame([0.0, 100.0, 0.0], $this->main_parts());
    }

    /**
     * A gift comes back as a gift.
     */
    public function test_gift_payment(): void {
        $this->setup_course();
        (new balance_op($this->student->id))->credit(100, balance_op::C_ACCOUNT_GIFT, 0, '', false);
        $this->enrol_and_unenrol();
        $this->assertSame([0.0, 100.0, 100.0], $this->main_parts());
    }

    /**
     * Non refundable money comes back non refundable, not as a gift.
     */
    public function test_nonrefundable_payment(): void {
        $this->setup_course();
        (new balance_op($this->student->id))->credit(100, balance_op::OTHER, 0, '', false);
        $this->enrol_and_unenrol();
        $this->assertSame([0.0, 100.0, 0.0], $this->main_parts());
    }

    /**
     * A payment of 60 refundable and 40 gift.
     */
    public function test_mixed_payment(): void {
        $this->setup_course();
        (new balance_op($this->student->id))->credit(60);
        (new balance_op($this->student->id))->credit(40, balance_op::C_ACCOUNT_GIFT, 0, '', false);
        $this->enrol_and_unenrol();
        $this->assertSame([60.0, 40.0, 40.0], $this->main_parts());
    }

    /**
     * A refund fee of 20%: 80 of the payment of 60 refundable and 40 gift, in the same ratio.
     */
    public function test_partial_refund_with_fee(): void {
        $this->setup_course();
        config::make()->unenrolrefundfee = 20;
        (new balance_op($this->student->id))->credit(60);
        (new balance_op($this->student->id))->credit(40, balance_op::C_ACCOUNT_GIFT, 0, '', false);
        $this->enrol_and_unenrol();
        $this->assertSame([48.0, 32.0, 32.0], $this->main_parts());
    }

    /**
     * The money of a category balance goes back to the category balance.
     */
    public function test_category_balance(): void {
        $this->setup_course(true);
        (new balance_op($this->student->id, $this->category->id))->credit(100);

        $this->enrol_and_unenrol();

        $balance = new balance($this->student->id, $this->category->id);
        $this->assertEquals(0, $balance->get_main_balance());
        $this->assertEquals(100, $balance->get_valid_balance());
        $this->assertEquals(100, $balance->get_balance_details()->catbalance[$this->category->id]->refundable);
    }

    /**
     * Refunded after the refund period of the payment: its refundable money comes back non refundable (not a gift).
     */
    public function test_refund_after_the_period(): void {
        global $DB;
        $this->setup_course();
        (new balance_op($this->student->id))->credit(100);
        $wallet = enrol_wallet_plugin::get_plugin();
        $wallet->enrol_self($this->instance, $this->student);
        $DB->set_field(
            'enrol_wallet_transactions',
            'timecreated',
            time() - self::PERIOD - DAYSECS,
            ['userid' => $this->student->id, 'type' => 'debit']
        );

        $wallet->unenrol_user($this->instance, $this->student->id);

        $this->assertSame([0.0, 100.0, 0.0], $this->main_parts());
        $tasks = array_filter(
            \core\task\manager::get_adhoc_tasks(turn_non_refundable::class),
            fn($task) => isset($task->get_custom_data()->afterid)
        );
        $this->assertCount(0, $tasks);
    }

    /**
     * A payment before this feature has no record of its money types: the refund is a gift, as before.
     */
    public function test_old_payment_refunded_as_gift(): void {
        global $DB;
        $this->setup_course();
        (new balance_op($this->student->id))->credit(100);
        $wallet = enrol_wallet_plugin::get_plugin();
        $wallet->enrol_self($this->instance, $this->student);
        $DB->delete_records(balance_op::PARTS_TABLE);

        $wallet->unenrol_user($this->instance, $this->student->id);

        $this->assertSame([0.0, 100.0, 100.0], $this->main_parts());
    }

    /**
     * A rollback gives back the debit; a debit is never given back twice.
     */
    public function test_rollback_once(): void {
        $this->setup_course();
        $op = new balance_op($this->student->id);
        $op->credit(70);
        $op = new balance_op($this->student->id);
        $op->debit(70, balance_op::OTHER, 0, 'Test');
        $debitid = $op->get_transaction_id();

        $this->assertTrue((new balance_op($this->student->id))->restore(70, balance_op::C_ROLLBACK, 0, $debitid));
        $this->assertSame([70.0, 0.0, 0.0], $this->main_parts());
        $this->assertSame([], array_filter(array_map('array_sum', balance_op::get_unrefunded_parts($debitid))));

        $this->assertNull((new balance_op($this->student->id))->restore(70, balance_op::C_ROLLBACK, 0, $debitid));
        $this->assertSame([70.0, 0.0, 0.0], $this->main_parts());
    }

    /**
     * Money taken beyond the balance (a negative balance allowed) cancels the debt when given back.
     */
    public function test_borrowed_money(): void {
        $this->setup_course();
        (new balance_op($this->student->id))->credit(50);
        $op = new balance_op($this->student->id);
        $op->debit(100, balance_op::OTHER, 0, 'Test', true);
        $debitid = $op->get_transaction_id();
        $this->assertEquals(-50, round((new balance($this->student->id))->get_main_balance(), 2));

        (new balance_op($this->student->id))->restore(100, balance_op::C_ROLLBACK, 0, $debitid);

        $this->assertSame([50.0, 0.0, 0.0], $this->main_parts());
        $tasks = array_filter(
            \core\task\manager::get_adhoc_tasks(turn_non_refundable::class),
            fn($task) => isset($task->get_custom_data()->afterid)
        );
        $this->assertEquals(50, reset($tasks)->get_custom_data()->amount, 'Only the refundable money is queued.');
    }

    /**
     * The coupon types and what is refunded of a cost of 100.
     * @return array
     */
    public static function coupon_refund_provider(): array {
        return [
            'percent discount' => ['percent', 20, 80],
            'fixed discount'   => ['fixeddis', 30, 70],
            'fixed value'      => ['fixed', 30, 70],
            'free enrolment'   => ['enrol', 0, 0],
        ];
    }

    /**
     * The value of a used coupon is not refunded on unenrolment.
     * @dataProvider coupon_refund_provider
     * @param string $type     the coupon type
     * @param float  $value    the coupon value
     * @param float  $expected the refund
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('coupon_refund_provider')]
    public function test_refund_after_using_a_coupon(string $type, float $value, float $expected): void {
        global $DB;
        $this->setup_course();
        (new balance_op($this->student->id))->credit(100, balance_op::C_PAYMENT);
        $wallet = enrol_wallet_plugin::get_plugin();
        $this->assertTrue($wallet->enrol_self($this->instance, $this->student));
        $this->assertEquals(0, (new balance_op($this->student->id))->get_total_balance());

        $DB->insert_record('enrol_wallet_coupons_usage', (object)[
            'code'       => 'USEDCODE',
            'type'       => $type,
            'value'      => $value,
            'userid'     => $this->student->id,
            'instanceid' => $this->instance->id,
            'timeused'   => time(),
        ]);
        $wallet->unenrol_user($this->instance, $this->student->id);

        $this->assertEqualsWithDelta($expected, (new balance_op($this->student->id))->get_total_balance(), 0.001);
    }
}
