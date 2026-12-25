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
 * Wallet summary: the money by month, source and course and the used coupons in a period, and what the site owes now.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\help_icon;
use enrol_wallet\form\summary_form;
use enrol_wallet\local\config;
use enrol_wallet\local\coupons\types\base as coupon_type;
use enrol_wallet\local\reports\ledger;
use enrol_wallet\local\urls\reports;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;
use enrol_wallet\output\management_page;

require_once('../../../config.php');

$start = optional_param('start', 0, PARAM_INT);
$end = optional_param('end', 0, PARAM_INT);
$table = optional_param('table', '', PARAM_ALPHA);
$dataformat = optional_param('dataformat', '', PARAM_ALPHA);

require_login(null, false);

$context = context_system::instance();
$title = get_string('summary_report', 'enrol_wallet');
$url = reports::SUMMARY->url();

$page = management_page::setup(reports::SUMMARY, $title);

require_capability('enrol/wallet:transaction', $context);

$showowed = has_capability('enrol/wallet:viewotherbalance', $context)
    && (int)config::make()->walletsource === balance::MOODLE;

$form = new summary_form($url, ['table' => $table], 'get');
$error = null;
$valid = true;

if ($data = $form->get_data()) {
    [$start, $end] = [$data->datefrom, $data->dateto];
} else if ($form->is_submitted()) {
    // The form shows its errors.
    $valid = false;
} else {
    [$defaultstart, $defaultend] = ledger::get_default_range(timedate::time());
    $start = $start ?: $defaultstart;
    $end = $end ?: $defaultend;
    $form->set_data(['datefrom' => $start, 'dateto' => $end]);
    $error = ledger::check_range($start, $end);
    $valid = !$error;
}

// The columns of each table: key => heading.
$columns = [
    'months' => [
        'month'   => get_string('summary_month', 'enrol_wallet'),
        'opening' => get_string('summary_opening', 'enrol_wallet'),
        'added'   => get_string('summary_added', 'enrol_wallet'),
        'taken'   => get_string('summary_taken', 'enrol_wallet'),
        'closing' => get_string('summary_closing', 'enrol_wallet'),
        'number'  => get_string('summary_number', 'enrol_wallet'),
    ],
    'sources' => [
        'source' => get_string('source', 'enrol_wallet'),
        'added'  => get_string('summary_added', 'enrol_wallet'),
        'taken'  => get_string('summary_taken', 'enrol_wallet'),
        'number' => get_string('summary_number', 'enrol_wallet'),
    ],
    'courses' => [
        'course'   => get_string('course'),
        'paid'     => get_string('summary_paid', 'enrol_wallet'),
        'payments' => get_string('summary_payments', 'enrol_wallet'),
        'refunded' => get_string('summary_refunded', 'enrol_wallet'),
        'refunds'  => get_string('summary_refunds', 'enrol_wallet'),
        'net'      => get_string('summary_net', 'enrol_wallet'),
    ],
];

if (has_capability('enrol/wallet:viewcoupon', $context)) {
    $columns['coupons'] = [
        'type'    => get_string('coupon_type', 'enrol_wallet'),
        'uses'    => get_string('summary_uses', 'enrol_wallet'),
        'coupons' => get_string('summary_couponcodes', 'enrol_wallet'),
        'users'   => get_string('users'),
        'added'   => get_string('summary_couponadded', 'enrol_wallet'),
    ];
}

if ($showowed) {
    $columns['owed'] = [
        'category'      => get_string('category'),
        'refundable'    => get_string('move_refundable', 'enrol_wallet'),
        'nonrefundable' => get_string('move_nonrefundable', 'enrol_wallet'),
        'total'         => get_string('total', 'enrol_wallet'),
        'users'         => get_string('dashboard_users', 'enrol_wallet'),
        'debt'          => get_string('summary_debt', 'enrol_wallet'),
    ];
}

// Only the open tab is calculated.
if (!isset($columns[$table])) {
    $table = array_key_first($columns);
}

