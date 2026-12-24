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

namespace enrol_wallet\output;

use core\context\system;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core\url;
use enrol_wallet\local\config;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\urls\reports;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;

/**
 * The wallet dashboard of the managers.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboard implements renderable, templatable {
    /**
     * The days counted in the recent activity.
     * @var int
     */
    public const DAYS = 30;

    /**
     * The capabilities that open the dashboard. Each part of it checks its own one.
     * @var string[]
     */
    protected const CAPABILITIES = [
        'enrol/wallet:viewotherbalance',
        'enrol/wallet:transaction',
        'enrol/wallet:creditdebit',
        'enrol/wallet:viewcoupon',
        'enrol/wallet:createcoupon',
        'enrol/wallet:bulkedit',
    ];

    /**
     * Can the current user open the dashboard?
     * @return bool
     */
    public static function can_access(): bool {
        return has_any_capability(self::CAPABILITIES, system::instance());
    }

    /**
     * Refuse the users who cannot use any part of the dashboard.
     * @return void
     */
    public static function require_access(): void {
        if (!self::can_access()) {
            throw new \required_capability_exception(system::instance(), self::CAPABILITIES[0], 'nopermissions', '');
        }
    }

    /**
     * The money in all wallets now. Null when the balance is kept in WordPress, where it cannot be summed.
     * A negative balance is a debt of the user: it is counted alone, not taken from what the site owes to the others.
     *
     * @return array|null
     */
    public static function get_balance_figures(): ?array {
        global $DB;

        if ((int)config::make()->walletsource !== balance::MOODLE) {
            return null;
        }

        $total = 'b.refundable + COALESCE(b.nonrefundable, 0)';
        $record = $DB->get_record_sql("SELECT SUM(CASE WHEN $total > 0 THEN $total ELSE 0 END) AS total,
                                              SUM(CASE WHEN b.refundable > 0 THEN b.refundable ELSE 0 END) AS refundable,
                                              SUM(CASE WHEN $total < 0 THEN -($total) ELSE 0 END) AS debt,
                                              COUNT(DISTINCT CASE WHEN $total > 0 THEN b.userid END) AS users
                                         FROM {enrol_wallet_balance} b
                                         JOIN {user} u ON u.id = b.userid AND u.deleted = 0");

        return [
            'total'      => (float)$record->total,
            'refundable' => (float)$record->refundable,
            'debt'       => (float)$record->debt,
            'users'      => (int)$record->users,
        ];
    }

    /**
     * The credits and debits of the last days. Money moved inside a wallet is neither.
     *
     * @return array
     */
    public static function get_activity_figures(): array {
        global $DB;

        $sql = "SELECT type, SUM(amount) AS amount, COUNT(id) AS number
                  FROM {enrol_wallet_transactions}
                 WHERE timecreated >= :since AND (opby IS NULL OR opby <> :move)
              GROUP BY type";
        $records = $DB->get_records_sql($sql, ['since' => timedate::time() - self::DAYS * DAYSECS, 'move' => balance_op::MOVE]);

        return [
            'credit' => (float)($records['credit']->amount ?? 0),
            'debit'  => (float)($records['debit']->amount ?? 0),
            'number' => array_sum(array_map(fn ($record) => (int)$record->number, $records)),
        ];
    }

    /**
     * The number of coupons used in the last days.
     * @return int
     */
    public static function get_coupon_uses(): int {
        global $DB;

        $since = timedate::time() - self::DAYS * DAYSECS;

        return $DB->count_records_select('enrol_wallet_coupons_usage', 'timeused >= ?', [$since]);
    }

    /**
     * The cards with the figures that the current user may see.
     *
     * @return array
     */
    protected function get_cards(): array {
        $context = system::instance();
        $cards = [];
        $money = fn (float $amount): string => trim(format_float($amount, 2) . ' ' . config::make()->currency);
        $add = function (string $name, string $value, ?url $url) use (&$cards): void {
            $cards[] = [
                'label' => get_string("dashboard_$name", 'enrol_wallet', self::DAYS),
                'value' => $value,
                'url'   => $url?->out(false),
            ];
        };

        if (has_capability('enrol/wallet:viewotherbalance', $context) && $figures = self::get_balance_figures()) {
            $url = reports::BALANCES->url();
            $add('total', $money($figures['total']), $url);
            $add('refundable', $money($figures['refundable']), $url);
            $add('debt', $money($figures['debt']), $url);
            $add('users', (string)$figures['users'], $url);
        }

        if (has_capability('enrol/wallet:transaction', $context)) {
            $figures = self::get_activity_figures();
            $url = reports::TRANSACTIONS->url();
            $add('credits', $money($figures['credit']), $url);
            $add('debits', $money($figures['debit']), $url);
            $add('number', (string)$figures['number'], $url);
        }

        if (has_capability('enrol/wallet:viewcoupon', $context)) {
            $add('couponuses', (string)self::get_coupon_uses(), reports::COUPONS_USAGE->url());
        }

        return $cards;
    }

    /**
     * The links of the management pages in groups. A group without any link for this user is left out.
     *
     * @return array
     */
    public static function get_groups(): array {
        $context = system::instance();
        $ismoodle = (int)config::make()->walletsource === balance::MOODLE;
        $can = fn (string ...$names): bool => has_all_capabilities(array_map(fn ($n) => "enrol/wallet:$n", $names), $context);

        $groups = [
            'balances' => [
                ['chargingoptions', manage::CHARGE, $can('creditdebit')],
                ['movebalance', manage::MOVE_BALANCE, $ismoodle && $can('creditdebit')],
                ['correct', manage::CORRECT, $ismoodle && $can('creditdebit', 'transaction')],
                ['bulkbalance', manage::BULK_BALANCE, $ismoodle && $can('creditdebit')],
                ['balances', reports::BALANCES, $can('viewotherbalance')],
                ['transactions', reports::TRANSACTIONS, $can('transaction')],
                ['summary_report', reports::SUMMARY, $can('transaction')],
                ['reconciliation_report', reports::RECONCILIATION, $ismoodle && $can('viewotherbalance', 'transaction')],
            ],
            'coupons' => [
                ['coupon_generation', manage::GENERATE_COUPON, $ismoodle && $can('createcoupon')],
                ['upload_coupons', manage::UPLOAD_COUPONS, $ismoodle && $can('createcoupon', 'editcoupon')],
                ['coupon_table', reports::COUPONS, $ismoodle && $can('viewcoupon')],
                ['coupon_usage', reports::COUPONS_USAGE, $ismoodle && $can('viewcoupon')],
            ],
            'enrolments' => [
                ['bulkeditor', manage::BULKENROLMENTS, $can('bulkedit')],
                ['walletbulk', manage::BULKINSTANCES, $can('bulkedit')],
            ],
            'settings' => [
                ['conditionaldiscount_link_desc', manage::CONDITIONAL_DISCOUNT, $can('config', 'manage')],
            ],
        ];
        $result = [];

        foreach ($groups as $name => $entries) {
            $links = [];

            foreach ($entries as [$string, $page, $allowed]) {
                if ($allowed) {
                    $links[] = ['label' => get_string($string, 'enrol_wallet'), 'url' => $page->out()];
                }
            }

            if ($name === 'settings' && has_capability('moodle/site:config', $context)) {
                $url = new url('/admin/settings.php', ['section' => 'enrolsettingswallet']);
                array_unshift($links, ['label' => get_string('pluginconfig', 'enrol_wallet'), 'url' => $url->out(false)]);
            }

            if ($links) {
                $result[] = ['name' => get_string("dashboard_group_$name", 'enrol_wallet'), 'links' => $links];
            }
        }

        return $result;
    }

    /**
     * Export the data of the template.
     *
     * @param  renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $cards = $this->get_cards();

        return [
            'hascards' => !empty($cards),
            'cards'    => $cards,
            'groups'   => self::get_groups(),
        ];
    }
}
