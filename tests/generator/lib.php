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

use enrol_wallet\local\config;
use enrol_wallet\local\coupons\generator as coupons_generator;
use enrol_wallet\local\coupons\types\base as coupon_type;
use enrol_wallet\local\entities\instance;
use enrol_wallet\local\referral\hold;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance_op;

/**
 * Data generator class.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrol_wallet_generator extends component_generator_base {
    /**
     * Create an enrol instance or return the existed one for the given course.
     * If the courseid passed as 0, it will create a new course.
     * @param  int      $courseid
     * @param  bool     $new
     * @param  ?float   $cost
     * @return instance
     */
    public function create_instance(int $courseid = 0, bool $new = false, ?float $cost = null): instance {
        global $DB;
        $generator = phpunit_util::get_data_generator();
        $plugin = enrol_wallet_plugin::get_plugin();

        if (!$courseid) {
            $course = $generator->create_course();
            $courseid = $course->id;
        } else {
            $course = get_course($courseid);
        }

        $existed = $DB->get_records('enrol', ['enrol' => 'wallet', 'courseid' => $courseid]);

        if (empty($existed) || $new) {
            $instanceid = $plugin->add_default_instance($course);
            $instance = $DB->get_record('enrol', ['id' => $instanceid]);
        } else {
            $instance = reset($existed);
        }

        $instance->status = ENROL_INSTANCE_ENABLED;
        $plugin->update_status($instance, ENROL_INSTANCE_ENABLED);

        if (null !== $cost) {
            $instance->cost = $cost;
            $plugin->update_instance($instance, (object)['cost' => $cost]);
        }

        return new instance($instance);
    }

    /**
     * Forget the config values cached in this process. In Behat the site is reset between the scenarios
     * and the settings change from the browser, which this process does not notice.
     *
     * @return void
     */
    public function reset_config_cache(): void {
        $store = new ReflectionProperty(config::class, 'store');
        $store->setValue(config::make(), new stdClass());
    }

    /**
     * Credit the wallet of a user through the real API, so the ledger and the balance agree.
     * Safe to use in Behat.
     *
     * @param  array $data userid, balance (total to add), optional nonrefundable (part of the balance) and categoryid
     * @return void
     */
    public function create_wallet_balance(array $data): void {
        $this->reset_config_cache();
        $config = config::make();
        $category = (int)($data['categoryid'] ?? 0);

        if ($category) {
            $config->catbalance = 1;
        }

        // A conditional discount would add extra credit to the requested amount.
        $discounts = $config->conditionaldiscount_apply;

        if (!empty($discounts)) {
            $config->conditionaldiscount_apply = 0;
        }

        $total = (float)$data['balance'];
        $nonrefundable = min($total, (float)($data['nonrefundable'] ?? 0));
        $parts = [[$total - $nonrefundable, true], [$nonrefundable, false]];

        foreach ($parts as [$amount, $refundable]) {
            if ($amount > 0) {
                $operation = new balance_op((int)$data['userid'], $category);
                $operation->credit($amount, balance_op::OTHER, 0, '', $refundable);
            }
        }

        if (!empty($discounts)) {
            $config->conditionaldiscount_apply = $discounts;
        }
    }

    /**
     * Create a coupon and enable the coupon types. Safe to use in Behat.
     *
     * @param  array    $data code, type, value, optional categoryid, courseids (int array), maxusage and validto
     * @return stdClass the coupon record
     */
    public function create_wallet_coupon(array $data): stdClass {
        config::make()->coupons = implode(',', coupon_type::get_types());

        return coupons_generator::create_coupon_record(
            code: $data['code'],
            maxusage: (int)($data['maxusage'] ?? 0),
            value: (float)($data['value'] ?? 0),
            type: $data['type'],
            category: (int)($data['categoryid'] ?? 0),
            courses: $data['courseids'] ?? [],
            validto: (int)($data['validto'] ?? 0)
        );
    }

    /**
     * Credit or debit a wallet as a manager does by hand, so it can be undone. Safe to use in Behat.
     *
     * @param  array $data userid, type (credit or debit), amount, optional reason and negative (allow a debt)
     * @return void
     */
    public function create_wallet_transaction(array $data): void {
        $this->reset_config_cache();
        $operation = new balance_op((int)$data['userid']);
        $amount = (float)$data['amount'];
        $reason = $data['reason'] ?? '';
        $admin = (int)get_admin()->id;

        match ($data['type']) {
            'credit' => $operation->credit($amount, balance_op::USER, $admin, $reason),
            'debit'  => $operation->debit($amount, balance_op::USER, $admin, $reason, !empty($data['negative'])),
            default  => throw new coding_exception('The transaction type must be credit or debit.'),
        };
    }

    /**
     * Create the gift of a referral, held until the referred user is enrolled. Safe to use in Behat.
     *
     * @param  array $data referrer (user id), referred (username), amount, optional released and courseid
     * @return hold
     */
    public function create_wallet_referral(array $data): hold {
        $record = (object)[
            'referrer' => (int)$data['referrer'],
            'referred' => $data['referred'],
            'amount'   => (float)$data['amount'],
            'released' => !empty($data['released']),
            'courseid' => (int)($data['courseid'] ?? 0),
        ];

        return (new hold(0, $record))->create();
    }

    /**
     * Set up the wallet enrolment instance of a course. The instance added automatically
     * on course creation is updated, a new one is only added if the course has none.
     * Safe to use in Behat.
     *
     * @param  array    $data courseid, cost, optional name and status (0 enabled, 1 disabled)
     * @return stdClass the enrol record
     */
    public function create_wallet_instance(array $data): stdClass {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/enrol/wallet/lib.php');

        $this->reset_config_cache();
        $plugin = enrol_wallet_plugin::get_plugin();
        $params = ['enrol' => 'wallet', 'courseid' => $data['courseid']];
        $instances = $DB->get_records('enrol', $params, 'id ASC');

        if ($instances) {
            $instance = reset($instances);
        } else {
            $id = $plugin->add_default_instance(get_course($data['courseid']));
            $instance = $DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST);
        }

        $fields = [
            'cost'   => (float)$data['cost'],
            'status' => (int)($data['status'] ?? ENROL_INSTANCE_ENABLED),
        ];

        if (isset($data['name'])) {
            $fields['name'] = $data['name'];
        }

        $plugin->update_instance($instance, (object)$fields);

        return $DB->get_record('enrol', ['id' => $instance->id], '*', MUST_EXIST);
    }

    /**
     * Helper to create a discount rule record.
     *
     * @param  array  $overrides
     * @return object
     */
    public function create_discount_rule(array $overrides = []): object {
        global $DB;

        $now = timedate::time();
        $record = (object)($overrides + [
            'category'     => 0,
            'cond'         => 100,
            'percent'      => 10,
            'bundle'       => null,
            'timefrom'     => 0,
            'timeto'       => 0,
            'timecreated'  => $now,
            'timemodified' => $now,
        ]);

        $record->id = $DB->insert_record('enrol_wallet_cond_discount', $record);

        return $record;
    }

    /**
     * Signup a user with referral code.
     * @param stdClass|array $userdata
     * @param string         $referralcode
     */
    public function signup_user(stdClass|array $userdata = [], string $referralcode = '') {
        global $USER, $DB, $CFG;
        $CFG->registerauth = 'email';

        $olduser = fullclone($USER);
        $this->set_user(null);

        $authplugin = signup_is_enabled();

        // I'm too lazy to generate some random data like first and last name.
        // So I create a user, get its generated data then delete it.
        $user1 = phpunit_util::get_data_generator()->create_user($userdata);
        $user = clone $user1;
        delete_user($user1);
        $DB->delete_records('user', ['id' => $user->id]);

        $user2 = new \stdClass();
        $user2->username = $user->username;
        $user2->password = generate_password();
        $user2->email = $user->email;
        $user2->email2 = $user->email;
        $user2->firstname = $user->firstname;
        $user2->lastname = $user->lastname;
        $user2->country = $user->country;
        $user2->refcode = $referralcode;
        $user2->sesskey = sesskey();

        // Mock signup process.
        $sink = phpunit_util::start_phpmailer_redirection();
        $user2 = signup_setup_new_user($user2);

        core_login_post_signup_requests($user2);

        $authplugin->user_signup($user2, false);

        $user2 = get_complete_user_data('username', $user->username);

        $DB->set_field('user', 'confirmed', 1, ['id' => $user2->id]);
        $sink->close();

        $this->set_user($olduser);

        return $user2;
    }
}
