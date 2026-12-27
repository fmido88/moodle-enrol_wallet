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
 * Moodle app support of the wallet.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$addons = [
    'enrol_wallet' => [
        'handlers' => [
            'wallet' => [
                'delegate'    => 'CoreMainMenuDelegate',
                'method'      => 'mobile_wallet',
                'init'        => 'mobile_init_wallet',
                'displaydata' => [
                    'title' => 'wallet',
                    'icon'  => 'fas-wallet',
                    'class' => '',
                ],
                'priority'    => 420,
            ],
        ],
        'lang'     => [
            ['pluginname', 'enrol_wallet'],
            ['wallet', 'enrol_wallet'],
        ],
    ],
];

// The enrolment in the app depends on the settings. Without this handler the app does not offer the wallet enrolment.
$enrolmentaction = \enrol_wallet\local\utils\mobile::get_enrolment_action();

if ($enrolmentaction !== null) {
    $addons['enrol_wallet']['handlers']['enrol'] = [
        'delegate'        => 'CoreEnrolDelegate',
        'enrolmentAction' => $enrolmentaction,
        'infoIcons'       => [
            [
                'label' => 'plugin.enrol_wallet.pluginname',
                'icon'  => 'fas-wallet',
            ],
        ],
    ];

    if ($enrolmentaction === 'self') {
        $addons['enrol_wallet']['handlers']['enrol']['method'] = 'mobile_enrol';
    }
}

unset($enrolmentaction);
