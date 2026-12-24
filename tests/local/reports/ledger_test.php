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

namespace enrol_wallet\local\reports;

use enrol_wallet\local\config;
use enrol_wallet\local\wallet\balance_op;

/**
 * Tests of the queries of the wallet summary and the balance check.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\local\reports\ledger
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\local\reports\ledger::class)]
final class ledger_test extends \advanced_testcase {
    /**
     * Each month opens with the closing of the one before, also over a month without transactions.
     * Moves and deleted users are left out.
     */
    public function test_months(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();
        $gone = $this->getDataGenerator()->create_user();

        $this->add_row($user->id, 'credit', 100, make_timestamp(2025, 12, 31, 23), balance_op::C_PAYMENT);
        $this->add_row($user->id, 'credit', 50, make_timestamp(2026, 1, 10), balance_op::C_PAYMENT);
        $this->add_row($user->id, 'debit', 30, make_timestamp(2026, 1, 31, 23, 59), balance_op::D_ENROL_INSTANCE);
        $this->add_row($user->id, 'debit', 40, make_timestamp(2026, 3, 5), balance_op::MOVE);
        $this->add_row($user->id, 'credit', 40, make_timestamp(2026, 3, 5), balance_op::MOVE);
        $this->add_row($user->id, 'credit', 5, make_timestamp(2026, 3, 20, 23), null);
        // After the period.
        $this->add_row($user->id, 'credit', 1000, make_timestamp(2026, 3, 21), balance_op::C_PAYMENT);
        $this->add_row($gone->id, 'credit', 500, make_timestamp(2025, 11, 1), balance_op::C_PAYMENT);
        $this->add_row($gone->id, 'credit', 500, make_timestamp(2026, 1, 15), balance_op::C_PAYMENT);
        delete_user($gone);

        $months = ledger::get_months(make_timestamp(2026, 1, 1), make_timestamp(2026, 3, 20));

        $this->assertCount(3, $months);
        $this->assertEquals([100, 120, 120], array_column($months, 'opening'));
        $this->assertEquals([50, 0, 5], array_column($months, 'added'));
        $this->assertEquals([30, 0, 0], array_column($months, 'taken'));
        $this->assertEquals([120, 120, 125], array_column($months, 'closing'));
        $this->assertSame([2, 0, 1], array_column($months, 'number'));
        $this->assertEquals(make_timestamp(2026, 2, 1), $months[1]['time']);
    }

    /**
     * Empty and unknown sources are merged in "Other", moves are not listed.
     */
    public function test_by_source(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $time = make_timestamp(2026, 1, 10);

        $this->add_row($user->id, 'credit', 1, $time, null);
        $this->add_row($user->id, 'credit', 2, $time, '');
        $this->add_row($user->id, 'credit', 3, $time, 'something_old');
        $this->add_row($user->id, 'debit', 4, $time, balance_op::OTHER);
        $this->add_row($user->id, 'credit', 10, $time, balance_op::C_COUPON);
        $this->add_row($user->id, 'credit', 20, $time, balance_op::MOVE);

        $sources = ledger::get_by_source($time, $time);

        $this->assertSame([balance_op::C_COUPON, balance_op::OTHER], array_keys($sources));
        $this->assertEquals(10, $sources[balance_op::C_COUPON]['added']);
        $this->assertEquals(6, $sources[balance_op::OTHER]['added']);
        $this->assertEquals(4, $sources[balance_op::OTHER]['taken']);
        $this->assertSame(4, $sources[balance_op::OTHER]['number']);
        $this->assertSame(ledger::get_source_name(balance_op::OTHER), ledger::get_source_name(null));
    }

    /**
     * The payments and the refunds of each course, those of a deleted instance are kept in one row.
     */
    public function test_by_course(): void {
        global $DB;

        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $gone = $generator->create_user();
        $first = $generator->create_course();
        $second = $generator->create_course();
        $firstid = $DB->insert_record('enrol', ['enrol' => 'wallet', 'courseid' => $first->id]);
        $time = make_timestamp(2026, 1, 10);

        $this->add_row($user->id, 'debit', 100, $time, balance_op::D_ENROL_INSTANCE, $firstid);
        $this->add_row($user->id, 'debit', 50, $time, balance_op::D_ENROL_COURSE, $first->id);
        $this->add_row($user->id, 'credit', 80, $time, balance_op::C_UNENROL, $firstid);
        // Only a refund: the payment was before the period.
        $this->add_row($user->id, 'debit', 200, make_timestamp(2025, 12, 1), balance_op::D_ENROL_COURSE, $second->id);
        $secondid = $DB->insert_record('enrol', ['enrol' => 'wallet', 'courseid' => $second->id]);
        $this->add_row($user->id, 'credit', 25, $time, balance_op::C_ROLLBACK, $secondid);
        // The enrolment method is deleted.
        $this->add_row($user->id, 'debit', 10, $time, balance_op::D_ENROL_INSTANCE, $secondid + 1000);
        // Not an enrolment.
        $this->add_row($user->id, 'credit', 7, $time, balance_op::C_ROLLBACK, 0);
        $this->add_row($user->id, 'debit', 7, $time, balance_op::USER, $firstid);
        $this->add_row($gone->id, 'debit', 500, $time, balance_op::D_ENROL_INSTANCE, $firstid);
        delete_user($gone);

        $courses = ledger::get_by_course($time, $time);

        $this->assertEquals([$first->id, 0, $second->id], array_column($courses, 'courseid'));
        $this->assertEquals([150, 10, 0], array_column($courses, 'paid'));
        $this->assertSame([2, 1, 0], array_column($courses, 'payments'));
        $this->assertEquals([80, 0, 25], array_column($courses, 'refunded'));
        $this->assertSame([1, 0, 1], array_column($courses, 'refunds'));
        $this->assertEquals([70, 10, -25], array_column($courses, 'net'));
    }

    /**
     * Only the coupons that add money to the wallet have an amount.
     */
    public function test_by_coupon_type(): void {
        global $DB;

        $this->resetAfterTest();
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $time = make_timestamp(2026, 1, 10);
        $uses = [
            ['ONE', 'fixed', 50, $first->id, $time],
            ['ONE', 'fixed', 50, $second->id, $time],
            ['TWO', 'fixed', 20, $first->id, $time],
            ['HALF', 'percent', 50, $first->id, $time],
            ['OLD', 'unknown', 5, $first->id, $time],
            ['ONE', 'fixed', 50, $first->id, make_timestamp(2026, 1, 11)],
        ];

        foreach ($uses as [$code, $type, $value, $userid, $timeused]) {
            $DB->insert_record('enrol_wallet_coupons_usage', [
                'code'     => $code,
                'type'     => $type,
                'value'    => $value,
                'userid'   => $userid,
                'timeused' => $timeused,
            ]);
        }

        $this->assertEquals([
            ['type' => 'fixed', 'uses' => 3, 'coupons' => 2, 'users' => 2, 'added' => 120],
            ['type' => 'percent', 'uses' => 1, 'coupons' => 1, 'users' => 1, 'added' => null],
            ['type' => 'unknown', 'uses' => 1, 'coupons' => 1, 'users' => 1, 'added' => null],
        ], ledger::get_by_coupon_type($time, $time));
    }

    /**
     * The period must be in order and not too long.
     */
    public function test_check_range(): void {
        $this->resetAfterTest();

        $this->assertNull(ledger::check_range(make_timestamp(2026, 1, 1), make_timestamp(2026, 1, 1)));
        $this->assertNull(ledger::check_range(make_timestamp(2022, 1, 1), make_timestamp(2026, 12, 31)));
        $this->assertNotNull(ledger::check_range(make_timestamp(2021, 12, 31), make_timestamp(2026, 12, 31)));
        $this->assertNotNull(ledger::check_range(make_timestamp(2026, 1, 2), make_timestamp(2026, 1, 1)));
    }

    /**
     * What is owed in each category, a debt is counted alone.
     */
    public function test_liability(): void {
        global $DB;

        $this->resetAfterTest();
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $category = $this->getDataGenerator()->create_category();

        $this->add_balance($first->id, 0, 100, 30);
        $this->add_balance($second->id, 0, -15, 0);
        $this->add_balance($first->id, $category->id, 20, 0);

        $liability = ledger::get_liability();

        $this->assertEquals(
            ['refundable' => 100, 'nonrefundable' => 30, 'total' => 130, 'debt' => 15, 'users' => 1],
            $liability[0]
        );
        $this->assertEquals(20, $liability[$category->id]['total']);
        $this->assertEquals(2, $DB->count_records('enrol_wallet_balance', ['userid' => $first->id]));
    }

    /**
     * A changed balance and a balance without transactions are found, a correct user is not.
     */
    public function test_mismatches(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        config::make()->walletsource = 1;
        $correct = $this->getDataGenerator()->create_user();
        $edited = $this->getDataGenerator()->create_user();
        $noledger = $this->getDataGenerator()->create_user();
        $gone = $this->getDataGenerator()->create_user();

        (new balance_op($correct->id))->credit(100);
        (new balance_op($correct->id))->debit(40);
        (new balance_op($edited->id))->credit(50);
        $DB->set_field('enrol_wallet_balance', 'refundable', 60, ['userid' => $edited->id]);
        $this->add_balance($noledger->id, 0, 25, 0);
        $this->add_balance($gone->id, 0, 1000, 0);
        $DB->set_field('user', 'deleted', 1, ['id' => $gone->id]);

        $this->assertSame(2, ledger::count_mismatches());
        $mismatches = ledger::get_mismatches();
        // The biggest difference first.
        $this->assertEquals([$noledger->id, $edited->id], array_keys($mismatches));
        $this->assertEquals(-25, $mismatches[$noledger->id]->difference);
        $this->assertEquals(50, $mismatches[$edited->id]->ledger);
        $this->assertEquals(60, $mismatches[$edited->id]->storedbalance);
        $this->assertEquals([$edited->id], array_keys(ledger::get_mismatches(1, 1)));
    }

    /**
     * Write a transaction at a given time.
     *
     * @param int         $userid
     * @param string      $type
     * @param float       $amount
     * @param int         $time
     * @param string|null $opby
     * @param int         $thingid
     */
    private function add_row(int $userid, string $type, float $amount, int $time, ?string $opby, int $thingid = 0): void {
        global $DB;

        $DB->insert_record('enrol_wallet_transactions', [
            'userid'      => $userid,
            'type'        => $type,
            'amount'      => $amount,
            'opby'        => $opby,
            'thingid'     => $thingid,
            'timecreated' => $time,
        ]);
    }

    /**
     * Write a balance without any transaction.
     *
     * @param int   $userid
     * @param int   $catid
     * @param float $refundable
     * @param float $nonrefundable
     */
    private function add_balance(int $userid, int $catid, float $refundable, float $nonrefundable): void {
        global $DB;

        $DB->insert_record('enrol_wallet_balance', [
            'userid'        => $userid,
            'catid'         => $catid,
            'refundable'    => $refundable,
            'nonrefundable' => $nonrefundable,
        ]);
    }

    /**
     * Each transaction is in its week, the last week ends today, and moved money is not counted.
     */
    public function test_weeks(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();
        $op = new balance_op($user->id);
        $now = time();

        foreach ([[100, 0], [30, 8], [7, 100]] as [$amount, $days]) {
            $op->credit($amount);
            $id = $DB->get_field_sql('SELECT MAX(id) FROM {enrol_wallet_transactions}');
            $DB->set_field('enrol_wallet_transactions', 'timecreated', $now - $days * DAYSECS, ['id' => $id]);
        }
        $op->debit(20);
        $op->move(0, 0, 10, 'Test', balance_op::MOVE_TO_NONREFUNDABLE);

        $weeks = ledger::get_weeks(12, $now);
        $this->assertCount(12, $weeks);
        $this->assertEquals([100, 20], [$weeks[11]['added'], $weeks[11]['taken']]);
        $this->assertEquals([30, 0], [$weeks[10]['added'], $weeks[10]['taken']]);
        // The one of 100 days ago is before the first week.
        $this->assertEquals(130, array_sum(array_column($weeks, 'added')));
    }
}
