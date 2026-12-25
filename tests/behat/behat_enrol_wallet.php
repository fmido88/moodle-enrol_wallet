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

/**
 * Behat steps for enrol_wallet.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use enrol_wallet\local\config;
use enrol_wallet\local\wallet\balance;

/**
 * Behat steps for enrol_wallet.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_enrol_wallet extends behat_base {
    /**
     * The site was reset, forget the settings of the previous scenario.
     *
     * @BeforeScenario @enrol_wallet
     */
    public function reset_wallet_config_cache(): void {
        behat_util::get_data_generator()->get_plugin_generator('enrol_wallet')->reset_config_cache();
    }

    /**
     * Resolve the pages of the plugin for the step 'I am on the "enrol_wallet > <page>" page'.
     *
     * @param  string     $page Wallet, Transfer, Offers, Referral, Dashboard, Charge, Correct, Move balance, Balances,
     *                          Reconciliation, Transactions, Summary or Bulk instances
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        $paths = [
            'wallet'         => 'wallet.php',
            'transfer'       => 'pages/transfer.php',
            'offers'         => 'pages/offers.php',
            'referral'       => 'pages/referral.php',
            'move balance'   => 'manage/movebalance.php',
            'balances'       => 'reports/balances.php',
            'reconciliation' => 'reports/reconciliation.php',
            'dashboard'      => 'manage/dashboard.php',
            'charge'         => 'manage/charger.php',
            'correct'        => 'manage/correct.php',
            'transactions'   => 'reports/transaction.php',
            'summary'        => 'reports/summary.php',
            'bulk instances' => 'manage/bulkinstances.php',
        ];
        $key = strtolower($page);

        if (!isset($paths[$key])) {
            throw new Exception('Unrecognised enrol_wallet page "' . $page . '".');
        }

        return new moodle_url('/enrol/wallet/' . $paths[$key]);
    }

    /**
     * Make payments possible for topping up the wallet, in USD.
     *
     * @Given the wallet top up uses the payment account :name
     * @param string $name name of an existing payment account
     */
    public function the_wallet_top_up_uses_the_payment_account(string $name): void {
        global $DB;

        $config = config::make();
        $config->paymentaccount = $DB->get_field('payment_accounts', 'id', ['name' => $name], MUST_EXIST);
        $config->currency = 'USD';
    }

    /**
     * Add a time based offer, valid now, to the wallet instance of a course.
     *
     * @Given the wallet enrolment of course :shortname has a time offer of :percent percent
     * @param string $shortname course short name
     * @param int    $percent   the discount
     */
    public function the_wallet_enrolment_has_a_time_offer(string $shortname, int $percent): void {
        global $DB;

        $offer = ['type' => 'time', 'from' => time() - DAYSECS, 'to' => time() + WEEKSECS, 'discount' => $percent];
        $instance = $this->get_wallet_instance($shortname);
        $DB->set_field('enrol', 'customtext3', json_encode([$offer]), ['id' => $instance->id]);
    }

    /**
     * Check the total wallet balance of a user.
     *
     * @Then the wallet balance of :username should be :amount
     * @param string $username
     * @param float  $amount
     */
    public function the_wallet_balance_should_be(string $username, float $amount): void {
        global $DB;

        $userid = $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $actual = (new balance($userid))->get_total_balance();

        if (abs($actual - $amount) > 0.001) {
            $this->fail("The wallet balance of {$username} is {$actual}, expected {$amount}.");
        }
    }

    /**
     * Check how many wallet enrolment instances a course has.
     *
     * @Then course :shortname should have :count wallet enrolment instances
     * @param string $shortname course short name
     * @param int    $count
     */
    public function course_should_have_wallet_instances(string $shortname, int $count): void {
        global $DB;

        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        $actual = $DB->count_records('enrol', ['enrol' => 'wallet', 'courseid' => $courseid]);

        if ($actual !== $count) {
            $this->fail("The course {$shortname} has {$actual} wallet instances, expected {$count}.");
        }
    }

    /**
     * Check the values of the wallet instance of a course.
     *
     * @Then the wallet enrolment of course :shortname should be :status with cost :cost and name :name
     * @param string $shortname course short name
     * @param string $status    enabled or disabled
     * @param float  $cost
     * @param string $name      the custom instance name, can be empty
     */
    public function the_wallet_enrolment_should_be(string $shortname, string $status, float $cost, string $name): void {
        $instance = $this->get_wallet_instance($shortname);
        $actualstatus = ((int)$instance->status === ENROL_INSTANCE_ENABLED) ? 'enabled' : 'disabled';

        if ($actualstatus !== $status || abs($instance->cost - $cost) > 0.001 || (string)$instance->name !== $name) {
            $this->fail("The wallet instance is {$actualstatus}, cost {$instance->cost}, name '{$instance->name}'.");
        }
    }

    /**
     * Set the payment account, the maximum enrolled users and the duration of the wallet instance of a course.
     *
     * @Given the wallet enrolment of course :shortname has account :account, :max maximum users and :days days duration
     * @param string $shortname course short name
     * @param string $account   name of an existing payment account
     * @param int    $max
     * @param int    $days
     */
    public function the_wallet_enrolment_has_limits(string $shortname, string $account, int $max, int $days): void {
        global $DB;

        $DB->update_record('enrol', (object)[
            'id'          => $this->get_wallet_instance($shortname)->id,
            'customint1'  => $DB->get_field('payment_accounts', 'id', ['name' => $account], MUST_EXIST),
            'customint3'  => $max,
            'enrolperiod' => $days * DAYSECS,
        ]);
    }

    /**
     * Check the payment account, the maximum enrolled users and the duration of the wallet instance of a course.
     *
     * @Then the wallet enrolment of course :shortname should have account :account, :max maximum users and :days days duration
     * @param string $shortname course short name
     * @param string $account   name of an existing payment account
     * @param int    $max
     * @param int    $days
     */
    public function the_wallet_enrolment_should_have_limits(string $shortname, string $account, int $max, int $days): void {
        global $DB;

        $instance = $this->get_wallet_instance($shortname);
        $actual = [(int)$instance->customint1, (int)$instance->customint3, (int)$instance->enrolperiod];
        $accountid = (int)$DB->get_field('payment_accounts', 'id', ['name' => $account], MUST_EXIST);

        if ($actual !== [$accountid, $max, $days * DAYSECS]) {
            $this->fail('The account, maximum users and duration of the wallet instance are ' . implode(', ', $actual) . '.');
        }
    }

    /**
     * Check that a user is enrolled in a course by the wallet enrolment.
     *
     * @Then :username should be enrolled in course :shortname using the wallet
     * @param string $username
     * @param string $shortname course short name
     */
    public function should_be_enrolled_using_the_wallet(string $username, string $shortname): void {
        global $DB;

        $userid = $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $instance = $this->get_wallet_instance($shortname);

        if (!$DB->record_exists('user_enrolments', ['userid' => $userid, 'enrolid' => $instance->id])) {
            $this->fail("{$username} is not enrolled in {$shortname} using the wallet.");
        }
    }

    /**
     * Check that the current user is refused a page of the plugin. The error page is left before the step ends,
     * as Behat fails any step that ends on an error page.
     *
     * @Then the :page wallet page should be refused
     * @param string $page a page name, {@see self::resolve_page_url()}
     */
    public function the_wallet_page_should_be_refused(string $page): void {
        $this->getSession()->visit($this->locate_path($this->resolve_page_url($page)->out_as_local_url(false)));
        $text = $this->getSession()->getPage()->getText();
        $this->getSession()->visit($this->locate_path('/'));

        if (strpos($text, 'you do not currently have permissions to do that') === false) {
            $this->fail("The {$page} page was not refused.");
        }
    }

    /**
     * Check the value of one card of the dashboard.
     *
     * @Then the wallet dashboard figure :label should be :value
     * @param string $label the exact name of the card
     * @param string $value the amount with the currency
     */
    public function the_wallet_dashboard_figure_should_be(string $label, string $value): void {
        $xpath = "//div[contains(@class, 'enrol-wallet-dashboard')]//div[contains(@class, 'card-body')]"
            . '[a[normalize-space(.) = ' . behat_context_helper::escape($label) . ']]//bdi';
        $actual = trim($this->find('xpath', $xpath)->getText());

        if ($actual !== $value) {
            $this->fail("The figure '{$label}' is '{$actual}', expected '{$value}'.");
        }
    }

    /**
     * Break the main balance of a user, as a change made directly in the database would.
     *
     * @Given the stored wallet balance of :username is changed to :amount without a transaction
     * @param string $username
     * @param float  $amount the new refundable main balance
     */
    public function the_stored_wallet_balance_is_changed(string $username, float $amount): void {
        global $DB;

        $userid = $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $record = $DB->get_record('enrol_wallet_balance', ['userid' => $userid, 'catid' => 0], '*', MUST_EXIST);
        $DB->set_field('enrol_wallet_balance', 'refundable', $amount, ['id' => $record->id]);
    }

    /**
     * Get the first wallet instance of a course.
     *
     * @param  string   $shortname course short name
     * @return stdClass
     */
    private function get_wallet_instance(string $shortname): stdClass {
        global $DB;

        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        $instances = $DB->get_records('enrol', ['enrol' => 'wallet', 'courseid' => $courseid], 'id ASC');

        if (!$instances) {
            $this->fail("The course {$shortname} has no wallet enrolment instance.");
        }

        return reset($instances);
    }

    /**
     * Fail the step.
     *
     * @param string $message
     */
    private function fail(string $message): void {
        throw new ExpectationException($message, $this->getSession());
    }
}
