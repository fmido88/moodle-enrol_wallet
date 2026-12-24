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

use enrol_wallet\exception\negative_balance;
use enrol_wallet\local\config;
use enrol_wallet\local\discounts\discount_rules as discounts;

/**
 * Credit or debit the same amount for many users.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bulk_op {
    /** Add money to the wallets. */
    public const CREDIT = 'credit';

    /** Take money from the wallets. */
    public const DEBIT = 'debit';

    /** The most users that one run can change. */
    public const MAX_USERS = 500;

    /** @var string */
    private string $operation;

    /** @var float */
    private float $amount;

    /** @var int The category, 0 is the main balance. */
    private int $category;

    /** @var string */
    private string $reason;

    /**
     * Prepare the operation.
     *
     * @param string $operation one of CREDIT or DEBIT
     * @param float  $amount    the amount for every user
     * @param int    $category  0 for the main balance, ignored if category balances are off
     * @param string $reason
     */
    public function __construct(string $operation, float $amount, int $category, string $reason) {
        if (!\in_array($operation, [self::CREDIT, self::DEBIT], true)) {
            throw new \coding_exception('Unknown operation: ' . $operation);
        }

        $amount = round($amount, balance_op::DECIMALS);

        if ($amount <= 0) {
            throw new \moodle_exception('charger_novalue', 'enrol_wallet');
        }

        $this->operation = $operation;
        $this->amount    = $amount;
        $this->category  = config::make()->catbalance ? $category : 0;
        $this->reason    = trim($reason);
    }

    /**
     * The cohorts that the current user may see.
     * The core function assumes that the access to the system cohorts was already checked, so it is checked here.
     *
     * @return \stdClass[] indexed by id
     */
    public static function get_visible_cohorts(): array {
        global $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');

        $cohorts = [];

        foreach (cohort_get_all_cohorts(0, 0)['cohorts'] as $cohort) {
            $context = \context::instance_by_id($cohort->contextid);

            if (has_any_capability(['moodle/cohort:view', 'moodle/cohort:manage'], $context)) {
                $cohorts[(int)$cohort->id] = $cohort;
            }
        }

        return $cohorts;
    }

    /**
     * The users of the list and of the cohort, each one once.
     * The users who cannot be changed are kept, to show why they are skipped.
     *
     * @param  int[] $userids
     * @param  int   $cohortid 0 for none
     * @return int[]
     * @throws \moodle_exception if the cohort cannot be used, or there are too many users.
     */
    public static function resolve_users(array $userids, int $cohortid = 0): array {
        global $DB;

        $userids = array_map('intval', $userids);

        if ($cohortid) {
            if (!isset(self::get_visible_cohorts()[$cohortid])) {
                throw new \moodle_exception('bulkbalance_invalidcohort', 'enrol_wallet');
            }

            $members = $DB->get_fieldset_select('cohort_members', 'userid', 'cohortid = ? ORDER BY userid', [$cohortid]);
            $userids = array_merge($userids, array_map('intval', $members));
        }

        $userids = array_values(array_unique(array_filter($userids, fn ($id) => $id > 0)));
        $usable = \count($userids) - \count(self::get_unusable(self::get_user_records($userids), $userids));

        if ($usable > self::MAX_USERS) {
            throw new \moodle_exception('bulkbalance_toomany', 'enrol_wallet', '', (object)[
                'count' => $usable,
                'max'   => self::MAX_USERS,
            ]);
        }

        return $userids;
    }

    /**
     * The records of the users.
     *
     * @param  int[] $userids
     * @return \stdClass[] indexed by id
     */
    private static function get_user_records(array $userids): array {
        global $DB;

        $names = \core_user\fields::for_name()->get_sql('', false, '', '', false)->selects;

        return $DB->get_records_list('user', 'id', $userids, '', "id, deleted, suspended, $names");
    }

    /**
     * The users who are skipped whatever their balance is.
     *
     * @param  \stdClass[] $users   the records
     * @param  int[]       $userids
     * @return string[] the reason, indexed by user id
     */
    private static function get_unusable(array $users, array $userids): array {
        $reasons = [];

        foreach ($userids as $id) {
            $user = $users[$id] ?? null;
            $problem = match (true) {
                !$user                 => 'nouser',
                (bool)$user->deleted   => 'deleted',
                isguestuser($id)       => 'guest',
                (bool)$user->suspended => 'suspended',
                default                => null,
            };

            if ($problem) {
                $reasons[$id] = get_string("bulkbalance_skip_$problem", 'enrol_wallet');
            }
        }

        return $reasons;
    }

    /**
     * The wallet of one user, on the chosen balance.
     *
     * @param  int $userid
     * @return balance_op
     */
    private function get_wallet(int $userid): balance_op {
        // Without a category the balance would follow the course of the page.
        return new balance_op($userid, $this->category ?: balance::MAIN_ONLY);
    }

    /**
     * The money that the conditional discount rules add to a credit.
     *
     * @return float
     */
    private function get_extra(): float {
        if ($this->operation !== self::CREDIT) {
            return 0;
        }

        [$rest] = discounts::get_the_rest($this->amount, $this->category);

        return round((float)$rest, balance_op::DECIMALS);
    }

    /**
     * What the operation would do. No transaction is made.
     *
     * @param  int[] $userids
     * @return array with: users (rows of userid, name, before, after, extra and skip, which is the reason
     *               why the user is not changed, or null), changed, skipped and total.
     */
    public function preview(array $userids): array {
        \core_php_time_limit::raise();

        $users = self::get_user_records($userids);
        $unusable = self::get_unusable($users, $userids);
        $extra = $this->get_extra();
        $result = ['users' => [], 'changed' => 0, 'skipped' => 0, 'total' => 0.0];

        foreach ($userids as $id) {
            $row = [
                'userid' => $id,
                'name'   => isset($users[$id]) ? fullname($users[$id]) : "#$id",
                'before' => null,
                'after'  => null,
                'extra'  => 0.0,
                'skip'   => $unusable[$id] ?? null,
            ];

            if ($row['skip'] === null) {
                $before = $this->get_wallet($id)->get_valid_balance();
                $row['before'] = $before;

                // The same check as the one of balance_op::debit().
                if ($this->operation === self::DEBIT && $before - $this->amount < 0) {
                    $row['skip'] = get_string('bulkbalance_skip_balance', 'enrol_wallet');
                } else {
                    $change = $this->operation === self::DEBIT ? -$this->amount : $this->amount + $extra;
                    $row['after'] = $before + $change;
                    $row['extra'] = $extra;
                    $result['total'] += abs($change);
                }
            }

            $result[$row['skip'] === null ? 'changed' : 'skipped']++;
            $result['users'][$id] = $row;
        }

        return $result;
    }

    /**
     * Credit or debit the users, each one in its own transaction: a failure does not stop or undo the others.
     *
     * @param  int[] $userids the users that the preview showed as changed.
     * @return array with: done (before and after), skipped (reason) and failed (reason), each indexed by user id,
     *               and total, the money added or taken.
     */
    public function run(array $userids): array {
        global $USER;

        if (\count($userids) > self::MAX_USERS) {
            throw new \moodle_exception('bulkbalance_toomany', 'enrol_wallet', '', (object)[
                'count' => \count($userids),
                'max'   => self::MAX_USERS,
            ]);
        }

        \core_php_time_limit::raise();

        $description = get_string('charger_credit_desc', 'enrol_wallet', fullname($USER));
        $description .= $this->reason === '' ? '' : ": {$this->reason}";
        $result = ['done' => [], 'skipped' => [], 'failed' => [], 'total' => 0.0];

        foreach ($userids as $id) {
            try {
                // The user could be suspended or deleted after the preview.
                $unusable = self::get_unusable(self::get_user_records([$id]), [$id]);

                if ($unusable) {
                    $result['skipped'][$id] = $unusable[$id];
                    continue;
                }

                $wallet = $this->get_wallet($id);
                $before = $wallet->get_valid_balance();

                if ($this->operation === self::CREDIT) {
                    $wallet->credit($this->amount, balance_op::USER, $USER->id, $description);
                } else {
                    $wallet->debit($this->amount, balance_op::USER, $USER->id, $this->reason);
                }

                // The returned value of credit() is false also when only the extra of the discount was not added.
                if ($wallet->get_transaction_id() === null) {
                    $result['failed'][$id] = get_string('bulkbalance_notsaved', 'enrol_wallet');
                    continue;
                }

                $after = $wallet->get_valid_balance();
                $result['done'][$id] = ['before' => $before, 'after' => $after];
                $result['total'] += abs($after - $before);
            } catch (negative_balance $e) {
                $result['skipped'][$id] = get_string('bulkbalance_skip_balance', 'enrol_wallet');
            } catch (\Throwable $e) {
                $result['failed'][$id] = $e->getMessage();
            }
        }

        return $result;
    }
}
