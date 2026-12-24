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

use enrol_wallet\exception\negative_balance;
use enrol_wallet\local\config;

/**
 * Undo of manual transactions, and clearing of debts.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(balance_op::class)]
final class undo_test extends \advanced_testcase {
    /** @var int */
    private int $userid;

    /** @var int */
    private int $category;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $config = config::make();
        $config->catbalance = 1;
        $config->enablerefund = 1;
        $config->refundperiod = 14 * DAYSECS;
        $config->conditionaldiscount_apply = 0;

        $this->setAdminUser();
        $this->userid = (int)$this->getDataGenerator()->create_user()->id;
        $this->category = (int)$this->getDataGenerator()->create_category()->id;
    }

    /**
     * Make a manual operation.
     *
     * @param  string $operation credit or debit
     * @param  float  $amount
     * @param  int    $category
     * @param  bool   $neg
     * @return int the transaction id
     */
    private function operate(string $operation, float $amount, int $category = 0, bool $neg = false): int {
        global $USER;
        $wallet = new balance_op($this->userid, $category ?: balance::MAIN_ONLY);

        if ($operation === 'credit') {
            $wallet->credit($amount, balance_op::USER, $USER->id, 'By hand');
        } else {
            $wallet->debit($amount, balance_op::USER, $USER->id, 'By hand', $neg);
        }

        return $wallet->get_transaction_id();
    }

    /**
     * Check the money of one balance.
     *
     * @param int   $catid
     * @param float $refundable
     * @param float $nonrefundable
     * @param float $free
     */
    private function assert_bucket(int $catid, float $refundable, float $nonrefundable, float $free): void {
        global $DB;
        $record = $DB->get_record('enrol_wallet_balance', ['userid' => $this->userid, 'catid' => $catid], '*', MUST_EXIST);
        $this->assertEqualsWithDelta(
            [$refundable, $nonrefundable, $free],
            [(float)$record->refundable, (float)$record->nonrefundable, (float)$record->freegift],
            0.0001
        );
    }

    /**
     * The credits less the debits must be the stored balance.
     */
    private function assert_ledger(): void {
        global $DB;
        $sql = "SELECT SUM(CASE WHEN type = 'credit' THEN amount ELSE -amount END)
                  FROM {enrol_wallet_transactions} WHERE userid = ?";
        $stored = "SELECT SUM(refundable + nonrefundable) FROM {enrol_wallet_balance} WHERE userid = ?";
        $this->assertEqualsWithDelta(
            (float)$DB->get_field_sql($stored, [$this->userid]),
            (float)$DB->get_field_sql($sql, [$this->userid]),
            0.0001
        );
    }

    /**
     * A credit is taken from the balance that it was added to, one time only.
     */
    public function test_undo_credit(): void {
        global $DB, $USER;
        $this->operate('credit', 10);
        $id = $this->operate('credit', 50, $this->category);
        $sink = $this->redirectEvents();
        $new = (new balance_op($this->userid))->undo($id, 'Wrong student');
        $events = array_filter($sink->get_events(), fn ($e) => $e instanceof \enrol_wallet\event\transactions_triggered);
        $this->assertCount(1, $events);
        $this->assertEquals($USER->id, reset($events)->userid);

        $this->assert_bucket(0, 10, 0, 0);
        $this->assert_bucket($this->category, 0, 0, 0);
        $this->assert_ledger();

        $record = $DB->get_record('enrol_wallet_transactions', ['id' => $new]);
        $this->assertEquals(
            ['debit', 50, 50, 0, $this->category, 'undo', $id],
            [$record->type, $record->amount, $record->balbefore, $record->balance, $record->category, $record->opby,
                $record->thingid]
        );
        $this->assertStringContainsString('Wrong student', $record->descripe);

        // Not again, and the undo itself cannot be undone.
        foreach ([$id => 'undo_already', $new => 'undo_notmanual'] as $transaction => $error) {
            try {
                (new balance_op($this->userid))->undo($transaction, 'x');
                $this->fail('It must be refused');
            } catch (\moodle_exception $e) {
                $this->assertSame($error, $e->errorcode);
            }
        }
        $this->assert_ledger();
    }

    /**
     * The extra of the discount rules is taken with the credit.
     */
    public function test_undo_credit_with_discount(): void {
        global $DB;
        config::make()->conditionaldiscount_apply = 1;
        $this->getDataGenerator()->get_plugin_generator('enrol_wallet')
            ->create_discount_rule(['cond' => 100, 'percent' => 50]);
        (new balance_op($this->userid, balance::MAIN_ONLY))->credit(100, balance_op::USER, 2, 'By hand');
        $rows = $DB->get_records('enrol_wallet_transactions', ['userid' => $this->userid], 'id ASC');
        $this->assertCount(2, $rows);
        $first = reset($rows);
        $extra = end($rows);
        $this->assertSame(balance_op::C_DISCOUNT, $extra->opby);

        $info = balance_op::get_undo_info($first);
        $this->assertEquals([null, (float)$extra->amount], [$info['problem'], $info['extra']]);
        (new balance_op($this->userid))->undo((int)$first->id, 'x');
        $this->assert_bucket(0, 0, 0, 0);
        $this->assert_ledger();
    }

    /**
     * Money that the user has spent cannot be taken.
     */
    public function test_undo_spent_credit(): void {
        global $DB;
        $id = $this->operate('credit', 50);
        $this->operate('debit', 20);
        $count = $DB->count_records('enrol_wallet_transactions');

        try {
            (new balance_op($this->userid))->undo($id, 'x');
            $this->fail('It must be refused');
        } catch (negative_balance $e) {
            $this->assertEquals($count, $DB->count_records('enrol_wallet_transactions'));
        }

        $this->assert_bucket(0, 30, 0, 0);
    }

    /**
     * A debit is given back as the same types of money to the same balances.
     */
    public function test_undo_debit(): void {
        global $DB;
        $this->operate('credit', 30);
        $this->operate('credit', 40, $this->category);
        (new balance_op($this->userid, $this->category))->credit(20, balance_op::C_DISCOUNT, 0, 'gift', false);
        $id = $this->operate('debit', 75, $this->category);
        $this->assert_bucket($this->category, 0, 0, 0);
        $this->assert_bucket(0, 15, 0, 0);

        $new = (new balance_op($this->userid))->undo($id, 'x');
        $this->assert_bucket(0, 30, 0, 0);
        $this->assert_bucket($this->category, 40, 20, 20);
        $this->assert_ledger();
        $record = $DB->get_record('enrol_wallet_transactions', ['id' => $new]);
        $this->assertEquals(['credit', 75, 'undo', $id], [$record->type, $record->amount, $record->opby, $record->thingid]);

        $this->expectExceptionMessage(get_string('undo_already', 'enrol_wallet'));
        (new balance_op($this->userid))->undo($id, 'x');
    }

    /**
     * What is not made by hand, a reset, and the transaction of another user are refused.
     */
    public function test_undo_refused(): void {
        global $DB;
        $wallet = new balance_op($this->userid);
        $wallet->credit(10, balance_op::C_REFERRAL, 2);
        $this->assertSame('undo_notmanual', balance_op::get_undo_info(
            $DB->get_record('enrol_wallet_transactions', ['id' => $wallet->get_transaction_id()])
        )['problem']);
        $wallet->reset_balance('x');
        $this->assertSame('undo_noparts', balance_op::get_undo_info(
            $DB->get_record('enrol_wallet_transactions', ['id' => $wallet->get_transaction_id()])
        )['problem']);

        $id = $this->operate('credit', 50);
        $other = $this->getDataGenerator()->create_user();
        $this->expectException(\dml_missing_record_exception::class);
        (new balance_op($other->id))->undo($id, 'x');
    }

    /**
     * Only the debt is dropped, the category balances stay.
     */
    public function test_clear_debt(): void {
        $this->operate('credit', 25, $this->category);
        $this->assertEquals(0, (new balance_op($this->userid))->get_debt());
        $this->operate('debit', 40, 0, true);
        $this->assertEquals(40, (new balance_op($this->userid))->get_debt());

        (new balance_op($this->userid))->clear_debt('Agreed');
        $this->assert_bucket(0, 0, 0, 0);
        $this->assert_bucket($this->category, 25, 0, 0);
        $this->assert_ledger();

        $this->expectExceptionMessage(get_string('cleardebt_nodebt', 'enrol_wallet'));
        (new balance_op($this->userid))->clear_debt('Again');
    }
}
