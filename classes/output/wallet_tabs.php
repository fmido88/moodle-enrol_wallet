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
use core\url;
use core_reportbuilder\system_report_factory;
use core_user;
use enrol_wallet\form\select_user_form;
use enrol_wallet\local\config;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\urls\pages as pages_urls;
use enrol_wallet\local\urls\reports;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\reportbuilder\local\systemreports\transactions;

/**
 * The wallet page of the current user: the balance and the open tab. The other tabs are links, so they cost nothing.
 *
 * @package    enrol_wallet
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class wallet_tabs implements renderable, templatable {
    /**
     * The first tab.
     * @var string
     */
    public const DEFAULT_TAB = 'overview';

    /**
     * The names of the tabs that the user may open.
     * @var string[]
     */
    protected array $tabnames;

    /**
     * The open tab.
     * @var string
     */
    protected string $active;

    /**
     * Prepare the tabs.
     * @param string $active the tab to open.
     * @param int    $userid the user to manage in the tab "manage", 0 for none.
     * @param int    $page   the page of the invited friends in the tab "referral".
     */
    public function __construct(
        string $active = self::DEFAULT_TAB,
        /** @var int the user to manage in the tab "manage", 0 for none. */
        protected int $userid = 0,
        /** @var int the page of the invited friends in the tab "referral". */
        protected int $page = 0
    ) {
        $this->tabnames = $this->get_tab_names();
        $this->active = isset($this->tabnames[$active]) ? $active : self::DEFAULT_TAB;
    }

    /**
     * The tabs that the user may open.
     * @return string[]
     */
    protected function get_tab_names(): array {
        $names = [
            'overview'     => get_string('wallettab_overview', 'enrol_wallet'),
            'transactions' => get_string('wallettab_transactions', 'enrol_wallet'),
            'offers'       => get_string('offers', 'enrol_wallet'),
        ];

        if ((bool)config::make()->referral_enabled) {
            $names['referral'] = get_string('referral', 'enrol_wallet');
        }

        if (dashboard::can_access()) {
            $names['manage'] = get_string('wallettab_manage', 'enrol_wallet');
        }

        return $names;
    }

    /**
     * The open tab.
     * @return string
     */
    public function get_active(): string {
        return $this->active;
    }

    /**
     * The new places of the tabs that were anchors of this page.
     * @return string[] the urls by anchor.
     */
    protected function get_old_tabs(): array {
        $tab = fn (string $name): string => pages_urls::WALLET->out(['tab' => $name]);

        return [
            'linkcharge'       => $tab('manage'),
            'linkadmin'        => $tab('manage'),
            'linkreferral'     => $tab('referral'),
            'linktransactions' => $tab('transactions'),
            'linkoffers'       => $tab('offers'),
            'linktransfer'     => pages_urls::TRANSFER->out(),
        ];
    }

    /**
     * The options to top up and the last transactions.
     * @param  renderer_base $output
     * @return string
     */
    protected function render_overview(renderer_base $output): string {
        global $USER;

        $topup = (new topup_options())->export_for_template($output);
        $latest = dashboard::get_latest_transactions((int)$USER->id);

        return $output->render_from_template('enrol_wallet/wallet_overview', [
            'topupoptions'    => $topup['display'] ? $topup : false,
            'haslatest'       => !empty($latest),
            'latest'          => $latest,
            'transactionsurl' => pages_urls::WALLET->out(['tab' => 'transactions']),
        ]);
    }

    /**
     * The transactions of the current user only, also for a manager who can see all of them.
     * @param  renderer_base $output
     * @return string
     */
    protected function render_transactions(renderer_base $output): string {
        $report = system_report_factory::create(transactions::class, system::instance(), '', '', 0, ['own' => 1]);
        $link = html_writer::link(
            reports::TRANSACTIONS->url(),
            get_string('transactions_details', 'enrol_wallet'),
            ['class' => 'btn btn-secondary mb-3']
        );

        return $link . $report->output();
    }

    /**
     * The offers.
     * @param  renderer_base $output
     * @return string
     */
    protected function render_offers(renderer_base $output): string {
        return pages::get_offers_content()
            ?: $output->notification(get_string('nothingtodisplay'), 'info', false);
    }

    /**
     * The code of the user and the past referrals.
     * @param  renderer_base $output
     * @return string
     */
    protected function render_referral(renderer_base $output): string {
        global $USER;

        if ($reason = referral_page::get_blocked_reason($USER)) {
            return $output->notification($reason, 'info', false);
        }

        $url = pages_urls::WALLET->url(['tab' => 'referral']);

        return $output->render_from_template(
            'enrol_wallet/referral_page',
            (new referral_page($USER, $url, $this->page))->export_for_template($output)
        );
    }

    /**
     * For the managers: the wallet of one user, and the way to all other tools.
     * @param  renderer_base $output
     * @return string
     */
    protected function render_manage(renderer_base $output): string {
        $context = system::instance();
        $cancharge = has_capability('enrol/wallet:creditdebit', $context);
        $cantransactions = has_capability('enrol/wallet:transaction', $context);
        $canfind = $cancharge || $cantransactions || has_capability('enrol/wallet:viewotherbalance', $context);
        $ismoodle = (int)config::make()->walletsource === balance::MOODLE;
        $data = [
            'dashboardurl' => manage::DASHBOARD->out(),
            'cancharge'    => $cancharge,
            'chargeurl'    => manage::CHARGE->out(),
            'finder'       => '',
            'user'         => false,
        ];

        if ($canfind) {
            $url = pages_urls::WALLET->url(['tab' => 'manage']);
            $form = new select_user_form($url, null, 'get');
            $form->set_data(['userid' => $this->userid ?: null]);
            $data['finder'] = $form->render();
        }

        $user = $canfind && $this->userid ? core_user::get_user($this->userid) : null;

        if ($user && !$user->deleted && !isguestuser($user)) {
            $params = ['userid' => $user->id];
            $data['user'] = [
                'id'              => $user->id,
                'fullname'        => fullname($user),
                'balance'         => $cancharge || has_capability('enrol/wallet:viewotherbalance', $context)
                    ? helper::get_wallet_renderer()->render(new wallet_balance($user->id)) : '',
                'chargeurl'       => $cancharge ? manage::CHARGE->out($params) : '',
                'moveurl'         => $cancharge && $ismoodle ? manage::MOVE_BALANCE->out($params) : '',
                'correcturl'      => $cancharge && $cantransactions && $ismoodle ? manage::CORRECT->out($params) : '',
                'transactionsurl' => $cantransactions ? reports::TRANSACTIONS->out($params) : '',
            ];
        }

        return $output->render_from_template('enrol_wallet/wallet_manage', $data);
    }

    /**
     * The url of the open tab, with the user or the page that it shows.
     * @return url
     */
    public function get_url(): url {
        $params = ['tab' => $this->active];

        if ($this->active === 'manage' && $this->userid) {
            $params['userid'] = $this->userid;
        } else if ($this->active === 'referral' && $this->page) {
            $params[referral_page::PAGEPARAM] = $this->page;
        }

        return pages_urls::WALLET->url($this->active === self::DEFAULT_TAB ? [] : $params);
    }

    /**
     * The content of the open tab.
     * @param  renderer_base $output
     * @return string
     */
    public function get_content(renderer_base $output): string {
        $render = "render_{$this->active}";

        return $this->$render($output);
    }

    #[\Override()]
    public function export_for_template(renderer_base $output): array {
        global $USER;

        $config = config::make();
        $tabs = [];

        foreach ($this->tabnames as $name => $label) {
            $tabs[] = [
                'name'   => $label,
                'url'    => pages_urls::WALLET->out($name === self::DEFAULT_TAB ? [] : ['tab' => $name]),
                'active' => $name === $this->active,
                // The other tabs say what they are.
                'help'   => $name === 'manage'
                    ? (new help_icon('wallettab_manage', 'enrol_wallet'))->export_for_template($output) : null,
            ];
        }

        return [
            'uniqid'      => html_writer::random_id('wallettabs'),
            'callback'    => 'wallet_tab',
            'contextid'   => system::instance()->id,
            'param'       => 'tab',
            'pageurl'     => $this->get_url()->out(false),
            'balance'     => (new wallet_balance($USER->id))->export_for_template($output),
            'topupurl'    => pages_urls::WALLET->out() . '#linktopup',
            'transferurl' => $config->transfer_enabled ? pages_urls::TRANSFER->out() : '',
            'tabs'        => $tabs,
            'content'     => $this->get_content($output),
            'oldtabs'     => json_encode($this->get_old_tabs()),
        ];
    }
}
