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

namespace enrol_wallet\local\reports;

use enrol_wallet\local\coupons\types\base as coupon_type;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance_op;

/**
 * The read only queries of the manager reports over the transactions and the balances.
 *
 * The net of the transactions of a user (credits minus debits) is compared with the stored balance,
 * the column "balance" of the transactions is not used.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ledger {
    /**
     * The longest period of the summary, in calendar months.
     * @var int
     */
    public const MAX_MONTHS = 60;

    /**
     * The smallest difference between the transactions and the stored balance that is reported.
     * @var float
     */
    public const TOLERANCE = 0.01;

    /**
     * Every value of the column "opby" that has its own name. "other" must stay the last one.
     * @var string[]
     */
    protected const SOURCES = [
        balance_op::USER,
        balance_op::D_ENROL_INSTANCE,
        balance_op::D_ENROL_COURSE,
        balance_op::D_CM_ACCESS,
        balance_op::D_SECTION_ACCESS,
        balance_op::D_AUTH_FEE,
        balance_op::D_AUTH_EXTRA_FEE,
        balance_op::C_PAYMENT,
        balance_op::C_CASHBACK,
        balance_op::C_ACCOUNT_GIFT,
        balance_op::C_AWARD,
        balance_op::C_REFERRAL,
        balance_op::C_VC,
        balance_op::C_COUPON,
        balance_op::C_DISCOUNT,
        balance_op::C_UNENROL,
        balance_op::C_ROLLBACK,
        balance_op::C_TRANSFER,
        balance_op::MOVE,
        balance_op::UNDO,
        balance_op::OTHER,
    ];

    /**
     * The name of a source of a transaction. Empty and unknown values are "Other".
     *
     * @param  string|null $opby
     * @return string
     */
    public static function get_source_name(?string $opby): string {
        $source = in_array($opby, self::SOURCES, true) ? $opby : balance_op::OTHER;

        return get_string("source_$source", 'enrol_wallet');
    }

    /**
     * All sources with their names.
     *
     * @return string[] indexed by the value of "opby".
     */
    public static function get_sources(): array {
        return array_combine(self::SOURCES, array_map(self::get_source_name(...), self::SOURCES));
    }

    /**
     * SQL that turns the empty and unknown values of "opby" into "other".
     *
     * @param  string $field
     * @return string
     */
    public static function get_source_sql(string $field): string {
        // Constants of this plugin only, so they can be inlined.
        $known = "'" . implode("', '", self::SOURCES) . "'";

        return "CASE WHEN $field IN ($known) THEN $field ELSE '" . balance_op::OTHER . "' END";
    }

    /**
     * Check the dates of a period.
     *
     * @param  int         $from a time in the first day.
     * @param  int         $to   a time in the last day.
     * @return string|null the message of the problem, null if the period is fine.
     */
    public static function check_range(int $from, int $to): ?string {
        $first = usergetdate($from);
        $last = usergetdate($to);

        $firstday = make_timestamp($first['year'], $first['mon'], $first['mday']);

        if ($firstday > make_timestamp($last['year'], $last['mon'], $last['mday'])) {
            return get_string('summary_invalidrange', 'enrol_wallet');
        }

        if (($last['year'] - $first['year']) * 12 + $last['mon'] - $first['mon'] + 1 > self::MAX_MONTHS) {
            return get_string('summary_toolong', 'enrol_wallet', self::MAX_MONTHS);
        }

        return null;
    }

    /**
     * The default period: from the first day of the month, eleven months ago, to today.
     *
     * @param  int   $now
     * @return int[] the first and the last day.
     */
    public static function get_default_range(int $now): array {
        $today = usergetdate($now);

        return [
            make_timestamp($today['year'], $today['mon'] - 11, 1),
            make_timestamp($today['year'], $today['mon'], $today['mday']),
        ];
    }

    /**
     * The borders of the months of a period in the timezone of the user.
     * The first one is the start of the first day, the last one is the end of the last day (excluded),
     * the others are the starts of the months in between.
     *
     * @param  int   $from a time in the first day.
     * @param  int   $to   a time in the last day.
     * @return int[]
     */
    public static function get_borders(int $from, int $to): array {
        $first = usergetdate($from);
        $last = usergetdate($to);
        $borders = [make_timestamp($first['year'], $first['mon'], $first['mday'])];
        // Not by adding seconds: a day is not always 24 hours.
        $end = make_timestamp($last['year'], $last['mon'], $last['mday'] + 1);

        for ($month = $first['mon'] + 1; ($border = make_timestamp($first['year'], $month, 1)) < $end; $month++) {
            $borders[] = $border;
        }

        $borders[] = $end;

        return $borders;
    }

    /**
     * The money of the wallets month by month. Money moved inside a wallet is not counted as added or taken.
     * Deleted users are left out.
     *
     * @param  int     $from a time in the first day.
     * @param  int     $to   a time in the last day.
     * @return array[] each month with: time, opening, added, taken, closing, number.
     */
    public static function get_months(int $from, int $to): array {
        global $DB;

        $borders = self::get_borders($from, $to);
        $start = reset($borders);
        $end = end($borders);
        $net = "CASE WHEN t.type = 'credit' THEN t.amount WHEN t.type = 'debit' THEN -t.amount ELSE 0 END";

        $opening = (float)$DB->get_field_sql(
            "SELECT SUM($net)
               FROM {enrol_wallet_transactions} t
               JOIN {user} u ON u.id = t.userid AND u.deleted = 0
              WHERE t.timecreated < :start",
            ['start' => $start]
        );

        // The borders are integers written in the query: the same placeholder cannot be in the select and the group.
        $cases = '';
        foreach (array_slice($borders, 1) as $index => $border) {
            $cases .= " WHEN t.timecreated < " . (int)$border . " THEN $index";
        }
        $monthsql = "CASE $cases ELSE " . (count($borders) - 1) . " END";

        $moved = "t.opby = '" . balance_op::MOVE . "'";
        $counted = "(t.opby IS NULL OR t.opby <> '" . balance_op::MOVE . "')";
        $records = $DB->get_records_sql(
            "SELECT $monthsql AS monthnum,
                    SUM(CASE WHEN t.type = 'credit' AND $counted THEN t.amount ELSE 0 END) AS added,
                    SUM(CASE WHEN t.type = 'debit' AND $counted THEN t.amount ELSE 0 END) AS taken,
                    SUM(CASE WHEN $moved THEN $net ELSE 0 END) AS moved,
                    SUM(CASE WHEN $counted THEN 1 ELSE 0 END) AS numtrans
               FROM {enrol_wallet_transactions} t
               JOIN {user} u ON u.id = t.userid AND u.deleted = 0
              WHERE t.timecreated >= :start AND t.timecreated < :end
           GROUP BY $monthsql",
            ['start' => $start, 'end' => $end]
        );

        $months = [];

        for ($i = 0; $i < count($borders) - 1; $i++) {
            $record = $records[$i] ?? null;
            $added = round((float)($record->added ?? 0), 5);
            $taken = round((float)($record->taken ?? 0), 5);
            // The two sides of a move cancel each other, unless a month ends between them.
            $closing = round($opening + $added - $taken + (float)($record->moved ?? 0), 5);
            $months[] = [
                'time'    => $borders[$i],
                'opening' => round($opening, 5),
                'added'   => $added,
                'taken'   => $taken,
                'closing' => $closing,
                'number'  => (int)($record->numtrans ?? 0),
            ];
            $opening = $closing;
        }

        return $months;
    }

    /**
     * The money added and taken in each of the last weeks, the last one ends today. Moves are left out.
     *
     * @param  int     $weeks
     * @param  int     $now
     * @return array[] each week with: time (its first day), added, taken.
     */
    public static function get_weeks(int $weeks, int $now): array {
        global $DB;

        $today = usergetdate($now);
        $borders = [];

        for ($i = $weeks; $i >= 0; $i--) {
            // Not by subtracting seconds: a day is not always 24 hours.
            $borders[] = make_timestamp($today['year'], $today['mon'], $today['mday'] + 1 - 7 * $i);
        }

        $cases = '';
        foreach (array_slice($borders, 1) as $index => $border) {
            $cases .= " WHEN timecreated < " . (int)$border . " THEN $index";
        }
        $weeksql = "CASE $cases ELSE $weeks END";

        $records = $DB->get_records_sql(
            "SELECT $weeksql AS weeknum,
                    SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END) AS added,
                    SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END) AS taken
               FROM {enrol_wallet_transactions}
              WHERE timecreated >= :start AND timecreated < :end AND (opby IS NULL OR opby <> :move)
           GROUP BY $weeksql",
            ['start' => reset($borders), 'end' => end($borders), 'move' => balance_op::MOVE]
        );
        $result = [];

        for ($i = 0; $i < $weeks; $i++) {
            $result[] = [
                'time'  => $borders[$i],
                'added' => round((float)($records[$i]->added ?? 0), 2),
                'taken' => round((float)($records[$i]->taken ?? 0), 2),
            ];
        }

        return $result;
    }

    /**
     * The money added and taken in a period by the source of the transactions. Moves are left out.
     * Deleted users are left out.
     *
     * @param  int     $from a time in the first day.
     * @param  int     $to   a time in the last day.
     * @return array[] indexed by source, each with: added, taken, number.
     */
    public static function get_by_source(int $from, int $to): array {
        global $DB;

        $borders = self::get_borders($from, $to);

        // NULL and empty would be the same key of the records, so they are one group.
        $records = $DB->get_records_sql(
            "SELECT COALESCE(t.opby, '') AS source,
                    SUM(CASE WHEN t.type = 'credit' THEN t.amount ELSE 0 END) AS added,
                    SUM(CASE WHEN t.type = 'debit' THEN t.amount ELSE 0 END) AS taken,
                    COUNT(t.id) AS numtrans
               FROM {enrol_wallet_transactions} t
               JOIN {user} u ON u.id = t.userid AND u.deleted = 0
              WHERE t.timecreated >= :start AND t.timecreated < :end AND (t.opby IS NULL OR t.opby <> :move)
           GROUP BY COALESCE(t.opby, '')",
            ['start' => reset($borders), 'end' => end($borders), 'move' => balance_op::MOVE]
        );

        $sources = [];

        foreach ($records as $record) {
            $source = in_array($record->source, self::SOURCES, true) ? $record->source : balance_op::OTHER;
            $sources[$source] ??= ['added' => 0.0, 'taken' => 0.0, 'number' => 0];
            $sources[$source]['added'] = round($sources[$source]['added'] + $record->added, 5);
            $sources[$source]['taken'] = round($sources[$source]['taken'] + $record->taken, 5);
            $sources[$source]['number'] += (int)$record->numtrans;
        }

        // Keep the order of the list, "Other" is the last.
        return array_replace(array_intersect_key(array_flip(self::SOURCES), $sources), $sources);
    }

    /**
     * What was paid from the wallets for the enrolment in each course in a period, and what was given back.
     * A refund is counted in the period in which it was made. Deleted users are left out.
     *
     * @param  int     $from a time in the first day.
     * @param  int     $to   a time in the last day.
     * @return array[] the biggest payment first, each with: courseid (0 when the course or the enrolment method
     *                 is deleted), paid, payments, refunded, refunds, net.
     */
    public static function get_by_course(int $from, int $to): array {
        global $DB;

        $borders = self::get_borders($from, $to);
        $course = balance_op::D_ENROL_COURSE;
        [$paidsql, $paidparams] = $DB->get_in_or_equal([$course, balance_op::D_ENROL_INSTANCE], SQL_PARAMS_NAMED, 'paid');
        [$backsql, $backparams] = $DB->get_in_or_equal([balance_op::C_UNENROL, balance_op::C_ROLLBACK], SQL_PARAMS_NAMED, 'back');

        // The thing of the old payments is the course, of all others it is the enrolment instance.
        // Other operations than an enrolment are given back without a thing.
        $records = $DB->get_records_sql(
            "SELECT COALESCE(c.id, 0) AS courseid,
                    SUM(CASE WHEN t.type = 'debit' THEN t.amount ELSE 0 END) AS paid,
                    SUM(CASE WHEN t.type = 'debit' THEN 1 ELSE 0 END) AS payments,
                    SUM(CASE WHEN t.type = 'credit' THEN t.amount ELSE 0 END) AS refunded,
                    SUM(CASE WHEN t.type = 'credit' THEN 1 ELSE 0 END) AS refunds
               FROM {enrol_wallet_transactions} t
               JOIN {user} u ON u.id = t.userid AND u.deleted = 0
          LEFT JOIN {enrol} e ON e.id = t.thingid AND t.opby <> '$course'
          LEFT JOIN {course} c ON c.id = CASE WHEN t.opby = '$course' THEN t.thingid ELSE e.courseid END
              WHERE t.timecreated >= :start AND t.timecreated < :end
                    AND ((t.type = 'debit' AND t.opby $paidsql) OR (t.type = 'credit' AND t.opby $backsql AND t.thingid > 0))
           GROUP BY COALESCE(c.id, 0)",
            ['start' => reset($borders), 'end' => end($borders)] + $paidparams + $backparams
        );

        $courses = array_map(fn ($record) => [
            'courseid' => (int)$record->courseid,
            'paid'     => round((float)$record->paid, 5),
            'payments' => (int)$record->payments,
            'refunded' => round((float)$record->refunded, 5),
            'refunds'  => (int)$record->refunds,
            'net'      => round($record->paid - $record->refunded, 5),
        ], array_values($records));
        usort($courses, fn ($a, $b) => [$b['paid'], $b['refunded']] <=> [$a['paid'], $a['refunded']]);

        return $courses;
    }

    /**
     * The coupons used in a period by type. Deleted users are left out.
     *
     * @param  int     $from a time in the first day.
     * @param  int     $to   a time in the last day.
     * @return array[] the most used type first, each with: type, uses, coupons, users,
     *                 added (the money that the coupons put in the wallets, null for the types that only give a discount
     *                 or an enrolment: the amount of a discount is not saved with the use).
     */
    public static function get_by_coupon_type(int $from, int $to): array {
        global $DB;

        $borders = self::get_borders($from, $to);
        $records = $DB->get_records_sql(
            "SELECT cu.type,
                    COUNT(cu.id) AS uses,
                    COUNT(DISTINCT cu.code) AS coupons,
                    COUNT(DISTINCT cu.userid) AS users,
                    SUM(cu.value) AS total
               FROM {enrol_wallet_coupons_usage} cu
               JOIN {user} u ON u.id = cu.userid AND u.deleted = 0
              WHERE cu.timeused >= :start AND cu.timeused < :end
           GROUP BY cu.type",
            ['start' => reset($borders), 'end' => end($borders)]
        );

        $types = [];

        foreach ($records as $record) {
            $class = coupon_type::get_class_name_from_type($record->type);
            $types[] = [
                'type'    => $record->type,
                'uses'    => (int)$record->uses,
                'coupons' => (int)$record->coupons,
                'users'   => (int)$record->users,
                'added'   => $class && $class::is_topup_coupon() ? round((float)$record->total, 5) : null,
            ];
        }
        usort($types, fn ($a, $b) => [$b['uses'], $a['type']] <=> [$a['uses'], $b['type']]);

        return $types;
    }

    /**
     * The money that the site owes now by category, 0 is the main balance.
     * Like the dashboard, a negative balance is counted as a debt, not taken from what is owed to others.
     *
     * @return array[] indexed by category id, each with: refundable, nonrefundable, total, debt, users.
     */
    public static function get_liability(): array {
        global $DB;

        $total = 'b.refundable + COALESCE(b.nonrefundable, 0)';
        $records = $DB->get_records_sql(
            "SELECT b.catid,
                    SUM(CASE WHEN $total > 0 THEN $total ELSE 0 END) AS total,
                    SUM(CASE WHEN b.refundable > 0 THEN b.refundable ELSE 0 END) AS refundable,
                    SUM(CASE WHEN $total < 0 THEN -($total) ELSE 0 END) AS debt,
                    COUNT(DISTINCT CASE WHEN $total > 0 THEN b.userid END) AS users
               FROM {enrol_wallet_balance} b
               JOIN {user} u ON u.id = b.userid AND u.deleted = 0
           GROUP BY b.catid
           ORDER BY b.catid"
        );

        $categories = [];

        foreach ($records as $record) {
            // An empty category has nothing to show.
            if (!(float)$record->total && !(float)$record->debt) {
                continue;
            }

            $categories[(int)$record->catid] = [
                'refundable'    => round((float)$record->refundable, 5),
                'nonrefundable' => round($record->total - $record->refundable, 5),
                'total'         => round((float)$record->total, 5),
                'debt'          => round((float)$record->debt, 5),
                'users'         => (int)$record->users,
            ];
        }

        return $categories;
    }

    /**
     * The number of users whose transactions do not give their stored balance.
     *
     * @return int
     */
    public static function count_mismatches(): int {
        global $DB;

        [$from, $params] = self::get_mismatch_sql();

        return $DB->count_records_sql("SELECT COUNT(u.id) $from", $params);
    }

    /**
     * Save the number of mismatches for the dashboard. Counting them reads all transactions, too slow for each view.
     *
     * @param  int  $count
     * @return void
     */
    public static function save_mismatches(int $count): void {
        set_config('mismatches', $count, 'enrol_wallet');
        set_config('mismatchestime', timedate::time(), 'enrol_wallet');
    }

    /**
     * The users whose transactions do not give their stored balance, the biggest difference first.
     * Deleted users are left out.
     *
     * @param  int        $limitfrom
     * @param  int        $limitnum  0 for all.
     * @return \stdClass[] indexed by user id, with the names of the user and: ledger, storedbalance, difference.
     */
    public static function get_mismatches(int $limitfrom = 0, int $limitnum = 0): array {
        global $DB;

        [$from, $params] = self::get_mismatch_sql();
        $names = \core_user\fields::for_name()->get_sql('u')->selects;
        $difference = 'COALESCE(l.net, 0) - COALESCE(s.total, 0)';

        return $DB->get_records_sql(
            "SELECT u.id $names,
                    COALESCE(l.net, 0) AS ledger,
                    COALESCE(s.total, 0) AS storedbalance,
                    $difference AS difference
               $from
           ORDER BY ABS($difference) DESC, u.id",
            $params,
            $limitfrom,
            $limitnum
        );
    }

    /**
     * The common part of the queries of the mismatches.
     *
     * @return array the SQL from "FROM" and its parameters.
     */
    protected static function get_mismatch_sql(): array {
        $sql = "FROM {user} u
           LEFT JOIN (SELECT userid,
                             SUM(CASE WHEN type = 'credit' THEN amount WHEN type = 'debit' THEN -amount ELSE 0 END) AS net
                        FROM {enrol_wallet_transactions}
                    GROUP BY userid) l ON l.userid = u.id
           LEFT JOIN (SELECT userid, SUM(refundable + COALESCE(nonrefundable, 0)) AS total
                        FROM {enrol_wallet_balance}
                    GROUP BY userid) s ON s.userid = u.id
               WHERE u.deleted = 0
                     AND (l.userid IS NOT NULL OR s.userid IS NOT NULL)
                     AND ABS(COALESCE(l.net, 0) - COALESCE(s.total, 0)) >= " . self::TOLERANCE;

        return [$sql, []];
    }
}
