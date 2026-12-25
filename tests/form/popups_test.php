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

namespace enrol_wallet\form;

use core_form\external\dynamic_form;
use enrol_wallet\local\config;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;

/**
 * Tests for the forms that change a balance in a popup.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\form\charge_popup
 * @covers     \enrol_wallet\form\move_balance_form
 * @covers     \enrol_wallet\form\correct_form
 */
#[\PHPUnit\Framework\Attributes\CoversClass(charge_popup::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(move_balance_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(correct_form::class)]
final class popups_test extends \advanced_testcase {
    #[\Override()]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        config::make()->walletsource = balance::MOODLE;
    }

    /**
     * Submit a form as the script does.
     *
     * @param  string $class
     * @param  array  $data
     * @return array  the data returned to the script, empty if the form is shown again with its errors.
     */
    private function submit(string $class, array $data): array {
        $result = dynamic_form::execute($class, http_build_query($class::mock_ajax_submit($data), '', '&'));

        return $result['submitted'] ? json_decode($result['data'], true) : [];
    }

    /**
     * Nothing is added before the manager confirms, and one confirmation is good for one time.
     */
    public function test_charge(): void {
        $user = $this->getDataGenerator()->create_user();
        $total = fn (): float => (float)(new balance($user->id))->get_total_balance();
        $data = ['op' => 'credit', 'value' => 40, 'userlist' => $user->id, 'category' => 0, 'reason' => 'Gift'];

        $first = $this->submit(charge_popup::class, $data);
        $this->assertStringContainsString('40', $first['confirm']);
        $this->assertEquals(0, $total());

        // The confirmation is for exactly this operation.
        $other = $this->submit(charge_popup::class, ['value' => 400, 'confirmtoken' => $first['token']] + $data);
        $this->assertArrayHasKey('confirm', $other);
        $this->assertEquals(0, $total());

        $data['confirmtoken'] = $first['token'];
        $this->assertSame(['done' => true], $this->submit(charge_popup::class, $data));
        $this->assertEquals(40, $total());

        // The same request again asks again.
        $this->assertArrayHasKey('confirm', $this->submit(charge_popup::class, $data));
        $this->assertEquals(40, $total());
    }

    /**
     * The scripts of the form are sent with the popup, for the id that its form has.
     */
    public function test_charge_scripts(): void {
        config::make()->conditionaldiscount_apply = 1;
        $this->getDataGenerator()->get_plugin_generator('enrol_wallet')->create_discount_rule(['cond' => 1000, 'percent' => 10]);

        $result = dynamic_form::execute(charge_popup::class, 'userid=' . get_admin()->id);
        $this->assertFalse($result['submitted']);
        $this->assertSame(1, preg_match('/<form[^>]* id="([^"]+)"/', $result['html'], $match));

        foreach (['balance', 'cdiscount'] as $module) {
            $this->assertMatchesRegularExpression("~enrol_wallet/$module'.*{$match[1]}~", $result['javascript']);
        }
    }

    /**
     * The rules of the page are the rules of the popup.
     */
    public function test_charge_errors(): void {
        $user = $this->getDataGenerator()->create_user();
        $data = ['op' => 'credit', 'value' => 40, 'userlist' => $user->id, 'category' => 0, 'reason' => 'Gift'];

        $this->assertSame([], $this->submit(charge_popup::class, ['reason' => ' '] + $data));
        $this->assertSame([], $this->submit(charge_popup::class, ['value' => -5] + $data));
        // More than the balance.
        $this->assertSame([], $this->submit(charge_popup::class, ['op' => 'debit'] + $data));
    }

    /**
     * Move a part of the balance.
     */
    public function test_move(): void {
        $user = $this->getDataGenerator()->create_user();
        (new balance_op($user->id))->credit(50);
        $data = ['userid' => $user->id, 'from' => 0, 'to' => 0, 'type' => balance_op::MOVE_TO_NONREFUNDABLE, 'amount' => 20];

        $this->assertSame([], $this->submit(move_balance_form::class, $data + ['reason' => '']));
        $this->assertSame(['done' => true], $this->submit(move_balance_form::class, $data + ['reason' => 'Agreed']));

        $balance = new balance($user->id);
        $this->assertEquals(50, $balance->get_total_balance());
        $this->assertEquals(20, $balance->get_total_nonrefundable());
    }

    /**
     * Undo a manual credit.
     */
    public function test_correct(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        (new balance_op($user->id))->credit(50, balance_op::USER, get_admin()->id, 'By hand');
        $id = $DB->get_field('enrol_wallet_transactions', 'id', ['userid' => $user->id], MUST_EXIST);

        $this->assertSame([], $this->submit(correct_form::class, ['id' => $id, 'reason' => '']));
        $this->assertSame(['done' => true], $this->submit(correct_form::class, ['id' => $id, 'reason' => 'Wrong user']));
        $this->assertEquals(0, (new balance($user->id))->get_total_balance());
    }

    /**
     * The popups are open by their name to any user, so each one checks the capability.
     *
     * @dataProvider forms_provider
     * @param string $class
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('forms_provider')]
    public function test_no_access(string $class): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        (new balance_op($user->id))->credit(50, balance_op::USER, get_admin()->id, 'By hand');
        $id = $DB->get_field('enrol_wallet_transactions', 'id', ['userid' => $user->id], MUST_EXIST);
        $this->setUser($user);

        $this->expectException(\required_capability_exception::class);
        dynamic_form::execute($class, "userid={$user->id}&id=$id");
    }

    /**
     * The forms.
     * @return array[]
     */
    public static function forms_provider(): array {
        return [
            'charge'  => [charge_popup::class],
            'move'    => [move_balance_form::class],
            'correct' => [correct_form::class],
        ];
    }
}
