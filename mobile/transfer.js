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
 * Send balance to another user from the transfer page of the Moodle app.
 * The functions used here are in common.js.
 *
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Ask the user to confirm what will be sent.
 *
 * @param {string} email
 * @param {Object} check The answer of the server.
 * @return {Promise<boolean>}
 */
const confirmTransfer = async(email, check) => {
    let confirmed = false;

    const alert = await context.CoreAlertsService.show({
        header: text('transfertitle'),
        message: [
            escapeText(email),
            text('transfercredit', escapeText(check.credittext)),
            '<strong>' + text('transferdebit', escapeText(check.debittext)) + '</strong>',
        ].join('<br>'),
        buttons: [
            {text: text('cancel'), role: 'cancel'},
            {
                text: text('transfersend'),
                handler: () => {
                    confirmed = true;
                },
            },
        ],
    });
    await alert.onDidDismiss();

    return confirmed;
};

/**
 * Read an amount. Arabic and Persian keyboards type their own digits, and a comma or an Arabic decimal separator.
 *
 * @param {string} value
 * @return {number} NaN if it is not a number.
 */
const readAmount = (value) => Number(String(value || '').trim()
    .replace(/[\u0660-\u0669]/g, (digit) => digit.charCodeAt(0) - 0x0660)
    .replace(/[\u06F0-\u06F9]/g, (digit) => digit.charCodeAt(0) - 0x06F0)
    .replace(/[,\u060C\u066B]/, '.'));

// The button of the page calls this.
this.walletTransfer = async() => {
    const form = context.CONTENT_OTHERDATA;
    const params = {
        email: String(form.email || '').trim(),
        amount: readAmount(form.amount),
        category: Number(form.category || 0),
    };

    if (!params.email || !(params.amount > 0)) {
        context.CoreDomUtilsProvider.showAlert('', escapeText(text('transferempty')));

        return;
    }

    let sent = false;

    try {
        const check = await callService('enrol_wallet_mobile_transfer', params);

        if (!check.status) {
            context.CoreDomUtilsProvider.showAlert('', escapeText(check.message || text('transfererror')));

            return;
        }

        if (!await confirmTransfer(params.email, check)) {
            return;
        }

        sent = true;
        const outcome = await callService('enrol_wallet_mobile_transfer', {...params, confirm: 1, expected: check.debit});

        context.CoreDomUtilsProvider.showAlert('', escapeText(outcome.message || text('transfererror')));

        if (outcome.status) {
            await forgetBalance();
            // The form is empty again and shows the new balance.
            refreshPage();
        }
    } catch (error) {
        if (sent) {
            // No answer does not mean that nothing was sent: the server may have finished after the connection was lost.
            await forgetBalance();
            context.CoreDomUtilsProvider.showAlert('', escapeText(text('transfernoanswer')));
            refreshPage();

            return;
        }

        context.CoreDomUtilsProvider.showErrorModalDefault(error, text('transfererror'));
    }
};
