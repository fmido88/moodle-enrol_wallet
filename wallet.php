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
 * Home page for wallet where all functionalities accessible here.
 *
 * @package    enrol_wallet
 * @copyright  2024 2024, Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use enrol_wallet\output\helper;
use enrol_wallet\output\referral_page;
use enrol_wallet\output\wallet_tabs;

require_once('../../config.php');
require_once("$CFG->dirroot/enrol/wallet/locallib.php");

require_login(null, false);

$context = context_system::instance();
$tab = optional_param('tab', wallet_tabs::DEFAULT_TAB, PARAM_ALPHA);
$userid = optional_param('userid', 0, PARAM_INT);
$page = optional_param(referral_page::PAGEPARAM, 0, PARAM_INT);

$PAGE->set_context($context);

$tabs = new wallet_tabs($tab, $userid, $page);

$PAGE->set_url($tabs->get_url());

$title = get_string('wallet', 'enrol_wallet');

$PAGE->set_heading($title);
$PAGE->set_title("{$SITE->fullname} | $title");
$PAGE->set_secondary_navigation(true, true);

$renderer = helper::get_wallet_renderer();

echo $OUTPUT->header();

echo $renderer->render($tabs);

echo $OUTPUT->footer();
