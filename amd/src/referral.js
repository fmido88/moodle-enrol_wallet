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
 * The share button of the device in the referral page. Browsers without it have the links to the apps.
 *
 * @module     enrol_wallet/referral
 * @copyright  2024 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Show the button where the browser can share.
 *
 * @param {string} id the id of the referral page
 */
export const init = (id) => {
    const button = document.querySelector('#' + id + ' [data-action="share-referral"]');

    if (!button || !navigator.share) {
        return;
    }

    button.classList.remove('d-none');
    button.addEventListener('click', () => {
        // Closing the share window is not an error.
        navigator.share({url: document.getElementById(id + '-url').value}).catch(() => null);
    });
};
