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

namespace enrol_wallet\output;

use core_reportbuilder\system_report_factory;
use enrol_wallet\local\config;
use enrol_wallet\local\wallet\balance_op;
use enrol_wallet\reportbuilder\local\systemreports\transactions;

/**
 * Tests of the transactions chart.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\output\transaction_chart
 */
final class transaction_chart_test extends \advanced_testcase {
    /**
     * Each category shows its own balance, also in the weeks before its first transaction.
     */
    public function test_balance_of_each_category(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        config::make()->catbalance = 1;

        $user = $this->getDataGenerator()->create_user();
        $cat1 = $this->getDataGenerator()->create_category(['name' => 'First']);
        $cat2 = $this->getDataGenerator()->create_category(['name' => 'Second']);

        // The site balance is used three weeks ago, so both categories need their balance in weeks without transactions.
        $this->credit_at($user->id, 0, 10, 3);
        $this->credit_at($user->id, $cat1->id, 20, 2);
        $this->credit_at($user->id, $cat2->id, 30, 0);
        $this->assertEquals(3, $DB->count_records('enrol_wallet_transactions'));

        $report = system_report_factory::create(transactions::class, \core\context\system::instance());
        $method = new \ReflectionMethod(transaction_chart::class, 'get_chart_data');
        $data = $method->invoke(new transaction_chart($report));

        $first = $data["{$cat1->id}-First"];
        $second = $data["{$cat2->id}-Second"];

        $this->assertEquals(0, reset($first));
        $this->assertEquals(20, end($first));
        $this->assertEquals(0, reset($second));
        $this->assertEquals(30, end($second));
        $this->assertEquals(60, array_sum($data['credit']));
    }

    /**
     * What was taken is a positive number in red, what was added is in green, and the charts are in columns.
     */
    public function test_credit_and_debit(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();

        // No transactions, no charts.
        $report = system_report_factory::create(transactions::class, \core\context\system::instance());
        $this->assertSame('', (new transaction_chart($report))->get_output($PAGE->get_renderer('core')));

        $user = $this->getDataGenerator()->create_user();
        $this->credit_at($user->id, 0, 50, 0);
        (new balance_op($user->id))->debit(20, balance_op::OTHER, 0, 'Test');

        $chart = new transaction_chart($report);
        $series = [];

        foreach ($chart->get_chart()[0]->get_series() as $item) {
            $series[$item->get_label()] = [array_sum($item->get_values()), $item->get_color()];
        }

        $this->assertEquals([50, transaction_chart::COLOR_CREDIT], $series[get_string('credit', 'enrol_wallet')]);
        $this->assertEquals([20, transaction_chart::COLOR_DEBIT], $series[get_string('debit', 'enrol_wallet')]);

        $html = $chart->get_output($PAGE->get_renderer('core'));
        $this->assertSame(2, substr_count($html, 'col-lg-6'));
    }

    /**
     * Credit a balance and move the transaction back in time.
     *
     * @param int   $userid
     * @param int   $catid
     * @param float $amount
     * @param int   $weeksago
     */
    private function credit_at(int $userid, int $catid, float $amount, int $weeksago): void {
        global $DB;
        $op = new balance_op($userid, $catid);
        $op->credit($amount);
        $id = $DB->get_field_sql('SELECT MAX(id) FROM {enrol_wallet_transactions}');
        $DB->set_field('enrol_wallet_transactions', 'timecreated', time() - $weeksago * WEEKSECS, ['id' => $id]);
    }
}
