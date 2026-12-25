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
 * module balance
 *
 * @module     enrol_wallet/balance
 * @copyright  2024 2024, Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {init as expenders} from 'enrol_wallet/expenders';

/**
 * Get the balance data through ajax call.
 *
 * @param {HTMLElement} holder where the balance is displayed.
 * @param {HTMLElement} userInput
 */
function getData(holder, userInput) {
    let userid = parseInt(userInput.value);

    if (userid && !isNaN(userid)) {

        let request = Ajax.call([{
                                    methodname: 'enrol_wallet_get_balance_details',
                                    args: {
                                        userid: userid
                                    }
                                }]);

        request[0].done((data) => {
            holder.innerHTML = data.details;
            // Make the link of more details work.
            const uniqIdHolder = holder.querySelector('[data-uniqid]');

            if (uniqIdHolder) {
                expenders(uniqIdHolder.dataset.uniqid);
            }
        });
    }
}

export const init = (formid) => {
    // Not shared: the page and a popup could both have the form.
    const form = document.getElementById(formid);

    if (!form) {
        // The confirmation page builds the form without displaying it.
        return;
    }

    const holder = form.querySelector("[data-purpose=balance-holder]");
    const button = form.querySelector("[name=displaybalance]");
    const userInput = form.querySelector("[name=userlist]");

    button.onclick = () => {
        getData(holder, userInput);
    };
    userInput.onchange = () => {
        holder.innerHTML = '';
    };
};
