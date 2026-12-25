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


namespace enrol_wallet\external;

use core\context\system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_wallet\local\urls\reports;
use enrol_wallet\output\helper;
use enrol_wallet\output\referral_page;
use enrol_wallet\output\summary;
use enrol_wallet\output\wallet_tabs;

/**
 * The content of a tab, to change the tab without a new page.
 *
 * It does the same as a fragment of core, but core_get_fragment builds a whole page of the theme for each request
 * and throws it away, which takes longer than the tab itself.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_tab extends external_api {
    /**
     * Parameters.
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'page'   => new external_value(PARAM_ALPHA, 'The page of the tabs: wallet or summary'),
            'params' => new external_multiple_structure(
                new external_single_structure([
                    'name'  => new external_value(PARAM_ALPHANUMEXT, 'The name of the parameter'),
                    'value' => new external_value(PARAM_RAW, 'The value of the parameter'),
                ]),
                'The parameters of the url of the tab',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Get the content of a tab.
     *
     * @param  string $page
     * @param  array  $params
     * @return array
     */
    public static function execute(string $page, array $params = []): array {
        global $PAGE;

        ['page' => $page, 'params' => $params] = self::validate_parameters(
            self::execute_parameters(),
            ['page' => $page, 'params' => $params]
        );
        self::validate_context(system::instance());
        $args = array_column($params, 'value', 'name');

        // The theme is ready without its page, and only the scripts of the tab are collected.
        $PAGE->set_url('/enrol/wallet/wallet.php');
        $PAGE->initialise_theme_and_output();
        $PAGE->start_collecting_javascript_requirements();

        $html = match ($page) {
            'wallet'  => self::get_wallet($args),
            'summary' => self::get_summary($args),
            default   => throw new \invalid_parameter_exception('Unknown page of tabs'),
        };

        return ['html' => $html, 'javascript' => $PAGE->requires->get_end_code()];
    }

    /**
     * The content of a tab of the wallet page.
     *
     * @param  array  $args the parameters of the url.
     * @return string
     */
    protected static function get_wallet(array $args): string {
        global $PAGE;

        $tabs = new wallet_tabs(
            clean_param($args['tab'] ?? '', PARAM_ALPHA),
            clean_param($args['userid'] ?? 0, PARAM_INT),
            clean_param($args[referral_page::PAGEPARAM] ?? 0, PARAM_INT)
        );
        // The forms return to this page, and not to the web service.
        $PAGE->set_url($tabs->get_url());

        return $tabs->get_content(helper::get_wallet_renderer());
    }

    /**
     * A table of the wallet summary.
     *
     * @param  array  $args the parameters of the url.
     * @return string
     */
    protected static function get_summary(array $args): string {
        global $PAGE;

        require_capability('enrol/wallet:transaction', system::instance());

        $PAGE->set_url(reports::SUMMARY->url());
        $summary = new summary(
            clean_param($args['table'] ?? '', PARAM_ALPHA),
            clean_param($args['start'] ?? 0, PARAM_INT),
            clean_param($args['end'] ?? 0, PARAM_INT)
        );

        return $summary->get_content(helper::get_wallet_renderer());
    }

    /**
     * Return structure.
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'html'       => new external_value(PARAM_RAW, 'The content of the tab'),
            'javascript' => new external_value(PARAM_RAW, 'The scripts of the tab'),
        ]);
    }
}
