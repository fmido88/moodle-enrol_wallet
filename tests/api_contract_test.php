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

use ReflectionClass;
use ReflectionMethod;

/**
 * The part of the enrol_wallet API that other plugins use (auth_wallet, availability_wallet, block_wallet, paygw_wallet and
 * local_teachers). A change that breaks one of these assertions breaks a sibling plugin: change the sibling in the same
 * step, keep an old name working as a deprecated wrapper, and only then update this list.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\local\wallet\balance_op
 */
final class api_contract_test extends \advanced_testcase {
    /**
     * The classes the sibling plugins import.
     *
     * @return array
     */
    public static function classes_provider(): array {
        return [
            'config'           => ['enrol_wallet\local\config'],
            'balance'          => ['enrol_wallet\local\wallet\balance'],
            'balance_op'       => ['enrol_wallet\local\wallet\balance_op'],
            'cm entity'        => ['enrol_wallet\local\entities\cm'],
            'section entity'   => ['enrol_wallet\local\entities\section'],
            'coupons'          => ['enrol_wallet\local\coupons\coupons'],
            'applycoupon form' => ['enrol_wallet\form\applycoupon_form'],
            'topup options'    => ['enrol_wallet\output\topup_options'],
            'wallet balance'   => ['enrol_wallet\output\wallet_balance'],
            'static renderer'  => ['enrol_wallet\output\static_renderer'],
            'output helper'    => ['enrol_wallet\output\helper'],
            'debit exception'  => ['enrol_wallet\exception\negative_balance'],
        ];
    }

    /**
     * Test the classes used by the sibling plugins exist.
     *
     * @param string $class
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('classes_provider')]
    public function test_classes_exist(string $class): void {
        $this->assertTrue(class_exists($class), "$class is used by a sibling wallet plugin.");
    }

    /**
     * Test the url enum used by availability_wallet and the transfer and top up links.
     */
    public function test_urls_enum_cases_exist(): void {
        $this->assertTrue(enum_exists(\enrol_wallet\local\urls\actions::class));
        $this->assertNotNull(\enrol_wallet\local\urls\actions::APPLY_COUPON);
    }

    /**
     * Test the operation constants used by the siblings, whose values are stored in the ledger.
     */
    public function test_balance_op_constants(): void {
        $class = new ReflectionClass(\enrol_wallet\local\wallet\balance_op::class);
        $expected = [
            'OTHER'            => 'other',
            'USER'             => 'user',
            'D_CM_ACCESS'      => 'cm',
            'D_SECTION_ACCESS' => 'section',
            'D_AUTH_FEE'       => 'authfee',
            'D_AUTH_EXTRA_FEE' => 'authextrafee',
            'C_TRANSFER'       => 'transfer',
        ];

        foreach ($expected as $name => $value) {
            $this->assertTrue($class->hasConstant($name), "balance_op::$name is used by a sibling plugin.");
            $this->assertSame($value, $class->getConstant($name), "The ledger stores balance_op::$name.");
        }
    }

    /**
     * Test the signatures of debit and credit (the parameter order and names are part of the contract).
     */
    public function test_debit_and_credit_signatures(): void {
        $debit = new ReflectionMethod(\enrol_wallet\local\wallet\balance_op::class, 'debit');
        $this->assertSame(
            ['amount', 'for', 'thingid', 'desc', 'neg'],
            array_map(fn ($p) => $p->getName(), $debit->getParameters())
        );
        $this->assertSame('bool', (string)$debit->getReturnType());

        $credit = new ReflectionMethod(\enrol_wallet\local\wallet\balance_op::class, 'credit');
        $this->assertSame(
            ['amount', 'by', 'thingid', 'desc', 'refundable', 'trigger'],
            array_map(fn ($p) => $p->getName(), $credit->getParameters())
        );
        $this->assertSame('bool', (string)$credit->getReturnType());

        $constructor = new ReflectionMethod(\enrol_wallet\local\wallet\balance_op::class, '__construct');
        $this->assertSame(
            ['userid', 'category'],
            array_map(fn ($p) => $p->getName(), $constructor->getParameters())
        );
    }

    /**
     * Test the balance readers and the static factories used by the siblings.
     */
    public function test_balance_methods(): void {
        $class = \enrol_wallet\local\wallet\balance::class;

        foreach (['get_total_balance', 'get_main_balance', 'get_valid_balance', 'get_total_free'] as $method) {
            $this->assertTrue(method_exists($class, $method), "balance::$method is used by a sibling plugin.");
            $this->assertSame('float', (string)(new ReflectionMethod($class, $method))->getReturnType());
        }

        foreach (['create_from_cm', 'create_from_section', 'create_from_instance'] as $method) {
            $reflection = new ReflectionMethod(\enrol_wallet\local\wallet\balance_op::class, $method);
            $this->assertTrue($reflection->isStatic(), "balance_op::$method is used by availability_wallet.");
        }
    }

    /**
     * Test the renderer helper and the block template used by block_wallet.
     */
    public function test_renderer_and_templates(): void {
        $this->assertTrue(method_exists(\enrol_wallet\output\helper::class, 'get_wallet_renderer'));

        $directory = \core_component::get_plugin_directory('enrol', 'wallet');
        $this->assertFileExists($directory . '/templates/wallet-block.mustache');
    }

    /**
     * Test the entity helpers used by availability_wallet.
     */
    public function test_entities_give_the_coupon_helper(): void {
        foreach ([\enrol_wallet\local\entities\cm::class, \enrol_wallet\local\entities\section::class] as $class) {
            $this->assertTrue(method_exists($class, 'get_coupon_helper'), "$class::get_coupon_helper is used by a sibling.");
            $this->assertTrue(method_exists($class, 'get_cost_after_discount'));
        }
    }

    /**
     * Contract with local_teachers: how a failed operation shows, and the ledger values it relies on.
     */
    public function test_failed_operations_leave_no_transaction_id(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $op = new \enrol_wallet\local\wallet\balance_op($user->id);

        $this->assertNull($op->get_transaction_id());
        $this->assertTrue($op->credit(10, \enrol_wallet\local\wallet\balance_op::C_TRANSFER, 0, 'pay', false, false));
        $this->assertNotEmpty($op->get_transaction_id());

        // A refused debit: the id of the earlier operation of the same object must not be left behind.
        try {
            $op->debit(500, \enrol_wallet\local\wallet\balance_op::OTHER, 0, 'too much');
            $this->fail('negative_balance expected');
        } catch (\enrol_wallet\exception\negative_balance $e) {
            $this->assertEmpty($op->get_transaction_id());
        }

        // The negative flag still lets the balance go below zero.
        $this->assertTrue($op->debit(500, \enrol_wallet\local\wallet\balance_op::OTHER, 0, 'charge', true));
        $this->assertNotEmpty($op->get_transaction_id());
        $this->assertLessThan(0, (new \enrol_wallet\local\wallet\balance($user->id))->get_main_balance());

        $this->assertSame('other', \enrol_wallet\local\wallet\balance_op::OTHER);
        $this->assertSame('user', \enrol_wallet\local\wallet\balance_op::USER);
    }
}
