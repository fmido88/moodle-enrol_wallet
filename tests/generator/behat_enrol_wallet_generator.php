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
 * Behat data generator for enrol_wallet.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_enrol_wallet_generator extends behat_generator_base {
    /**
     * Get the entities which can be created with the step
     * 'the following "enrol_wallet > <entity>" exist:'.
     *
     * - balances: user (username), balance, optional nonrefundable (the part of the balance which is
     *   not refundable) and category idnumber.
     * - coupons: code, type (fixed, percent, category or enrol), value, optional category idnumber,
     *   courses (shortnames separated by commas), maxusage and validto (timestamp, e.g. ## +3 days ##).
     * - transactions: user (username), type (credit or debit, as made by hand), amount, optional reason
     *   and negative (1 lets a debit make a debt).
     * - referrals: referrer (username), referred (username, the user may not exist yet), amount, optional
     *   released (0 or 1) and course (shortname).
     * - instances: course shortname (or course), cost, optional name and status (0 enabled, 1 disabled).
     * - discount rules: cond, percent, optional category idnumber. Also enables conditional discounts.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'balances' => [
                'singular'      => 'balance',
                'datagenerator' => 'wallet_balance',
                'required'      => ['user', 'balance'],
                'switchids'     => ['user' => 'userid'],
            ],
            'coupons' => [
                'singular'      => 'coupon',
                'datagenerator' => 'wallet_coupon',
                'required'      => ['code', 'type', 'value'],
            ],
            'transactions' => [
                'singular'      => 'transaction',
                'datagenerator' => 'wallet_transaction',
                'required'      => ['user', 'type', 'amount'],
                'switchids'     => ['user' => 'userid'],
            ],
            'referrals' => [
                'singular'      => 'referral',
                'datagenerator' => 'wallet_referral',
                'required'      => ['referrer', 'referred', 'amount'],
            ],
            'instances' => [
                'singular'      => 'instance',
                'datagenerator' => 'wallet_instance',
                'required'      => ['cost'],
            ],
            'discount rules' => [
                'singular'      => 'discount rule',
                'datagenerator' => 'discount_rule',
                'required'      => ['cond', 'percent'],
            ],
        ];
    }

    /**
     * Prepare the data of a balance.
     *
     * @param  array $data
     * @return array
     */
    protected function preprocess_wallet_balance(array $data): array {
        return $this->resolve_category($data, 'categoryid');
    }

    /**
     * Prepare the data of a coupon.
     *
     * @param  array $data
     * @return array
     */
    protected function preprocess_wallet_coupon(array $data): array {
        $types = array_keys(\enrol_wallet\local\coupons\types\base::get_types());

        if (!in_array($data['type'], $types)) {
            throw new \Exception('The coupon type must be one of: ' . implode(', ', $types));
        }

        $data['courseids'] = [];

        foreach (explode(',', $data['courses'] ?? '') as $shortname) {
            if (trim($shortname) !== '') {
                $data['courseids'][] = $this->get_course_id(trim($shortname));
            }
        }
        unset($data['courses']);

        return $this->resolve_category($data, 'categoryid');
    }

    /**
     * Prepare the data of a referral.
     *
     * @param  array $data
     * @return array
     */
    protected function preprocess_wallet_referral(array $data): array {
        $data['referrer'] = $this->get_user_id($data['referrer']);
        $shortname = $data['course'] ?? '';
        unset($data['course']);

        if ($shortname !== '') {
            $data['courseid'] = $this->get_course_id($shortname);
        }

        return $data;
    }

    /**
     * Prepare the data of an enrolment instance.
     *
     * @param  array $data
     * @return array
     */
    protected function preprocess_wallet_instance(array $data): array {
        $shortname = $data['course shortname'] ?? $data['course'] ?? '';

        if ($shortname === '') {
            throw new \Exception('An instance needs the column "course shortname" or "course".');
        }

        unset($data['course shortname'], $data['course']);
        $data['courseid'] = $this->get_course_id($shortname);

        return $data;
    }

    /**
     * Prepare the data of a conditional discount rule.
     *
     * @param  array $data
     * @return array
     */
    protected function preprocess_discount_rule(array $data): array {
        \enrol_wallet\local\config::make()->conditionaldiscount_apply = 1;

        return $this->resolve_category($data, 'category');
    }

    /**
     * Replace the category idnumber column with the category id.
     *
     * @param  array  $data
     * @param  string $key  the key to set the id in
     * @return array
     */
    private function resolve_category(array $data, string $key): array {
        $idnumber = $data['category idnumber'] ?? $data['category'] ?? '';
        unset($data['category idnumber'], $data['category']);

        if ($idnumber !== '') {
            $data[$key] = $this->get_category_id($idnumber);
        }

        return $data;
    }
}
