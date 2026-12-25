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

use core\chart_bar;
use core\chart_series;
use core\context\course;
use core\context\system;
use core\output\help_icon;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core\url;
use core_text;
use enrol_wallet\local\config;
use enrol_wallet\local\reports\ledger;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\urls\reports;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;
use stdClass;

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
     * The weeks in the chart.
     * @var int
     */
    public const WEEKS = 12;

    /**
     * A coupon that expires in these days is in the alerts.
     * @var int
     */
    public const EXPIRING_DAYS = 7;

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
     * @param  int   $before 1 for the same number of days before these, and so on.
     * @return array
     */
    public static function get_activity_figures(int $before = 0): array {
        global $DB;

        $until = timedate::time() - $before * self::DAYS * DAYSECS;
        $params = ['since' => $until - self::DAYS * DAYSECS, 'move' => balance_op::MOVE];
        $where = 'timecreated >= :since AND (opby IS NULL OR opby <> :move)';

        if ($before) {
            $where .= ' AND timecreated < :until';
            $params['until'] = $until;
        }

        $records = $DB->get_records_sql(
            "SELECT type, SUM(amount) AS amount, COUNT(id) AS number
               FROM {enrol_wallet_transactions}
              WHERE $where
           GROUP BY type",
            $params
        );

        return [
            'credit' => (float)($records['credit']->amount ?? 0),
            'debit'  => (float)($records['debit']->amount ?? 0),
            'number' => array_sum(array_map(fn ($record) => (int)$record->number, $records)),
        ];
    }

    /**
     * The number of coupons that can still be used and expire in the next days.
     * @return int
     */
    public static function get_expiring_coupons(): int {
        global $DB;

        $now = timedate::time();

        return $DB->count_records_select(
            'enrol_wallet_coupons',
            'validto > :now AND validto <= :soon AND (maxusage = 0 OR usetimes < maxusage)',
            ['now' => $now, 'soon' => $now + self::EXPIRING_DAYS * DAYSECS]
        );
    }

    /**
     * The last transactions. Money moved inside a wallet is left out.
     *
     * @param  int     $userid 0 for all users, with their names.
     * @param  int     $limit
     * @return array[] for a template.
     */
    public static function get_latest_transactions(int $userid = 0, int $limit = 6): array {
        global $DB;

        $names = \core_user\fields::for_name()->get_sql('u')->selects;
        $params = ['move' => balance_op::MOVE] + ($userid ? ['userid' => $userid] : []);
        $records = $DB->get_records_sql(
            "SELECT t.id, t.userid, t.type, t.amount, t.descripe, t.timecreated $names
               FROM {enrol_wallet_transactions} t
               JOIN {user} u ON u.id = t.userid
              WHERE (t.opby IS NULL OR t.opby <> :move)" . ($userid ? ' AND t.userid = :userid' : '') . "
           ORDER BY t.id DESC",
            $params,
            0,
            $limit
        );

        return array_values(array_map(fn (stdClass $record): array => [
            'user'        => $userid ? '' : fullname($record),
            'userurl'     => $userid ? '' : reports::TRANSACTIONS->out(['userid' => $record->userid]),
            // The template escapes it.
            'description' => shorten_text(core_text::entities_to_utf8(format_string($record->descripe ?? '')), 140),
            'time'        => userdate($record->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            'amount'      => helper::money($record->type === 'debit' ? -$record->amount : (float)$record->amount, true),
            'iscredit'    => $record->type !== 'debit',
        ], $records));
    }

    /**
     * What needs the attention of the current user. Nothing in most of the days.
     *
     * @param  array|null $figures from get_balance_figures(), if the user may see them.
     * @return array[]
     */
    protected function get_alerts(?array $figures): array {
        $context = system::instance();
        $ismoodle = (int)config::make()->walletsource === balance::MOODLE;
        $alerts = [];

        if ($figures && has_capability('enrol/wallet:transaction', $context)) {
            $count = (int)get_config('enrol_wallet', 'mismatches');

            if ($count) {
                $time = (int)get_config('enrol_wallet', 'mismatchestime');
                $alerts[] = [
                    'icon' => 'fa-triangle-exclamation',
                    'text' => get_string('dashboard_alert_mismatches', 'enrol_wallet', [
                        'count' => $count,
                        'time'  => userdate($time, get_string('strftimedatetimeshort', 'langconfig')),
                    ]),
                    'url'  => reports::RECONCILIATION->out(),
                ];
            }
        }

        if ($figures && $figures['debt'] > 0) {
            $alerts[] = [
                'icon' => 'fa-arrow-trend-down',
                'text' => get_string('dashboard_alert_debt', 'enrol_wallet', helper::money($figures['debt'])),
                'url'  => reports::BALANCES->out(),
            ];
        }

        if ($ismoodle && has_capability('enrol/wallet:viewcoupon', $context) && $count = self::get_expiring_coupons()) {
            $alerts[] = [
                'icon' => 'fa-clock',
                'text' => get_string('dashboard_alert_coupons', 'enrol_wallet', ['count' => $count, 'days' => self::EXPIRING_DAYS]),
                'url'  => reports::COUPONS->out(),
            ];
        }

        return $alerts;
    }

    /**
     * The cards with the main figures that the current user may see.
     *
     * @param  array|null $figures from get_balance_figures(), if the user may see them.
     * @return array[]
     */
    protected function get_cards(?array $figures): array {
        $cards = [];

        if ($figures) {
            $url = reports::BALANCES->out();
            $part = $figures['total'] > 0 ? round(100 * $figures['refundable'] / $figures['total']) : 0;
            $cards[] = [
                'label' => get_string('dashboard_total', 'enrol_wallet'),
                'value' => helper::money($figures['total']),
                'note'  => get_string('dashboard_users', 'enrol_wallet') . ': ' . $figures['users'],
                'url'   => $url,
            ];
            $cards[] = [
                'label' => get_string('dashboard_refundable', 'enrol_wallet'),
                'value' => helper::money($figures['refundable']),
                'note'  => get_string('dashboard_part', 'enrol_wallet', $part),
                'url'   => $url,
            ];
        }

        if (has_capability('enrol/wallet:transaction', system::instance())) {
            $now = self::get_activity_figures();
            $before = self::get_activity_figures(1);

            foreach (['credits' => 'credit', 'debits' => 'debit'] as $name => $type) {
                // Nothing to compare with when there was no money before.
                $change = $before[$type] > 0 ? round(100 * ($now[$type] - $before[$type]) / $before[$type]) : null;
                $cards[] = [
                    'label' => get_string("dashboard_$name", 'enrol_wallet', self::DAYS),
                    'value' => helper::money($now[$type]),
                    'note'  => $change === null ? '' : get_string('dashboard_change', 'enrol_wallet', [
                        // The marks around it keep the sign in its place in right to left languages.
                        'change' => "\u{2066}" . ($change > 0 ? '+' : '') . $change . "%\u{2069}",
                        'days'   => self::DAYS,
                    ]),
                    'url'   => reports::TRANSACTIONS->out(),
                ];
            }
        }

        return $cards;
    }

    /**
     * The chart of the money added and taken by week.
     * @return chart_bar
     */
    protected function get_chart(): chart_bar {
        global $CFG;

        $weeks = ledger::get_weeks(self::WEEKS, timedate::time());
        $added = new chart_series(get_string('summary_added', 'enrol_wallet'), array_column($weeks, 'added'));
        $taken = new chart_series(get_string('summary_taken', 'enrol_wallet'), array_column($weeks, 'taken'));

        if (empty($CFG->chart_colorset)) {
            // Easy to tell apart, also for colour blind users.
            $added->set_color('#257de0');
            $taken->set_color('#f47230');
        }

        $chart = new chart_bar();
        $chart->add_series($added);
        $chart->add_series($taken);
        // At noon: with old timezone data on the server, midnight can be shown as the day before.
        $chart->set_labels(array_map(
            fn ($week) => userdate($week['time'] + 12 * HOURSECS, get_string('strftimedateshort', 'langconfig')),
            $weeks
        ));

        return $chart;
    }

    /**
     * All management pages in groups: the string of the name (with _help), the page, is it allowed, the icon
     * and the form of enrol_wallet/popups if it has one that needs nothing else.
     *
     * @return array[]
     */
    protected static function get_tools(): array {
        $context = system::instance();
        $ismoodle = (int)config::make()->walletsource === balance::MOODLE;
        $can = fn (string ...$names): bool => has_all_capabilities(array_map(fn ($n) => "enrol/wallet:$n", $names), $context);

        // The pages of the enrolments check the right to manage them on the front page.
        $canbulk = $can('bulkedit') && has_capability('enrol/wallet:manage', course::instance(SITEID));

        return [
            'balances' => [
                ['chargingoptions', manage::CHARGE, $can('creditdebit'), 'fa-circle-plus', 'charge'],
                ['movebalance', manage::MOVE_BALANCE, $ismoodle && $can('creditdebit'), 'fa-right-left'],
                ['correct', manage::CORRECT, $ismoodle && $can('creditdebit', 'transaction'), 'fa-rotate-left'],
                ['bulkbalance', manage::BULK_BALANCE, $ismoodle && $can('creditdebit'), 'fa-users'],
            ],
            'reports' => [
                ['balances', reports::BALANCES, $can('viewotherbalance'), 'fa-wallet'],
                ['transactions', reports::TRANSACTIONS, $can('transaction'), 'fa-list'],
                ['summary_report', reports::SUMMARY, $can('transaction'), 'fa-chart-column'],
                ['reconciliation_report', reports::RECONCILIATION, $ismoodle && $can('viewotherbalance', 'transaction'),
                    'fa-scale-balanced'],
            ],
            'coupons' => [
                ['coupon_generation', manage::GENERATE_COUPON, $ismoodle && $can('createcoupon'), 'fa-ticket'],
                ['upload_coupons', manage::UPLOAD_COUPONS, $ismoodle && $can('createcoupon', 'editcoupon'), 'fa-upload'],
                ['coupon_table', reports::COUPONS, $ismoodle && $can('viewcoupon'), 'fa-table'],
                ['coupon_usage', reports::COUPONS_USAGE, $ismoodle && $can('viewcoupon'), 'fa-clock-rotate-left'],
            ],
            'enrolments' => [
                ['bulkeditor', manage::BULKENROLMENTS, $canbulk, 'fa-user-pen'],
                ['walletbulk', manage::BULKINSTANCES, $canbulk, 'fa-graduation-cap'],
            ],
            'settings' => [
                ['conditionaldiscount_link_desc', manage::CONDITIONAL_DISCOUNT, $can('config', 'manage'), 'fa-percent'],
            ],
        ];
    }

    /**
     * The name of a page.
     *
     * @param  manage|reports $page
     * @return string
     */
    public static function get_tool_name(manage|reports $page): string {
        foreach (self::get_tools() as $tools) {
            foreach ($tools as $tool) {
                if ($tool[1] === $page) {
                    return get_string($tool[0], 'enrol_wallet');
                }
            }
        }

        return '';
    }

    /**
     * The links of the management pages in groups. A group without any link for this user is left out.
     *
     * @return array[]
     */
    public static function get_groups(): array {
        $result = [];

        foreach (self::get_tools() as $name => $tools) {
            $links = [];

            foreach ($tools as $tool) {
                [$string, $page, $allowed, $icon] = $tool;

                if ($allowed) {
                    $links[] = [
                        'key'   => $string,
                        'label' => get_string($string, 'enrol_wallet'),
                        'url'   => $page->out(),
                        'icon'  => $icon,
                        'form'  => $tool[4] ?? null,
                    ];
                }
            }

            if ($name === 'settings' && has_capability('moodle/site:config', system::instance())) {
                $url = new url('/admin/settings.php', ['section' => 'enrolsettingswallet']);
                array_unshift($links, [
                    'key'   => 'pluginconfig',
                    'label' => get_string('pluginconfig', 'enrol_wallet'),
                    'url'   => $url->out(false),
                    'icon'  => 'fa-gear',
                    'form'  => null,
                ]);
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
        $context = system::instance();
        $figures = has_capability('enrol/wallet:viewotherbalance', $context) ? self::get_balance_figures() : null;
        $cantransactions = has_capability('enrol/wallet:transaction', $context);
        $ismoodle = (int)config::make()->walletsource === balance::MOODLE;
        $cards = $this->get_cards($figures);
        $alerts = $this->get_alerts($figures);
        $groups = self::get_groups();

        foreach ($groups as &$group) {
            foreach ($group['links'] as &$link) {
                $link['help'] = (new help_icon($link['key'], 'enrol_wallet'))->export_for_template($output);
            }
        }
        unset($group, $link);

        $latest = $cantransactions ? self::get_latest_transactions() : [];

        return [
            'cancharge'       => has_capability('enrol/wallet:creditdebit', $context),
            'chargeurl'       => manage::CHARGE->out(),
            'cancoupon'       => $ismoodle && has_capability('enrol/wallet:createcoupon', $context),
            'couponurl'       => manage::GENERATE_COUPON->out(),
            'hasalerts'       => !empty($alerts),
            'alerts'          => $alerts,
            'hascards'        => !empty($cards),
            'cards'           => $cards,
            'hasactivity'     => $cantransactions,
            'chart'           => $cantransactions ? $output->render($this->get_chart()) : '',
            'haslatest'       => !empty($latest),
            'latest'          => $latest,
            'transactionsurl' => reports::TRANSACTIONS->out(),
            'groups'          => $groups,
        ];
    }
}
