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

// The button of the page calls this.
this.walletTransfer = async() => {
    const form = context.CONTENT_OTHERDATA;
    const params = {
        email: String(form.email || '').trim(),
        // Arabic keyboards can type a comma or an Arabic decimal separator.
        amount: Number(String(form.amount || '').trim().replace(/[,\u066B]/, '.')),
        category: Number(form.category || 0),
    };

    if (!params.email || !(params.amount > 0)) {
        context.CoreDomUtilsProvider.showAlert('', escapeText(text('transferempty')));

        return;
    }

    try {
        const check = await callService('enrol_wallet_mobile_transfer', params);

        if (!check.status) {
            context.CoreDomUtilsProvider.showAlert('', escapeText(check.message || text('transfererror')));

            return;
        }

        if (!await confirmTransfer(params.email, check)) {
            return;
        }

        const outcome = await callService('enrol_wallet_mobile_transfer', {...params, confirm: 1, expected: check.debit});

        context.CoreDomUtilsProvider.showAlert('', escapeText(outcome.message || text('transfererror')));

        if (outcome.status) {
            await forgetBalance();
            // The form is empty again and shows the new balance.
            context.refreshContent(false);
        }
    } catch (error) {
        context.CoreDomUtilsProvider.showErrorModalDefault(error, text('transfererror'));
    }
};
