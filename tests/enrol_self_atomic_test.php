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

namespace enrol_wallet;

use enrol_wallet\local\config;
use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\coupons\generator;
use enrol_wallet\local\coupons\types\percent;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;
use enrol_wallet_plugin;

/**
 * The charge and the enrolment of a self enrolment are done together or not at all.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(enrol_wallet_plugin::class)]
final class enrol_self_atomic_test extends \advanced_testcase {
    /**
     * Throw a PHP error, as a broken observer does: the event manager does not catch the errors (only the exceptions).
     * @param \core\event\base $event
     */
    public static function broken_observer(\core\event\base $event): void {
        throw new \Error('Broken observer of ' . $event->eventname);
    }

    /**
     * The reset after a test keeps the replaced observers once (reloadaftertest): reset here too,
     * so the broken observer of a test does not break the setup of the next one.
     */
    protected function tearDown(): void {
        \core\event\manager::phpunit_reset();
        parent::tearDown();
    }

    /**
     * A course with a wallet instance costing 80, and a student with 200 in the wallet.
     * @return array [instance, student, course context]
     */
    private function setup_course(): array {
        global $DB;
        $this->resetAfterTest();
        // The test needs a real rollback, the reset by rollback of the test would hide it.
        $this->preventResetByRollback();
        $course = $this->getDataGenerator()->create_course();
        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $instance->customint6 = 1;
        $instance->cost = 80;
        $DB->update_record('enrol', $instance);
        enrol_wallet_plugin::get_plugin()->update_status($instance, ENROL_INSTANCE_ENABLED);

        $student = $this->getDataGenerator()->create_user();
        (new balance_op($student->id))->credit(200);
        $this->setUser($student);
        return [$instance, $student, \context_course::instance($course->id)];
    }

    /**
     * Check that nothing happened: the student is not charged and not enrolled.
     * @param \stdClass $student
     * @param \context_course $context
     */
    private function assert_nothing_happened(\stdClass $student, \context_course $context): void {
        global $DB;
        $this->assertFalse(is_enrolled($context, $student));
        $this->assertEquals(200, (new balance($student->id))->get_valid_balance());
        $this->assertFalse($DB->record_exists('enrol_wallet_transactions', ['userid' => $student->id, 'type' => 'debit']));
    }

    /**
     * An error in an observer of the debit: the student was charged and not enrolled, now neither.
     */
    public function test_error_while_charging(): void {
        [$instance, $student, $context] = $this->setup_course();
        \core\event\manager::phpunit_replace_observers([[
            'eventname' => '\enrol_wallet\event\transactions_triggered',
            'callback' => self::class . '::broken_observer',
        ]]);

        try {
            enrol_wallet_plugin::get_plugin()->enrol_self($instance, $student);
            $this->fail('The error of the observer is thrown.');
        } catch (\Error $e) {
            $this->assertStringContainsString('Broken observer', $e->getMessage());
        }
        $this->assert_nothing_happened($student, $context);
    }

    /**
     * Another student takes the last use of a coupon after the price was calculated: no charge and no enrolment.
     */
    public function test_coupon_used_up_by_another_student(): void {
        global $DB;
        [$instance, $student, $context] = $this->setup_course();
        config::make()->coupons = percent::TYPE;
        generator::create_coupon_record(code: 'ONCE', type: 'percent', value: 50, maxusage: 1);

        coupons::set_session_coupon('ONCE');
        $plugin = enrol_wallet_plugin::get_plugin();
        // The price is kept for the rest of the request.
        $this->assertEquals(40, $plugin->get_cost_after_discount($student->id, $instance));

        // The other student uses the coupon in another request.
        $DB->set_field('enrol_wallet_coupons', 'usetimes', 1, ['code' => 'ONCE']);

        try {
            $plugin->enrol_self($instance, $student);
            $this->fail('The coupon has no uses left.');
        } catch (\moodle_exception $e) {
            $this->assertSame('coupon_used_up', $e->errorcode);
        }
        $this->assert_nothing_happened($student, $context);
        $this->assertFalse($DB->record_exists('enrol_wallet_coupons_usage', ['userid' => $student->id]));

        // The student can enrol with the full price.
        $this->assertTrue(enrol_wallet_plugin::get_plugin()->enrol_self($instance, $student));
        $this->assertEquals(120, (new balance($student->id))->get_valid_balance());
    }

    /**
     * The coupon is used once by an enrolment.
     */
    public function test_coupon_is_used_with_the_enrolment(): void {
        global $DB;
        [$instance, $student, $context] = $this->setup_course();
        config::make()->coupons = percent::TYPE;
        generator::create_coupon_record(code: 'ONCE', type: 'percent', value: 50, maxusage: 1);

        coupons::set_session_coupon('ONCE');
        $this->assertTrue(enrol_wallet_plugin::get_plugin()->enrol_self($instance, $student));
        $this->assertTrue(is_enrolled($context, $student));
        $this->assertEquals(160, (new balance($student->id))->get_valid_balance());
        $this->assertEquals(1, $DB->get_field('enrol_wallet_coupons', 'usetimes', ['code' => 'ONCE']));
        $this->assertEquals(1, $DB->count_records('enrol_wallet_coupons_usage', ['code' => 'ONCE']));
        $this->assertNull(coupons::check_discount_coupon());
    }

    /**
     * An error in an observer of the enrolment: the student is not enrolled, and not charged.
     */
    public function test_error_while_enrolling(): void {
        [$instance, $student, $context] = $this->setup_course();
        \core\event\manager::phpunit_replace_observers([[
            'eventname' => '\core\event\user_enrolment_created',
            'callback' => self::class . '::broken_observer',
        ]]);

        try {
            enrol_wallet_plugin::get_plugin()->enrol_self($instance, $student);
            $this->fail('The error of the observer is thrown.');
        } catch (\Error $e) {
            $this->assertStringContainsString('Broken observer', $e->getMessage());
        }
        $this->assert_nothing_happened($student, $context);
    }

    /**
     * Without errors: enrolled and charged once.
     */
    public function test_enrolled_and_charged(): void {
        global $DB;
        [$instance, $student, $context] = $this->setup_course();

        $this->assertTrue(enrol_wallet_plugin::get_plugin()->enrol_self($instance, $student));
        $this->assertTrue(is_enrolled($context, $student));
        $this->assertEquals(120, (new balance($student->id))->get_valid_balance());
        $this->assertEquals(1, $DB->count_records('enrol_wallet_transactions', ['userid' => $student->id, 'type' => 'debit']));
    }

    /**
     * A request that passed the checks before another one enrolled the student charges nothing.
     */
    public function test_repeated_request_is_charged_once(): void {
        global $DB;
        [$instance, $student] = $this->setup_course();
        $plugin = enrol_wallet_plugin::get_plugin();
        (new balance_op($student->id))->credit(500);
        $before = (new balance($student->id))->get_valid_balance();
        $debits = ['userid' => $student->id, 'type' => 'debit'];

        // Both requests are allowed: the student is not enrolled yet.
        $this->setUser($student);
        $this->assertTrue($plugin->can_self_enrol($instance));
        $this->assertTrue($plugin->enrol_self($instance, $student));
        $after = (new balance($student->id))->get_valid_balance();
        $this->assertLessThan($before, $after);

        $this->assertFalse($plugin->enrol_self($instance, $student));
        $this->assertEquals($after, (new balance($student->id))->get_valid_balance());
        $this->assertEquals(1, $DB->count_records('enrol_wallet_transactions', $debits));

        // An enrolment that has ended can be bought again.
        $plugin->update_user_enrol($instance, $student->id, ENROL_USER_ACTIVE, time() - WEEKSECS, time() - DAYSECS);
        $this->assertTrue($plugin->enrol_self($instance, $student));
        $this->assertEquals(2, $DB->count_records('enrol_wallet_transactions', $debits));
    }
}
