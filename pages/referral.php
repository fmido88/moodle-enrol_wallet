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
 * wallet enrolment plugin referral page.
 *
 * @package    enrol_wallet
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use enrol_wallet\local\urls\pages;
use enrol_wallet\output\helper;
use enrol_wallet\output\referral_page;

require_once('../../../config.php');

require_login(null, false);

if ($reason = referral_page::get_blocked_reason($USER)) {
    redirect(new moodle_url('/'), $reason);
}

$url = pages::REFERRAL->url();
$title = get_string('referral_user', 'enrol_wallet');
$page = optional_param(referral_page::PAGEPARAM, 0, PARAM_INT);

$PAGE->set_context(context_system::instance());
$PAGE->set_url($url);
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->navbar->ignore_active();
$PAGE->navbar->add(get_string('mywallet', 'enrol_wallet'), pages::WALLET->url());
$PAGE->navbar->add($title, $url);

$renderer = helper::get_wallet_renderer();

echo $OUTPUT->header();

echo $renderer->render(new referral_page($USER, $url, $page));

echo $OUTPUT->footer();
