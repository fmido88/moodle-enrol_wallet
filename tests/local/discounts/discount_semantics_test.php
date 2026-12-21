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

namespace enrol_wallet\local\discounts;

/**
 * The meaning of the condition of a conditional discount rule (review finding D1, decided 2026-12-22: option A).
 *
 * The condition is the amount the user RECEIVES in the wallet, before the discount. The top up page takes the amount the user
 * wants to receive (get_applied_discount / get_the_before give what he pays), and the credit (get_the_rest) adds the rest
 * to the amount he paid. Both directions must agree. (The first review took the received value for a paid one and called
 * this a defect: it was not.)
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class discount_semantics_test extends \advanced_testcase {
    /**
     * Two rules: receive 100 or more and pay 20% less, receive 250 or more and pay 30% less.
     */
    private function create_rules(): void {
        global $DB;
        set_config('conditionaldiscount_apply', 1, 'enrol_wallet');

        foreach ([[100, 20], [250, 30]] as [$cond, $percent]) {
            $DB->insert_record('enrol_wallet_cond_discount', (object)[
                'cond' => $cond, 'percent' => $percent, 'category' => 0, 'timefrom' => 0, 'timeto' => 0, 'bundle' => null,
                'usermodified' => 0, 'timecreated' => time(), 'timemodified' => time(),
            ]);
        }
    }

    /**
     * What the user pays for an amount he wants to receive, plus what the credit adds, is what he wanted to receive.
     *
     * @param float $received
     * @param float $pay
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('received_amounts')]
    public function test_pay_plus_rest_equals_received(float $received, float $pay): void {
        $this->resetAfterTest();
        $this->create_rules();

        $topay = discount_rules::get_the_before($received, 0);
        $this->assertEqualsWithDelta($pay, $topay, 0.0001);

        [$rest] = discount_rules::get_the_rest($topay);
        $this->assertEqualsWithDelta($received, $topay + ($rest ?? 0), 0.0001);
    }

    /**
     * @return array
     */
    public static function received_amounts(): array {
        return [
            'below the first condition'  => [99.0, 99.0],
            'at the first condition'     => [100.0, 80.0],
            'between the conditions'     => [200.0, 160.0],
            'at the second condition'    => [250.0, 175.0],
            'above the second condition' => [400.0, 280.0],
        ];
    }

    /**
     * The discount found for an amount to receive is the same the page shows and the bundle card announces.
     */
    public function test_applied_discount_uses_the_received_amount(): void {
        $this->resetAfterTest();
        $this->create_rules();

        $this->assertEquals(0, discount_rules::get_applied_discount(99.0, 0));
        $this->assertEquals(20, discount_rules::get_applied_discount(100.0, 0));
        $this->assertEquals(20, discount_rules::get_applied_discount(249.0, 0));
        $this->assertEquals(30, discount_rules::get_applied_discount(250.0, 0));
    }

    /**
     * The inverse helpers.
     */
    public function test_before_and_after_are_inverse(): void {
        $this->resetAfterTest();
        $this->create_rules();

        $after = discount_rules::get_the_after(100.0, 0, 20.0);
        $this->assertEqualsWithDelta(125.0, $after, 0.0001);
        $this->assertEqualsWithDelta(100.0, discount_rules::get_the_before($after, 0, 20.0), 0.0001);
    }
}
