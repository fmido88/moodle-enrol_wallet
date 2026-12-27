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
use enrol_wallet\output\mobile as output;
use stdClass;

/**
 * Tests of sending balance to another user in the Moodle app.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\external\mobile_transfer
 * @covers     \enrol_wallet\local\utils\mobile_transfer
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\external\mobile_transfer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\local\utils\mobile_transfer::class)]
final class mobile_transfer_test extends \advanced_testcase {
    /** @var stdClass The user of the app, with 100 in the wallet. */
    private stdClass $sender;

    /** @var stdClass The other user. */
    private stdClass $receiver;

    /**
     * Two users, and transfers with a fee of 10% paid by the sender.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->redirectMessages();

        $config = config::make();
        $config->currency = 'EGP';
        $config->mobile_spend = 1;
        $config->transfer_enabled = 1;
        $config->transferpercent = 10;
        $config->transferfee_from = 'sender';
        $config->mintransfer = 5;

        $generator = $this->getDataGenerator();
        $this->sender = $generator->create_user(['email' => 'sender@example.com']);
        $this->receiver = $generator->create_user(['email' => 'receiver@example.com']);
        $generator->get_plugin_generator('enrol_wallet')->create_wallet_balance(['userid' => $this->sender->id, 'balance' => 100]);
        $this->setUser($this->sender);
    }

    /**
     * Call the web service as the app does.
     *
     * @param  string     $email
     * @param  float      $amount
     * @param  float|null $expected null to only check.
     * @return array
     */
    private function transfer(string $email, float $amount, ?float $expected = null): array {
        $result = mobile_transfer::execute($email, $amount, 0, $expected !== null, (float)$expected);

        return external_api::clean_returnvalue(mobile_transfer::execute_returns(), $result);
    }

    /**
     * Check the balances of both users.
     *
     * @param float $sender
     * @param float $receiver
     */
    private function assert_balances(float $sender, float $receiver): void {
        $this->assertEqualsWithDelta($sender, (new balance($this->sender->id))->get_total_balance(), 0.001);
        $this->assertEqualsWithDelta($receiver, (new balance($this->receiver->id))->get_total_balance(), 0.001);
    }

    /**
     * The check moves nothing, and a repeated request sends one time.
     */
    public function test_transfer(): void {
        global $DB;

        $check = $this->transfer(' receiver@example.com ', 30);
        $this->assertTrue($check['status']);
        $this->assertSame('33.00 EGP', $check['debittext']);
        $this->assertSame('30.00 EGP', $check['credittext']);
        $this->assert_balances(100, 0);

        $this->assertTrue($this->transfer('receiver@example.com', 30, 33)['status']);
        $this->assert_balances(67, 30);

        // Each of them sees the other one in the transaction.
        $descriptions = $DB->get_records_menu('enrol_wallet_transactions', ['opby' => 'user'], '', 'userid, descripe');
        $expected = 'Sent 30.00 EGP to ' . fullname($this->receiver) . ', with a transfer fee of 3.00 EGP';
        $this->assertSame($expected, $descriptions[$this->sender->id]);
        $received = $DB->get_field('enrol_wallet_transactions', 'descripe', ['userid' => $this->receiver->id], MUST_EXIST);
        $this->assertStringContainsString('Received 30.00 EGP from ' . fullname($this->sender), $received);

        $repeated = $this->transfer('receiver@example.com', 30, 33);
        $this->assertTrue($repeated['status']);
        $this->assertSame(get_string('mobile_transferrepeated', 'enrol_wallet'), $repeated['message']);
        $this->assert_balances(67, 30);

        // Another amount is another transfer, and so is the same one later.
        $this->assertTrue($this->transfer('receiver@example.com', 10, 11)['status']);
        $this->assert_balances(56, 40);
        $DB->execute('UPDATE {enrol_wallet_transactions} SET timecreated = timecreated - 100');
        $this->assertTrue($this->transfer('receiver@example.com', 30, 33)['status']);
        $this->assert_balances(23, 70);
    }

    /**
     * Nothing moves when the transfer is not valid or is not what the user confirmed.
     */
    public function test_refused(): void {
        $this->getDataGenerator()->create_user(['email' => 'gone@example.com', 'suspended' => 1]);
        $requests = [
            ['receiver@example.com', 95],
            ['receiver@example.com', 4],
            ['receiver@example.com', 0],
            ['receiver@example.com', -20],
            ['sender@example.com', 20],
            ['gone@example.com', 20],
            ['no<b>body', 20],
            ['', 20],
        ];

        foreach ($requests as [$email, $amount]) {
            $this->assertFalse($this->transfer($email, $amount)['status'], "$email $amount");
            $result = $this->transfer($email, $amount, $amount * 1.1);
            $this->assertFalse($result['status'], "$email $amount");
            $this->assertNotEmpty($result['message']);
        }

        $changed = $this->transfer('receiver@example.com', 20, 20);
        $this->assertSame(get_string('mobile_pricechanged', 'enrol_wallet'), $changed['message']);
        $this->assert_balances(100, 0);
    }

    /**
     * The page and the button are in the app only if everything allows it.
     */
    public function test_page(): void {
        $button = fn() => str_contains(output::mobile_wallet()['templates'][0]['html'], 'method="mobile_transfer"');
        $this->assertTrue($button());

        $page = output::mobile_transfer();
        $this->assertStringContainsString('100.00 EGP', $page['templates'][0]['html']);
        $this->assertStringContainsString('10%', $page['templates'][0]['html']);
        $this->assertStringContainsString('enrol_wallet_mobile_transfer', $page['javascript']);
        $this->assertSame('0', $page['otherdata']['category']);

        foreach (['mobile_spend', 'transfer_enabled'] as $name) {
            config::make()->$name = 0;
            $this->assertFalse($button());

            try {
                $this->transfer('receiver@example.com', 20, 22);
                $this->fail("A transfer must be refused without $name.");
            } catch (\moodle_exception $e) {
                $this->assertSame('transfer_notenabled', $e->errorcode);
            }
            config::make()->$name = 1;
        }

        $this->setGuestUser();
        $this->expectException(\moodle_exception::class);
        output::mobile_transfer();
    }
}
