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

use core\output\named_templatable;
use core\output\renderable;
use core_course_category;
use enrol_wallet\local\config;
use enrol_wallet\local\discounts\discount_rules as rules;

/**
 * The conditional discount rules as tier cards: "receive 100, pay only 80".
 *
 * The condition of a rule is the amount the user receives, so each tier shows what he receives, what he pays and what he saves.
 * It replaces the proportional bar of {@see discount_line}, whose widths depended on the conditions (close conditions made
 * slivers) and on fixed pixel sizes.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class discount_tiers implements named_templatable, renderable {
    /**
     * The rules grouped by category id.
     * @var array
     */
    protected array $rules = [];

    /**
     * Constructor.
     *
     * @param int $catid -1 for all the rules, 0 for the site rules, or a category id for the rules that apply there.
     */
    public function __construct(int $catid = 0) {
        if (empty(config::make()->conditionaldiscount_apply)) {
            return;
        }

        $records = ($catid < 0) ? rules::get_all_available_discount_rules() : rules::get_current_discount_rules($catid);

        foreach ($records as $record) {
            if ($record->percent >= 100) {
                // Never applied, see discount_rules.
                continue;
            }
            $this->rules[(int)($record->category ?? 0)][] = $record;
        }
    }

    /**
     * Get the tier data of one rule.
     *
     * @param  \stdClass $record
     * @param  string    $currency
     * @param  float     $best the highest percent of the group.
     * @return array
     */
    public static function export_tier(\stdClass $record, string $currency, float $best): array {
        $received = (float)$record->cond;
        $percent = (float)$record->percent;
        $pay = $received * (1 - $percent / 100);

        return [
            'receive' => format_float($received, 2, true, true) . ' ' . $currency,
            'pay'     => format_float($pay, 2, true, true) . ' ' . $currency,
            'save'    => format_float($received - $pay, 2, true, true) . ' ' . $currency,
            'percent' => format_float($percent, 2, true, true),
            'isbest'  => $percent >= $best && $best > 0,
        ];
    }

    #[\Override()]
    public function export_for_template(\core\output\renderer_base $output) {
        $currency = config::make()->currency;
        $groups = [];

        foreach ($this->rules as $catid => $records) {
            if (empty($catid)) {
                $heading = get_string('site');
            } else {
                $category = core_course_category::get($catid, IGNORE_MISSING);

                if (!$category) {
                    // Do not display hidden or deleted categories.
                    continue;
                }
                $heading = $category->get_nested_name(false);
            }

            usort($records, fn($a, $b) => $a->cond <=> $b->cond);
            $best = max(array_map(fn($r) => (float)$r->percent, $records));
            $tiers = [];

            foreach ($records as $record) {
                $tiers[] = self::export_tier($record, $currency, $best);
            }
            $groups[] = ['catid' => $catid, 'heading' => $heading, 'tiers' => $tiers];
        }

        return ['hastiers' => !empty($groups), 'groups' => $groups];
    }

    #[\Override()]
    public function get_template_name(\core\output\renderer_base $renderer): string {
        return 'enrol_wallet/discount-tiers';
    }
}