// The rows of a table with raw numbers. The names of the first column are formatted, ready for html.
$getrows = function (string $name) use (&$start, &$end): array {
    global $DB;

    $rows = [];

    switch ($name) {
        case 'months':
            foreach (ledger::get_months($start, $end) as $month) {
                // At noon: with old timezone data on the server, midnight can be shown as the day before.
                $label = userdate($month['time'] + 12 * HOURSECS, get_string('strftimemonthyear', 'langconfig'));
                unset($month['time']);
                $rows[] = ['month' => $label] + $month;
            }
            break;

        case 'sources':
            foreach (ledger::get_by_source($start, $end) as $source => $figures) {
                $rows[] = ['source' => ledger::get_source_name($source)] + $figures;
            }
            break;

        case 'courses':
            $courses = ledger::get_by_course($start, $end);
            $names = $DB->get_records_list('course', 'id', array_column($courses, 'courseid'), '', 'id, fullname');

            foreach ($courses as $figures) {
                $course = $names[$figures['courseid']] ?? null;
                unset($figures['courseid']);
                $rows[] = [
                    'course' => $course
                        ? format_string($course->fullname, true, ['context' => context_course::instance($course->id)])
                        : get_string('summary_deletedcourse', 'enrol_wallet'),
                ] + $figures;
            }
            break;

        case 'coupons':
            foreach (ledger::get_by_coupon_type($start, $end) as $figures) {
                $class = coupon_type::get_class_name_from_type($figures['type']);
                $rows[] = ['type' => $class ? $class::get_visible_name() : s($figures['type'])] + $figures;
            }
            break;

        case 'owed':
            foreach (ledger::get_liability() as $catid => $figures) {
                $rows[] = [
                    'category'      => balance_op::get_bucket_name($catid),
                    'refundable'    => $figures['refundable'],
                    'nonrefundable' => $figures['nonrefundable'],
                    'total'         => $figures['total'],
                    'users'         => $figures['users'],
                    'debt'          => $figures['debt'],
                ];
            }
            break;
    }

    return $rows;
};

if ($dataformat && $valid) {
    \core\dataformat::download_data(
        "wallet_summary_$table",
        $dataformat,
        $columns[$table],
        $getrows($table),
        function (array $row, bool $supportshtml): array {
            $first = array_key_first($row);
            if (!$supportshtml) {
                $row[$first] = core_text::entities_to_utf8($row[$first]);
            }
            return $row;
        }
    );
    die;
}

echo $page->header();

$form->display();

if ($error) {
    echo $OUTPUT->notification($error, 'error', false);
}

if ($valid) {
    $tabs = [];

    foreach (array_keys($columns) as $name) {
        $tabs[] = [
            'name'   => get_string("summary_tab_$name", 'enrol_wallet'),
            'url'    => $url->out(false, ['table' => $name, 'start' => $start, 'end' => $end]),
            'active' => $name === $table,
            'help'   => (new help_icon("summary_tab_$name", 'enrol_wallet'))->export_for_template($OUTPUT),
        ];
    }

    echo $OUTPUT->render_from_template('enrol_wallet/nav_tabs', ['tabs' => $tabs]);
    echo $OUTPUT->heading(get_string("summary_tab_$table", 'enrol_wallet'), 3, 'visually-hidden');

    $rows = $getrows($table);
    // The minus stays on the left of the number in right to left languages.
    $number = fn (float $value): string => html_writer::tag('bdi', format_float($value, 2), ['dir' => 'ltr']);

    if (!$rows) {
        echo $OUTPUT->notification(get_string('nothingtodisplay'), 'info', false);
    } else {
        $htmltable = new html_table();
        $htmltable->head = array_values($columns[$table]);

        foreach ($rows as $row) {
            $htmltable->data[] = array_values(array_map(
                fn ($value) => is_float($value) ? $number($value) : ($value ?? '-'),
                $row
            ));
        }

        if ($table === 'owed' && count($rows) > 1) {
            $sum = fn (string $key): string => $number(array_sum(array_column($rows, $key)));
            // A user can have a balance in more than one category, so the users are not summed.
            $htmltable->data[] = array_map(
                fn ($value) => html_writer::tag('strong', $value),
                [
                    get_string('total', 'enrol_wallet'),
                    $sum('refundable'),
                    $sum('nonrefundable'),
                    $sum('total'),
                    '',
                    $sum('debt'),
                ]
            );
        }

        echo html_writer::div(html_writer::table($htmltable), 'table-responsive');
        echo $OUTPUT->download_dataformat_selector(
            get_string('summary_download', 'enrol_wallet'),
            $url->out_omit_querystring(),
            'dataformat',
            ['table' => $table, 'start' => $start, 'end' => $end]
        );
    }
}

echo $OUTPUT->footer();
