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
 * Use a coupon in the wallet page of the Moodle app.
 * The functions used here are in common.js.
 *
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Ask for the code of a coupon.
 *
 * @return {Promise<string>} Empty when the user cancelled.
 */
const askCode = async() => {
    let code = '';

    const alert = await context.CoreAlertsService.show({
        header: text('couponuse'),
        inputs: [{name: 'coupon', type: 'text', placeholder: text('couponcode')}],
        buttons: [
            {text: text('cancel'), role: 'cancel'},
            {
                text: text('couponapply'),
                handler: (data) => {
                    code = ((data && data.coupon) || '').trim();
                },
            },
        ],
    });
    await alert.onDidDismiss();

    return code;
};

// The button of the page calls this.
this.walletUseCoupon = async() => {
    const code = await askCode();

    if (!code) {
        return;
    }

    try {
        const outcome = await callService('enrol_wallet_mobile_coupon', {coupon: code});

        context.CoreDomUtilsProvider.showAlert('', escapeText(outcome.message || text('couponerror')));

        if (outcome.status) {
            await forgetBalance();
            context.refreshContent(false);
        }
    } catch (error) {
        context.CoreDomUtilsProvider.showErrorModalDefault(error, text('couponerror'));
    }
};
