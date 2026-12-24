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

use enrol_wallet\form\bulk_balance_form;
use enrol_wallet\local\config;
use enrol_wallet\local\reports\ledger;

/**
 * Credit or debit many users at once.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(bulk_op::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(bulk_balance_form::class)]
final class bulk_op_test extends \advanced_testcase {
    /** @var int[] */
    private array $users = [];

    /**
     * Three users without money.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $config = config::make();
        $config->walletsource = balance::MOODLE;
        $config->catbalance = 0;
        $config->conditionaldiscount_apply = 0;

        $this->setAdminUser();
        $this->users = [];

        for ($i = 0; $i < 3; $i++) {
            $this->users[] = (int)$this->getDataGenerator()->create_user()->id;
        }
    }

    /**
     * The balance that can be used in a category.
     * @param  int   $userid
     * @param  int   $catid
     * @return float
     */
    private function get_balance(int $userid, int $catid = 0): float {
        return (new balance_op($userid, $catid ?: balance::MAIN_ONLY))->get_valid_balance();
    }

    /**
     * A user in the list and in the cohort is credited once.
     */
    public function test_credit_list_and_cohort(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/cohort/lib.php');
        [$a, $b, $c] = $this->users;
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $b);
        cohort_add_member($cohort->id, $c);

        $userids = bulk_op::resolve_users([$a, $b, $b], $cohort->id);
        $this->assertSame([$a, $b, $c], $userids);

        $operation = new bulk_op(bulk_op::CREDIT, 50, 0, 'Gift');
        $preview = $operation->preview($userids);
        $this->assertEquals(0, $DB->count_records('enrol_wallet_transactions'));
        $this->assertEquals([3, 0, 150], [$preview['changed'], $preview['skipped'], $preview['total']]);

        $result = $operation->run($userids);
        $this->assertCount(3, $result['done']);
        $this->assertSame([], $result['failed']);
        $this->assertEquals(150, $result['total']);

        foreach ($userids as $id) {
            $this->assertEquals(50, $this->get_balance($id));
            $record = $DB->get_record('enrol_wallet_transactions', ['userid' => $id], '*', MUST_EXIST);
            $this->assertEquals([balance_op::USER, $USER->id], [$record->opby, $record->thingid]);
            $this->assertStringContainsString(': Gift', $record->descripe);
        }
        $this->assertSame(0, ledger::count_mismatches());
    }

    /**
     * A debit never takes a part of the amount, and never makes a balance negative.
     */
    public function test_debit_not_enough(): void {
        global $DB;
        [$a, $b] = $this->users;
        (new balance_op($a))->credit(100);
        (new balance_op($b))->credit(10);

        $operation = new bulk_op(bulk_op::DEBIT, 30, 0, 'Fees');
        $preview = $operation->preview([$a, $b]);
        $this->assertEquals([1, 1, 30], [$preview['changed'], $preview['skipped'], $preview['total']]);
        $this->assertEquals(70, $preview['users'][$a]['after']);
        $this->assertNotNull($preview['users'][$b]['skip']);

        // Even if the user is given to run(), nothing is taken.
        $result = $operation->run([$a, $b]);
        $this->assertSame([$a], array_keys($result['done']));
        $this->assertSame([$b], array_keys($result['skipped']));
        $this->assertSame([], $result['failed']);
        $this->assertEquals(70, $this->get_balance($a));
        $this->assertEquals(10, $this->get_balance($b));
        $this->assertEquals(1, $DB->count_records('enrol_wallet_transactions', ['userid' => $b]));
        $this->assertSame(0, ledger::count_mismatches());
    }

    /**
     * Deleted, suspended, guest and nonexistent users are skipped, also if it happened after the preview.
     */
    public function test_unusable_users(): void {
        global $CFG, $DB;
        [$a, $b, $c] = $this->users;
        $DB->set_field('user', 'suspended', 1, ['id' => $b]);
        delete_user(\core_user::get_user($c));

        $ids = [$a, $b, $c, (int)$CFG->siteguest, 999999];
        $operation = new bulk_op(bulk_op::CREDIT, 5, 0, 'x');
        $preview = $operation->preview(bulk_op::resolve_users($ids));
        $this->assertEquals([1, 4], [$preview['changed'], $preview['skipped']]);

        $DB->set_field('user', 'suspended', 1, ['id' => $a]);
        $result = $operation->run($ids);
        $this->assertSame([], $result['done']);
        $this->assertCount(5, $result['skipped']);
        $this->assertEquals(0, $DB->count_records('enrol_wallet_transactions'));
    }

    /**
     * The balance of a category, which can also use the main balance.
     */
    public function test_category(): void {
        config::make()->catbalance = 1;
        [$a, $b] = $this->users;
        $category = (int)$this->getDataGenerator()->create_category()->id;
        (new balance_op($a))->credit(20);

        $credit = new bulk_op(bulk_op::CREDIT, 50, $category, 'x');
        $preview = $credit->preview([$a, $b]);
        $result = $credit->run([$a, $b]);

        foreach ([$a, $b] as $id) {
            $this->assertEquals($preview['users'][$id]['after'], $result['done'][$id]['after']);
            $this->assertEquals($preview['users'][$id]['after'], $this->get_balance($id, $category));
        }
        $this->assertEquals(20, $this->get_balance($a));
        $this->assertEquals(0, $this->get_balance($b));

        $debit = new bulk_op(bulk_op::DEBIT, 60, $category, 'x');
        $preview = $debit->preview([$a, $b]);
        $this->assertEquals([1, 1], [$preview['changed'], $preview['skipped']]);
        $result = $debit->run([$a]);
        $this->assertEquals(10, $result['done'][$a]['after']);
        $this->assertEquals(10, $this->get_balance($a, $category));
        $this->assertEquals(50, $this->get_balance($b, $category));
        $this->assertSame(0, ledger::count_mismatches());
    }

    /**
     * The preview has the money added by the conditional discount.
     */
    public function test_conditional_discount(): void {
        config::make()->conditionaldiscount_apply = 1;
        $this->getDataGenerator()->get_plugin_generator('enrol_wallet')
            ->create_discount_rule(['cond' => 100, 'percent' => 10]);
        [$a] = $this->users;

        $operation = new bulk_op(bulk_op::CREDIT, 90, 0, 'x');
        $preview = $operation->preview([$a]);
        $this->assertEquals(10, $preview['users'][$a]['extra']);
        $this->assertEquals(100, $preview['total']);

        $result = $operation->run([$a]);
        $this->assertEquals($preview['users'][$a]['after'], $result['done'][$a]['after']);
        $this->assertEquals($preview['total'], $result['total']);
        $this->assertEquals(100, $this->get_balance($a));

        // A debit has no extra money.
        $preview = (new bulk_op(bulk_op::DEBIT, 90, 0, 'x'))->preview([$a]);
        $this->assertEquals(10, $preview['users'][$a]['after']);
        $this->assertSame(0, ledger::count_mismatches());
    }

    /**
     * An extra money which is rounded to nothing does not make the credit a failure.
     */
    public function test_extra_rounded_to_zero(): void {
        config::make()->conditionaldiscount_apply = 1;
        $this->getDataGenerator()->get_plugin_generator('enrol_wallet')
            ->create_discount_rule(['cond' => 0.001, 'percent' => 10]);
        [$a] = $this->users;

        $result = (new bulk_op(bulk_op::CREDIT, 0.001, 0, 'x'))->run([$a]);
        $this->assertSame([], $result['failed']);
        $this->assertSame([$a], array_keys($result['done']));
    }

    /**
     * No more than the limit at once.
     */
    public function test_limit(): void {
        global $CFG, $DB;
        $records = [];

        for ($i = 0; $i <= bulk_op::MAX_USERS; $i++) {
            $records[] = (object)[
                'username'   => "bulk$i",
                'password'   => AUTH_PASSWORD_NOT_CACHED,
                'firstname'  => 'Bulk',
                'lastname'   => (string)$i,
                'email'      => "bulk$i@example.com",
                'mnethostid' => $CFG->mnet_localhost_id,
                'confirmed'  => 1,
            ];
        }
        $DB->insert_records('user', $records);
        $ids = $DB->get_fieldset_select('user', 'id', $DB->sql_like('username', '?'), ['bulk%']);

        $this->assertCount(bulk_op::MAX_USERS, bulk_op::resolve_users(\array_slice($ids, 1)));
        $this->expectException(\moodle_exception::class);
        bulk_op::resolve_users($ids);
    }

    /**
     * The cohorts of the site are seen only with the capability.
     */
    public function test_cohort_access(): void {
        $cohort = $this->getDataGenerator()->create_cohort();
        $this->assertArrayHasKey((int)$cohort->id, bulk_op::get_visible_cohorts());

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame([], bulk_op::get_visible_cohorts());

        $this->expectException(\moodle_exception::class);
        bulk_op::resolve_users([], $cohort->id);
    }

    /**
     * The form checks the data.
     */
    public function test_form(): void {
        global $DB;
        [$a] = $this->users;
        $empty = $this->getDataGenerator()->create_cohort();
        $form = new bulk_balance_form();
        $data = ['operation' => 'credit', 'users' => [$a], 'cohort' => 0, 'amount' => '10', 'reason' => 'x'];

        $this->assertSame([], $form->validation($data, []));
        $this->assertArrayHasKey('operation', $form->validation(['operation' => 'reset'] + $data, []));
        $this->assertArrayHasKey('users', $form->validation(['users' => []] + $data, []));
        $this->assertArrayHasKey('users', $form->validation(['users' => [], 'cohort' => $empty->id] + $data, []));
        $this->assertArrayHasKey('cohort', $form->validation(['cohort' => $empty->id + 100] + $data, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => '0'] + $data, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => '-1'] + $data, []));
        $this->assertArrayHasKey('amount', $form->validation(['amount' => '0.0001'] + $data, []));
        $this->assertArrayHasKey('reason', $form->validation(['reason' => ' '] + $data, []));

        config::make()->catbalance = 1;
        $this->assertArrayHasKey('category', $form->validation(['category' => 999999] + $data, []));
        $this->assertEquals(0, $DB->count_records('enrol_wallet_transactions'));
    }
}
