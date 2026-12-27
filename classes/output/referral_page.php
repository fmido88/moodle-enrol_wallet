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
use core\output\html_writer;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core\url;
use core_user;
use core_user\fields;
use enrol_wallet\local\config;
use enrol_wallet\local\referral\code;
use enrol_wallet\local\referral\hold;
use stdClass;

/**
 * The referral page of a user: the link and the code to share, how it works, and the invited friends.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class referral_page implements renderable, templatable {
    /**
     * How many invited friends are in one page of the list.
     * @var int
     */
    public const PERPAGE = 20;

    /**
     * The name of the url parameter of the page of the list.
     * @var string
     */
    public const PAGEPARAM = 'refpage';

    /**
     * Prepare the page.
     * @param stdClass $user    the owner of the code.
     * @param url      $baseurl the page that shows this, for the links between the pages of the list.
     * @param int      $page    the page of the list, from 0.
     */
    public function __construct(
        /** @var stdClass the owner of the code. */
        protected stdClass $user,
        /** @var url the page that shows this. */
        protected url $baseurl,
        /** @var int the page of the list, from 0. */
        protected int $page = 0
    ) {
        $this->page = max(0, $page);
    }

    /**
     * Why this user has no referral page.
     * @param  stdClass $user
     * @return string   empty if the user has it.
     */
    public static function get_blocked_reason(stdClass $user): string {
        global $CFG;

        if (empty(config::make()->referral_enabled)) {
            return get_string('referral_not_enabled', 'enrol_wallet');
        }

        if (empty($user->id) || isguestuser($user)) {
            return get_string('noguest', 'error');
        }

        if (file_exists("$CFG->dirroot/auth/parent/auth.php")) {
            require_once("$CFG->dirroot/auth/parent/auth.php");

            if ((new \auth_plugin_parent())->is_parent($user)) {
                return get_string('referral_noparents', 'enrol_wallet');
            }
        }

        return '';
    }

    /**
     * What stops the referrals from working, for those who can change it.
     * @return string[]
     */
    protected function get_setup_problems(): array {
        global $CFG;

        if (!has_capability('moodle/site:config', system::instance())) {
            return [];
        }

        $problems = [];

        if ((float)config::make()->referral_amount <= 0) {
            $problems[] = [
                'text' => get_string('referral_problem_amount', 'enrol_wallet'),
                'url'  => (new url('/admin/settings.php', ['section' => 'enrolsettingswallet']))->out(false),
            ];
        }

        if (empty($CFG->registerauth)) {
            $problems[] = [
                'text' => get_string('referral_problem_signup', 'enrol_wallet'),
                'url'  => (new url('/admin/settings.php', ['section' => 'manageauths']))->out(false),
            ];
        }

        return $problems;
    }

    /**
     * The gift that waits for this user, who signed up with the code of a friend.
     * @return string
     */
    protected function get_waiting_gift(): string {
        $gift = hold::get_by_referred($this->user->username);

        if (!$gift || $gift->released) {
            return '';
        }

        $referrer = core_user::get_user($gift->referrer);

        return get_string('referral_holdgift', 'enrol_wallet', [
            'name'   => $referrer ? fullname($referrer) : get_string('unknownuser'),
            'amount' => helper::money((float)$gift->amount),
        ]);
    }

    /**
     * The numbers on top of the list.
     * @param  int   $invited how many friends signed up.
     * @param  ?int  $remain  how many can still be invited, null for no limit.
     * @return array
     */
    protected function get_cards(int $invited, ?int $remain): array {
        global $DB;

        $sums = $DB->get_records_sql_menu(
            'SELECT released, SUM(amount) FROM {' . hold::TABLE . '} WHERE referrer = :userid GROUP BY released',
            ['userid' => $this->user->id]
        );
        $cards = [
            ['label' => get_string('referral_invited', 'enrol_wallet'), 'value' => $invited],
            ['label' => get_string('referral_received', 'enrol_wallet'), 'value' => helper::money((float)($sums[1] ?? 0))],
            ['label' => get_string('referral_waiting', 'enrol_wallet'), 'value' => helper::money((float)($sums[0] ?? 0))],
        ];

        if ($remain !== null) {
            $cards[] = ['label' => get_string('referral_remain', 'enrol_wallet'), 'value' => $remain];
        }

        return $cards;
    }

    /**
     * The friends in the open page of the list, the last one first.
     * @return array
     */
    protected function get_friends(): array {
        global $CFG, $DB;

        $holds = hold::get_records(
            ['referrer' => $this->user->id],
            'id',
            'DESC',
            $this->page * self::PERPAGE,
            self::PERPAGE
        );

        if (!$holds) {
            return [];
        }

        $names = [];
        [$insql, $params] = $DB->get_in_or_equal(array_map(fn ($hold) => $hold->referred, $holds), SQL_PARAMS_NAMED);
        $fields = fields::for_name()->get_sql('', false, '', '', false)->selects;
        $users = $DB->get_records_select(
            'user',
            "username $insql AND mnethostid = :mnethostid AND deleted = 0",
            $params + ['mnethostid' => $CFG->mnet_localhost_id],
            '',
            "id, username, $fields"
        );

        foreach ($users as $user) {
            $names[$user->username] = fullname($user);
        }

        $format = get_string('strftimedate', 'langconfig');

        return array_map(fn ($hold) => [
            // The user could be deleted.
            'name'     => $names[$hold->referred] ?? get_string('unknownuser'),
            'amount'   => helper::money((float)$hold->amount),
            'signedup' => userdate($hold->timecreated, $format),
            'released' => (bool)$hold->released,
            // The time of the last change is the time of the gift only after it was given.
            'received' => $hold->released ? userdate($hold->timemodified, $format) : '',
        ], array_values($holds));
    }

    /**
     * The links that open an app with the message ready to be sent.
     * @param  string $url    the link to sign up.
     * @param  string $amount
     * @return array
     */
    protected function get_share_links(string $url, string $amount): array {
        global $SITE;

        $data = [
            'site'   => html_entity_decode(format_string($SITE->fullname), ENT_QUOTES),
            'amount' => $amount,
            'url'    => $url,
        ];
        $message = rawurlencode(get_string('mobile_referralmessage', 'enrol_wallet', $data));
        $subject = rawurlencode(get_string('referral_share_subject', 'enrol_wallet', $data));
        $body = rawurlencode(get_string('referral_share_body', 'enrol_wallet', $data));
        $encoded = rawurlencode($url);

        return [
            ['name' => 'WhatsApp', 'icon' => 'fa-brands fa-whatsapp', 'url' => "https://wa.me/?text=$message"],
            ['name' => 'Telegram', 'icon' => 'fa-brands fa-telegram', 'url' => "https://t.me/share/url?url=$encoded&text=$subject"],
            [
                'name' => 'Facebook',
                'icon' => 'fa-brands fa-facebook-f',
                'url'  => "https://www.facebook.com/sharer/sharer.php?u=$encoded",
            ],
            ['name' => get_string('email'), 'icon' => 'fa-envelope', 'url' => "mailto:?subject=$subject&body=$body"],
        ];
    }

    #[\Override()]
    public function export_for_template(renderer_base $output): array {
        $config = config::make();
        $record = code::get_code_record($this->user->id);
        $amount = (float)$config->referral_amount;
        $money = helper::money($amount);
        $maximum = (int)$config->referral_max;
        $remain = $maximum ? max(0, $maximum - (int)$record->usetimes) : null;
        $url = (new url('/login/signup.php', ['refcode' => $record->code]))->out(false);
        $total = hold::count_records(['referrer' => $this->user->id]);
        $friends = $this->get_friends();
        // The amount in the middle of a sentence keeps its order in right to left languages.
        $isolated = html_writer::tag('bdi', s($money), ['dir' => 'ltr']);

        return [
            'uniqid'     => html_writer::random_id('referral'),
            'problems'   => $this->get_setup_problems(),
            'gift'       => $this->get_waiting_gift(),
            'amount'     => $money,
            'giftstep'   => get_string('referral_step_gift', 'enrol_wallet', $isolated),
            // Without a gift nothing is saved when the friend signs up.
            'hasgift'    => $amount > 0,
            'canshare'   => $amount > 0 && $remain !== 0,
            'code'       => $record->code,
            'url'        => $url,
            'sharelinks' => $this->get_share_links($url, $money),
            'cards'      => $this->get_cards($total, $remain),
            'hasfriends' => !empty($friends),
            'friends'    => $friends,
            'pagingbar'  => $total > self::PERPAGE
                ? $output->render(new \core\output\paging_bar(
                    $total,
                    $this->page,
                    self::PERPAGE,
                    $this->baseurl,
                    self::PAGEPARAM
                )) : '',
        ];
    }
}
