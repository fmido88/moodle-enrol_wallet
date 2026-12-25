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
use core\output\help_icon;
use core\output\html_writer;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core_table\output\html_table;
use core_text;
use enrol_wallet\local\config;
use enrol_wallet\local\coupons\types\base as coupon_type;
use enrol_wallet\local\reports\ledger;
use enrol_wallet\local\urls\reports;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;

/**
 * The tables of the wallet summary. Only the open one is calculated.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class summary implements renderable, templatable {
    /**
     * The headings of the columns of each table that the user may see.
     * @var array<string, string[]>
     */
    protected array $columns;

    /**
     * Prepare the summary. It checks no capability except those of single tables.
     * @param string $table the open table, the first one if it is unknown.
     * @param int    $start 0 for the default period.
     * @param int    $end   0 for the default period.
     */
    public function __construct(
        /** @var string the open table. */
        protected string $table = '',
        /** @var int the start of the period. */
        protected int $start = 0,
        /** @var int the end of the period. */
        protected int $end = 0
    ) {
        [$defaultstart, $defaultend] = ledger::get_default_range(timedate::time());
        $this->start = $start ?: $defaultstart;
        $this->end = $end ?: $defaultend;
        $this->columns = self::get_columns();

        if (!isset($this->columns[$table])) {
            $this->table = array_key_first($this->columns);
        }
    }

    /**
     * What is wrong with the period.
     * @return ?string
     */
    public function get_error(): ?string {
        return ledger::check_range($this->start, $this->end) ?: null;
    }

    /**
     * The start and the end of the period.
     * @return int[]
     */
    public function get_range(): array {
        return [$this->start, $this->end];
    }

    /**
     * The parameters of the url of a table with this period.
     * @param  string $table
     * @return array
     */
    protected function get_params(string $table): array {
        return ['table' => $table, 'start' => $this->start, 'end' => $this->end];
    }

    /**
     * The columns of each table: key => heading.
     * @return array<string, string[]>
     */
    protected static function get_columns(): array {
        $context = system::instance();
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

        if (
            has_capability('enrol/wallet:viewotherbalance', $context)
            && (int)config::make()->walletsource === balance::MOODLE
        ) {
            $columns['owed'] = [
                'category'      => get_string('category'),
                'refundable'    => get_string('move_refundable', 'enrol_wallet'),
                'nonrefundable' => get_string('move_nonrefundable', 'enrol_wallet'),
                'total'         => get_string('total', 'enrol_wallet'),
                'users'         => get_string('dashboard_users', 'enrol_wallet'),
                'debt'          => get_string('summary_debt', 'enrol_wallet'),
            ];
        }

        return $columns;
    }

    /**
     * The rows of the open table with raw numbers. The names of the first column are formatted, ready for html.
     * @return array
     */
    protected function get_rows(): array {
        global $DB;

        $rows = [];

        switch ($this->table) {
            case 'months':
                foreach (ledger::get_months($this->start, $this->end) as $month) {
                    // At noon: with old timezone data on the server, midnight can be shown as the day before.
                    $label = userdate($month['time'] + 12 * HOURSECS, get_string('strftimemonthyear', 'langconfig'));
                    unset($month['time']);
                    $rows[] = ['month' => $label] + $month;
                }
                break;

            case 'sources':
                foreach (ledger::get_by_source($this->start, $this->end) as $source => $figures) {
                    $rows[] = ['source' => ledger::get_source_name($source)] + $figures;
                }
                break;

            case 'courses':
                $courses = ledger::get_by_course($this->start, $this->end);
                $names = $DB->get_records_list('course', 'id', array_column($courses, 'courseid'), '', 'id, fullname');

                foreach ($courses as $figures) {
                    $course = $names[$figures['courseid']] ?? null;
                    unset($figures['courseid']);
                    $rows[] = [
                        'course' => $course
                            ? format_string($course->fullname, true, ['context' => \core\context\course::instance($course->id)])
                            : get_string('summary_deletedcourse', 'enrol_wallet'),
                    ] + $figures;
                }
                break;

            case 'coupons':
                foreach (ledger::get_by_coupon_type($this->start, $this->end) as $figures) {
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
    }

    /**
     * Send the open table as a file.
     * @param string $dataformat
     */
    public function download(string $dataformat): void {
        \core\dataformat::download_data(
            "wallet_summary_$this->table",
            $dataformat,
            $this->columns[$this->table],
            $this->get_rows(),
            function (array $row, bool $supportshtml): array {
                $first = array_key_first($row);

                if (!$supportshtml) {
                    $row[$first] = core_text::entities_to_utf8($row[$first]);
                }

                return $row;
            }
        );
    }

    /**
     * The open table.
     * @param  renderer_base $output
     * @return string
     */
    public function get_content(renderer_base $output): string {
        if ($error = $this->get_error()) {
            return $output->notification($error, 'error', false);
        }

        $heading = $output->heading(get_string("summary_tab_{$this->table}", 'enrol_wallet'), 3, 'visually-hidden');
        $rows = $this->get_rows();

        if (!$rows) {
            return $heading . $output->notification(get_string('nothingtodisplay'), 'info', false);
        }

        // The minus stays on the left of the number in right to left languages.
        $number = fn (float $value): string => html_writer::tag('bdi', format_float($value, 2), ['dir' => 'ltr']);
        $htmltable = new html_table();
        $htmltable->head = array_values($this->columns[$this->table]);

        foreach ($rows as $row) {
            $htmltable->data[] = array_values(array_map(
                fn ($value) => is_float($value) ? $number($value) : ($value ?? '-'),
                $row
            ));
        }

        if ($this->table === 'owed' && count($rows) > 1) {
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

        return $heading . html_writer::div(html_writer::table($htmltable), 'table-responsive')
            . $output->download_dataformat_selector(
                get_string('summary_download', 'enrol_wallet'),
                reports::SUMMARY->url()->out_omit_querystring(),
                'dataformat',
                $this->get_params($this->table)
            );
    }

    #[\Override()]
    public function export_for_template(renderer_base $output): array {
        $tabs = [];

        foreach (array_keys($this->columns) as $name) {
            $tabs[] = [
                'name'   => get_string("summary_tab_$name", 'enrol_wallet'),
                'url'    => reports::SUMMARY->out($this->get_params($name)),
                'active' => $name === $this->table,
                'help'   => (new help_icon("summary_tab_$name", 'enrol_wallet'))->export_for_template($output),
            ];
        }

        return [
            'uniqid'    => html_writer::random_id('wallettabs'),
            'callback'  => 'summary_tab',
            'contextid' => system::instance()->id,
            'param'     => 'table',
            // The form of the period has other parameters.
            'pageurl'   => reports::SUMMARY->out($this->get_params($this->table)),
            'tabs'      => $tabs,
            'content'   => $this->get_content($output),
        ];
    }
}
