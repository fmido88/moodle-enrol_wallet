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

/**
 * Tests of the ledger integrity: one rounding boundary, atomic operations, and the stable results other plugins rely on.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\local\wallet\balance_op
 */
final class ledger_integrity_test extends \advanced_testcase {
    /**
     * Amounts are rounded once, to 3 decimals, when written.
     */
    public function test_amounts_are_rounded_to_three_decimals(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();

        $op = new balance_op($user->id);
        $this->assertTrue($op->credit(10.12345, balance_op::OTHER, 0, 'seed'));
        $this->assertEquals(10.123, (new balance($user->id))->get_main_balance());

        $row = $DB->get_record('enrol_wallet_transactions', ['userid' => $user->id, 'type' => 'credit'], '*', MUST_EXIST);
        $this->assertEquals(10.123, (float)$row->amount);
        $this->assertEquals(10.123, (float)$row->balance);

        // A 3 decimal currency: nothing is lost.
        $this->assertTrue((new balance_op($user->id))->debit(0.123, balance_op::OTHER, 0, 'small'));
        $this->assertEquals(10.0, (new balance($user->id))->get_main_balance());
    }

    /**
     * A refused debit writes nothing, and leaves the object usable.
     */
    public function test_refused_debit_changes_nothing(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();

        $op = new balance_op($user->id);
        $op->credit(50, balance_op::OTHER, 0, 'seed');
        $before = $DB->count_records('enrol_wallet_transactions', ['userid' => $user->id]);

        try {
            $op->debit(80, balance_op::OTHER, 0, 'too much');
            $this->fail('The debit must be refused.');
        } catch (negative_balance $e) {
            $this->assertInstanceOf(negative_balance::class, $e);
        }

        $this->assertEquals($before, $DB->count_records('enrol_wallet_transactions', ['userid' => $user->id]));
        $this->assertEquals(50.0, (new balance($user->id))->get_main_balance());
        $this->assertEquals(50.0, $op->get_main_balance());
    }

    /**
     * The refusal inside a bigger transaction does not cancel it (local_teachers and the shops catch it).
     */
    public function test_refused_debit_does_not_cancel_the_callers_transaction(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();
        $op = new balance_op($user->id);
        $op->credit(10, balance_op::OTHER, 0, 'seed');

        $transaction = $DB->start_delegated_transaction();
        try {
            $op->debit(80, balance_op::OTHER, 0, 'too much');
        } catch (negative_balance $e) {
            $this->assertInstanceOf(negative_balance::class, $e);
        }
        $this->assertTrue($op->debit(5, balance_op::OTHER, 0, 'fine'));
        $transaction->allow_commit();

        $this->assertEquals(5.0, (new balance($user->id))->get_main_balance());
    }

    /**
     * A debit that is cancelled by the caller is cancelled with the transaction, and the object reads the database again.
     */
    public function test_rolled_back_debit_leaves_the_balance_untouched(): void {
        global $DB;
        $this->resetAfterTest();
        // The test needs a real rollback, the reset by rollback of the test would hide it.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();
        $op = new balance_op($user->id);
        $op->credit(100, balance_op::OTHER, 0, 'seed');

        $transaction = $DB->start_delegated_transaction();
        $op->debit(30, balance_op::OTHER, 0, 'inside');

        try {
            $transaction->rollback(new \moodle_exception('error'));
        } catch (\moodle_exception $e) {
            $this->assertInstanceOf(\moodle_exception::class, $e);
        }

        $this->assertEquals(100.0, (new balance($user->id))->get_main_balance());
        $this->assertCount(0, $DB->get_records('enrol_wallet_transactions', ['userid' => $user->id, 'type' => 'debit']));
    }

    /**
     * The calls other plugins make keep working (local_teachers: debit with negative allowed, credit as a transfer).
     */
    public function test_calls_used_by_other_plugins_keep_working(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $teacher = $this->getDataGenerator()->create_user();

        $this->assertTrue((new balance_op($teacher->id))->debit(25, 'teachercharge', 7, 'charge', true));
        $this->assertEquals(-25.0, (new balance($teacher->id))->get_main_balance());

        $this->assertTrue((new balance_op($teacher->id))->credit(40, balance_op::C_TRANSFER, 0, 'pay', false));
        $this->assertEquals(15.0, (new balance($teacher->id))->get_main_balance());

        $opby = $DB->get_fieldset_select('enrol_wallet_transactions', 'opby', 'userid = ? ORDER BY id', [$teacher->id]);
        $this->assertSame(['teachercharge', balance_op::C_TRANSFER], array_values(array_filter($opby, fn($o) => $o !== '')));
    }

    /**
     * A user cannot transfer balance to himself (it only takes a fee).
     */
    public function test_cannot_transfer_to_yourself(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $config = \enrol_wallet\local\config::make();
        $config->transfer_enabled = 1;
        $config->transferpercent = 10;
        $config->transferfee_from = 'sender';

        $op = new balance_op($user->id);
        $op->credit(100, balance_op::OTHER, 0, 'seed');
        $before = $DB->count_records('enrol_wallet_transactions', ['userid' => $user->id]);

        $message = $op->transfer_to_other((object)['email' => $user->email, 'amount' => 50]);

        $this->assertSame(get_string('transfer_toself', 'enrol_wallet'), $message);
        $this->assertEquals($before, $DB->count_records('enrol_wallet_transactions', ['userid' => $user->id]));
        $this->assertEquals(100.0, (new balance($user->id))->get_main_balance());
    }
}
