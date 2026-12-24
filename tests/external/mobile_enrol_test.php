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
use enrol_wallet\local\wallet\balance;
use enrol_wallet_plugin;
use externallib_advanced_testcase;
use stdClass;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/webservice/tests/helpers.php');

/**
 * Tests of the price and the enrolment from the Moodle app.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\external\mobile_enrol
 * @covers     \enrol_wallet\external\mobile_quote
 * @covers     \enrol_wallet\local\utils\mobile
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\external\mobile_enrol::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\external\mobile_quote::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\local\utils\mobile::class)]
final class mobile_enrol_test extends externallib_advanced_testcase {
    /**
     * The course.
     * @var stdClass
     */
    private stdClass $course;

    /**
     * The wallet instance, with a cost of 80.
     * @var stdClass
     */
    private stdClass $instance;

    /**
     * The student, who has 100 in the wallet.
     * @var stdClass
     */
    private stdClass $user;

    /**
     * A course that costs 80, a student with 100, and the enrolment in the app allowed.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $generator = $this->getDataGenerator()->get_plugin_generator('enrol_wallet');
        $this->course = $this->getDataGenerator()->create_course(['fullname' => 'Physics']);
        $this->instance = $generator->create_wallet_instance(['courseid' => $this->course->id, 'cost' => 80]);
        $this->user = $this->getDataGenerator()->create_user();
        $generator->create_wallet_balance(['userid' => $this->user->id, 'balance' => 100]);

        config::make()->currency = 'EGP';
        config::make()->mobile_spend = 1;
        $this->setUser($this->user);
    }

    /**
     * Ask for the price as the app does.
     *
     * @param  string $coupon
     * @return array
     */
    private function quote(string $coupon = ''): array {
        $result = mobile_quote::execute($this->instance->id, $coupon);

        return external_api::clean_returnvalue(mobile_quote::execute_returns(), $result);
    }

    /**
     * Enrol as the app does.
     *
     * @param  float  $expected
     * @param  string $coupon
     * @return array
     */
    private function enrol(float $expected, string $coupon = ''): array {
        $result = mobile_enrol::execute($this->instance->id, $expected, $coupon);

        return external_api::clean_returnvalue(mobile_enrol::execute_returns(), $result);
    }

    /**
     * Check the balance and the enrolment of the student.
     *
     * @param  float $balance
     * @param  bool  $enrolled
     * @return void
     */
    private function assert_state(float $balance, bool $enrolled): void {
        $this->assertEquals($balance, (new balance($this->user->id))->get_total_balance());
        $this->assertSame($enrolled, is_enrolled(\context_course::instance($this->course->id), $this->user));
    }

    /**
     * The price is displayed, then the student pays it once.
     */
    public function test_enrol(): void {
        $quote = $this->quote();
        $this->assertSame('Physics', $quote['coursename']);
        $this->assertEquals(80, $quote['costafter']);
        $this->assertSame('100.00 EGP', $quote['balancetext']);
        $this->assertTrue($quote['canenrol']);
        $this->assert_state(100, false);

        $this->assertTrue($this->enrol(80)['status']);
        $this->assert_state(20, true);

        // A second tap does not charge again, and the app is told that the user is enrolled.
        $this->assertTrue($this->enrol(80)['status']);
        $this->assert_state(20, true);
    }

    /**
     * Nothing is charged when the price changed after the user confirmed it.
     */
    public function test_price_changed(): void {
        $result = $this->enrol(50);

        $this->assertFalse($result['status']);
        $this->assertSame(get_string('mobile_pricechanged', 'enrol_wallet'), $result['message']);
        $this->assert_state(100, false);
    }

    /**
     * With a low balance the app still offers the enrolment, to tell what is missing.
     */
    public function test_low_balance(): void {
        $this->instance = $this->getDataGenerator()->get_plugin_generator('enrol_wallet')
            ->create_wallet_instance(['courseid' => $this->course->id, 'cost' => 130]);

        $quote = $this->quote();
        $this->assertFalse($quote['canenrol']);
        $this->assertTrue($quote['lowbalance']);
        $this->assertStringContainsString('30.00 EGP', $quote['message']);
        $this->assertSame('', $quote['topupurl']);

        $this->assertFalse($this->enrol(130)['status']);
        $this->assert_state(100, false);

        // The app hides an enrolment method without a true status.
        $plugin = enrol_wallet_plugin::get_plugin();
        $this->assertTrue($plugin->get_enrol_info($this->instance)->status);

        config::make()->mobile_spend = 0;
        $this->assertSame(enrol_wallet_plugin::INSUFFICIENT_BALANCE, $plugin->get_enrol_info($this->instance)->status);

        config::make()->mobile_weblink = 1;
        config::make()->mobile_spend = 1;
        $this->assertStringContainsString('/enrol/wallet/wallet.php', $this->quote()['topupurl']);
    }

    /**
     * A discount coupon is checked and used in the same request.
     */
    public function test_discount_coupon(): void {
        global $DB;

        $generator = $this->getDataGenerator()->get_plugin_generator('enrol_wallet');
        $generator->create_wallet_coupon(['code' => 'half', 'type' => 'percent', 'value' => 50, 'maxusage' => 1]);
        config::make()->mobile_coupons = 1;

        $quote = $this->quote('half');
        $this->assertSame('', $quote['couponerror']);
        $this->assertEquals(40, $quote['costafter']);
        // Asking for the price does not use the coupon, and the next request does not know it.
        $this->assertEquals(0, $DB->get_field('enrol_wallet_coupons', 'usetimes', ['code' => 'half']));
        $this->assertEquals(80, $this->quote()['costafter']);

        $this->assertTrue($this->enrol(40, 'half')['status']);
        $this->assert_state(60, true);
        $this->assertEquals(1, $DB->get_field('enrol_wallet_coupons', 'usetimes', ['code' => 'half']));
    }

    /**
     * The balance is enough only with the coupon.
     */
    public function test_coupon_makes_it_affordable(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('enrol_wallet');
        $this->instance = $generator->create_wallet_instance(['courseid' => $this->course->id, 'cost' => 130]);
        $generator->create_wallet_coupon(['code' => 'half', 'type' => 'percent', 'value' => 50]);
        config::make()->mobile_coupons = 1;

        $this->assertFalse($this->quote()['canenrol']);

        $quote = $this->quote('half');
        $this->assertTrue($quote['canenrol']);
        $this->assertEquals(65, $quote['costafter']);

        // Without the coupon it is still too expensive.
        $this->assertFalse($this->quote()['canenrol']);
        $this->assertFalse($this->enrol(65)['status']);
        $this->assert_state(100, false);

        $this->assertTrue($this->enrol(65, 'half')['status']);
        $this->assert_state(35, true);
    }

    /**
     * Coupons that are wrong, of another type, or not allowed in the app are refused and nothing is charged.
     */
    public function test_refused_coupons(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('enrol_wallet');
        $generator->create_wallet_coupon(['code' => 'half', 'type' => 'percent', 'value' => 50]);
        $generator->create_wallet_coupon(['code' => 'gift', 'type' => 'fixed', 'value' => 10]);

        // Coupons are off in the app by default.
        $this->assertFalse($this->quote()['coupons']);
        $this->assertSame(get_string('mobile_couponsdisabled', 'enrol_wallet'), $this->enrol(40, 'half')['message']);

        config::make()->mobile_coupons = 1;
        $this->assertTrue($this->quote()['coupons']);

        foreach (['not<b>hing', 'not&lt;b&gt;hing', 'gift'] as $code) {
            $quote = $this->quote($code);
            $this->assertNotEmpty($quote['couponerror']);
            $this->assertEquals(80, $quote['costafter']);
            $this->assertFalse($this->enrol(80, $code)['status']);
        }

        $this->assert_state(100, false);
    }

    /**
     * A user without the permission to enrol cannot do it from the app.
     */
    public function test_without_capability(): void {
        global $CFG;

        $context = \context_course::instance($this->course->id);
        assign_capability('enrol/wallet:enrolself', CAP_PROHIBIT, $CFG->defaultuserroleid, $context->id, true);

        $this->assertFalse($this->enrol(80)['status']);
        $this->assert_state(100, false);
    }

    /**
     * The services refuse when the balance must not be spent in the app.
     */
    public function test_spending_disabled(): void {
        config::make()->mobile_spend = 0;

        foreach ([fn () => $this->quote(), fn () => $this->enrol(80)] as $call) {
            try {
                $call();
                $this->fail('The service must refuse.');
            } catch (\moodle_exception $e) {
                $this->assertSame('mobile_spenddisabled', $e->errorcode);
            }
        }

        $this->assert_state(100, false);
    }

    /**
     * A hidden course cannot be bought.
     */
    public function test_hidden_course(): void {
        global $DB;

        $DB->set_field('course', 'visible', 0, ['id' => $this->course->id]);
        rebuild_course_cache($this->course->id, true);

        $this->expectException(\moodle_exception::class);
        $this->enrol(80);
    }

    /**
     * A disabled instance cannot be used.
     */
    public function test_disabled_instance(): void {
        global $DB;

        $DB->set_field('enrol', 'status', ENROL_INSTANCE_DISABLED, ['id' => $this->instance->id]);

        $this->expectException(\moodle_exception::class);
        $this->enrol(80);
    }
}
