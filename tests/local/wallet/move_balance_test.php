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
use enrol_wallet\form\move_balance_form;
use enrol_wallet\local\config;
use enrol_wallet\output\dashboard;
use enrol_wallet\task\turn_non_refundable;

/**
 * Move money inside the wallet of a user.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(balance_op::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(move_balance_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(turn_non_refundable::class)]
final class move_balance_test extends \advanced_testcase {
    /** @var int */
    private int $userid;
    /** @var int */
    private int $first;
    /** @var int */
    private int $second;

    /**
     * A user with 100 refundable and a gift of 20 in the main balance.
     */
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
        $this->first = (int)$this->getDataGenerator()->create_category()->id;
        $this->second = (int)$this->getDataGenerator()->create_category(['parent' => $this->first])->id;
        (new balance_op($this->userid))->credit(100);
        (new balance_op($this->userid))->credit(20, balance_op::C_DISCOUNT, 0, 'gift', false);
    }

    /**
     * Check one balance, and that the total of the wallet is still 120.
     * @param int   $catid
     * @param float $refundable
     * @param float $nonrefundable
     * @param float $free
     */
    private function assert_bucket(int $catid, float $refundable, float $nonrefundable, float $free): void {
        global $DB;
        $record = $DB->get_record('enrol_wallet_balance', ['userid' => $this->userid, 'catid' => $catid], '*', MUST_EXIST);
        $this->assertEquals(
            [$refundable, $nonrefundable, $free],
            [(float)$record->refundable, (float)$record->nonrefundable, (float)$record->freegift]
        );
        $this->assertEquals(120, (new balance($this->userid))->get_total_balance());
    }

    /**
     * The money keeps its type, both sides are in the ledger, and only the chosen category changes.
     */
    public function test_move_between_categories(): void {
        global $DB, $USER;
        $sink = $this->redirectEvents();
        [$debitid, $creditid] = (new balance_op($this->userid))->move(0, $this->first, 110, 'Wrong category');
        $events = array_filter($sink->get_events(), fn ($e) => $e instanceof \enrol_wallet\event\transactions_triggered);
        $this->assertCount(2, $events);
        $this->assert_bucket(0, 0, 10, 10);
        $this->assert_bucket($this->first, 100, 10, 10);

        $debit = $DB->get_record('enrol_wallet_transactions', ['id' => $debitid]);
        $credit = $DB->get_record('enrol_wallet_transactions', ['id' => $creditid]);
        $this->assertEquals(['debit', 120, 10, 0], [$debit->type, $debit->balbefore, $debit->balance, $debit->category]);
        $this->assertEquals(['credit', 0, 110, $this->first], [$credit->type, $credit->balbefore, $credit->balance,
            $credit->category]);
        $this->assertStringContainsString('Wrong category', $debit->descripe);
        $this->assertEquals($USER->id, $debit->thingid);

        // The money of the parent category is not taken with the one of the child.
        (new balance_op($this->userid))->move($this->first, $this->second, 30, 'x');
        $this->assert_bucket($this->first, 70, 10, 10);
        $this->assert_bucket($this->second, 30, 0, 0);
        $this->assertEquals(30, (new balance_op($this->userid))->get_movable($this->second));

        // Money moved inside the wallets is not activity.
        $figures = dashboard::get_activity_figures();
        $this->assertEquals([120, 0], [$figures['credit'], $figures['debit']]);
    }

    /**
     * The balance of a deleted category can be taken, but nothing can be added to it.
     */
    public function test_deleted_category(): void {
        (new balance_op($this->userid))->move(0, $this->second, 50, 'x');
        \core_course_category::get($this->second)->delete_full(false);
        (new balance_op($this->userid))->move($this->second, 0, 50, 'x');
        $this->assert_bucket(0, 100, 20, 20);

        $this->expectException(\moodle_exception::class);
        (new balance_op($this->userid))->move(0, $this->second, 50, 'x');
    }

    /**
     * Change the money between refundable and non refundable.
     */
    public function test_change_type(): void {
        (new balance_op($this->userid))->move(0, 0, 40, 'x', balance_op::MOVE_TO_NONREFUNDABLE);
        $this->assert_bucket(0, 60, 60, 20);
        (new balance_op($this->userid))->move(0, 0, 50, 'x', balance_op::MOVE_TO_REFUNDABLE);
        // The gift is taken at last.
        $this->assert_bucket(0, 110, 10, 10);
    }

    /**
     * More than the balance, or a move to the same place, changes nothing.
     */
    public function test_refused(): void {
        global $DB;
        $count = $DB->count_records('enrol_wallet_transactions');
        $moves = [
            [0, $this->first, 121, 'x'],
            [0, $this->first, 0, 'x'],
            [$this->first, 0, 1, 'x'],
            [0, 0, 101, 'x', balance_op::MOVE_TO_NONREFUNDABLE],
            [0, 0, 21, 'x', balance_op::MOVE_TO_REFUNDABLE],
            [0, 0, 10, 'x'],
            [0, $this->first, 10, 'x', 'wrong'],
        ];
        foreach ($moves as $i => $move) {
            try {
                (new balance_op($this->userid))->move(...$move);
                $this->fail("Move $i must be refused.");
            } catch (negative_balance | \moodle_exception $e) {
                $this->assert_bucket(0, 100, 20, 20);
            }
        }
        $this->assertEquals($count, $DB->count_records('enrol_wallet_transactions'));
    }

    /**
     * The end of the refund period counts only the refundable money that was moved.
     */
    public function test_refund_period(): void {
        $trace = new \null_progress_trace();
        $data = (object)['userid' => $this->userid, 'amount' => 100, 'catid' => 0];
        // This takes only non refundable money.
        (new balance_op($this->userid))->move(0, 0, 20, 'x', balance_op::MOVE_TO_REFUNDABLE);
        $this->assertEquals(100, (new turn_non_refundable())->check_transform_validation($data, $trace));
        // And this takes 30 refundable.
        (new balance_op($this->userid))->move(0, $this->first, 30, 'x');
        $this->assertEquals(70, (new turn_non_refundable())->check_transform_validation($data, $trace));
    }

    /**
     * The form shows the balances and checks the amount.
     */
    public function test_form(): void {
        (new balance_op($this->userid))->move(0, $this->first, 30, 'x');
        $form = new move_balance_form(null, ['userid' => $this->userid]);
        $this->assertTrue($form->has_balance());
        $this->assertStringContainsString('30.00', $form->get_balances_table());

        $data = ['from' => 0, 'to' => $this->first, 'amount' => '90', 'reason' => 'x', 'type' => 'keep'];
        $this->assertSame([], $form->validation($data, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => '91'] + $data, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => '-1'] + $data, []));
        $this->assertArrayHasKey('reason', $form->validation(['reason' => ' '] + $data, []));
        $this->assertArrayHasKey('to', $form->validation(['to' => 0] + $data, []));
    }

    /**
     * A reset empties the main balance, and keeps the amount in the event.
     */
    public function test_reset_balance(): void {
        $sink = $this->redirectEvents();
        (new balance_op($this->userid))->reset_balance('x');
        $this->assertEquals(0, (new balance($this->userid))->get_main_balance());
        $events = array_filter($sink->get_events(), fn ($e) => $e instanceof \enrol_wallet\event\transactions_triggered);
        $this->assertEquals(120, reset($events)->other['amount']);
    }
}
