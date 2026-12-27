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

use core_external\external_api;
use enrol_wallet\local\config;
use enrol_wallet\local\coupons\generator;
use enrol_wallet\local\coupons\types\base as coupon_type;
use enrol_wallet\local\utils\mobile;
use enrol_wallet\local\wallet\balance;
use stdClass;

/**
 * Tests of the coupons in the wallet page of the Moodle app.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\external\mobile_coupon
 * @covers     \enrol_wallet\local\utils\mobile
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\external\mobile_coupon::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\local\utils\mobile::class)]
final class mobile_coupon_test extends \advanced_testcase {
    /**
     * The user of the app.
     * @var stdClass
     */
    private stdClass $user;

    /**
     * Allow coupons in the app, but not enrolment.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        coupon_type::enable_all_types();
        config::make()->currency = 'EGP';
        config::make()->catbalance = 1;
        config::make()->mobile_coupons = 1;
        $this->user = $this->getDataGenerator()->create_user();
        $this->setUser($this->user);
    }

    /**
     * Use a coupon as the app does.
     *
     * @param  string $code
     * @return array
     */
    private function use_coupon(string $code): array {
        return external_api::clean_returnvalue(mobile_coupon::execute_returns(), mobile_coupon::execute($code));
    }

    /**
     * The value is added one time, also when the phone repeats the request.
     */
    public function test_topup(): void {
        global $DB;

        generator::create_coupon_record(code: 'MANY', value: 50, type: 'fixed');

        $result = $this->use_coupon(' MANY ');
        $this->assertTrue($result['status']);
        $this->assertStringContainsString('50.00 EGP', $result['message']);

        $again = $this->use_coupon('MANY');
        $this->assertTrue($again['status']);
        $this->assertSame(get_string('mobile_couponrepeated', 'enrol_wallet'), $again['message']);
        $this->assertEquals(50, (new balance($this->user->id))->get_main_balance());
        $this->assertSame(1, $DB->count_records('enrol_wallet_coupons_usage'));

        // Later it is another use.
        $DB->set_field('enrol_wallet_coupons_usage', 'timeused', time() - mobile::REPEAT_TIME - 1);
        $this->assertTrue($this->use_coupon('MANY')['status']);
        $this->assertEquals(100, (new balance($this->user->id))->get_main_balance());
        $this->assertSame(2, $DB->count_records('enrol_wallet_coupons_usage'));
    }

    /**
     * A category coupon goes to the balance of its category.
     */
    public function test_category_coupon(): void {
        $category = $this->getDataGenerator()->create_category();
        generator::create_coupon_record(code: 'CAT', value: 30, type: 'category', category: $category->id);

        $this->assertTrue($this->use_coupon('CAT')['status']);

        $balance = new balance($this->user->id, $category->id);
        $this->assertEquals(0, $balance->get_main_balance());
        $this->assertEquals(30, $balance->get_valid_balance());
    }

    /**
     * Nothing is added by a coupon that cannot be used here.
     */
    public function test_refused(): void {
        global $DB;

        $other = $this->getDataGenerator()->create_user();
        generator::create_coupon_record(code: 'HALF', value: 50, type: 'percent');
        generator::create_coupon_record(code: 'OLD', value: 50, type: 'fixed', validto: time() - DAYSECS);
        generator::create_coupon_record(code: 'ONCE', value: 50, type: 'fixed', maxusage: 1);

        $discount = $this->use_coupon('HALF');
        $this->assertFalse($discount['status']);
        $this->assertSame(get_string('mobile_couponisdiscount', 'enrol_wallet'), $discount['message']);

        foreach (['OLD', 'NO<b>THING', 'NO&lt;b&gt;THING', ''] as $code) {
            $result = $this->use_coupon($code);
            $this->assertFalse($result['status'], $code);
            $this->assertNotEmpty($result['message'], $code);
        }

        $this->setUser($other);
        $this->assertTrue($this->use_coupon('ONCE')['status']);
        $this->setUser($this->user);
        $this->assertFalse($this->use_coupon('ONCE')['status']);

        $this->assertEquals(0, (new balance($this->user->id))->get_total_balance());
        $this->assertSame(1, $DB->count_records('enrol_wallet_coupons_usage'));
    }

    /**
     * Without the setting, neither the service nor the button.
     */
    public function test_disabled(): void {
        generator::create_coupon_record(code: 'MANY', value: 50, type: 'fixed');

        $page = \enrol_wallet\output\mobile::mobile_wallet();
        $this->assertStringContainsString('walletUseCoupon()', $page['templates'][0]['html']);
        $this->assertStringContainsString('enrol_wallet_mobile_coupon', $page['javascript']);
        $this->assertStringNotContainsString('[[mobile_', $page['javascript'] . $page['templates'][0]['html']);

        config::make()->mobile_coupons = 0;

        $page = \enrol_wallet\output\mobile::mobile_wallet();
        $this->assertStringNotContainsString('walletUseCoupon', $page['templates'][0]['html']);
        $this->assertStringNotContainsString('enrol_wallet_mobile_coupon', $page['javascript']);
        $this->assertFalse($this->use_coupon('MANY')['status']);
        $this->assertEquals(0, (new balance($this->user->id))->get_main_balance());
    }
}
