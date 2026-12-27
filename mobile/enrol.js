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
 * Enrol with the wallet from the course page of the Moodle app.
 * The functions used here are in common.js and pay.js.
 *
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const services = {quote: 'enrol_wallet_mobile_quote', pay: 'enrol_wallet_mobile_enrol'};

// The app gives the enrolment method and wants to know if the user has been enrolled.
const result = {enrol: (method) => payFromWallet(services, {instanceid: method.id})};

// The app takes the value of the last expression.
result;
