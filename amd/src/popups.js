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
 * Open the forms that change a balance in a popup.
 *
 * A link with data-walletform opens the popup, its other data attributes are the parameters of the form.
 * Without scripts, or in a new tab, the link opens the page of the form.
 *
 * @module     enrol_wallet/popups
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import ModalForm from 'core_form/modalform';
import LoadingIcon from 'core/loadingicon';
import ModalEvents from 'core/modal_events';
import Notification from 'core/notification';
import {getString} from 'core/str';

/** The class, the title and the text of the button of each form. */
const FORMS = {
    charge: ['enrol_wallet\\form\\charge_popup', ['chargingoptions', 'enrol_wallet'], ['continue', 'moodle']],
    move: ['enrol_wallet\\form\\move_balance_form', ['movebalance', 'enrol_wallet'], ['move', 'moodle']],
    correct: ['enrol_wallet\\form\\correct_form', ['correct', 'enrol_wallet'], ['confirm', 'moodle']],
};

let listening = false;

/**
 * Show what will happen, and submit the same form again when the manager confirms.
 *
 * @param {ModalForm} popup
 * @param {Object} detail
 */
const confirm = async(popup, detail) => {
    popup.enableButtons();

    try {
        await Notification.saveCancelPromise(getString('confirm'), detail.confirm, getString('confirm'));
    } catch (e) {
        // Cancelled: the form stays open.
        return;
    }

    popup.getFormNode().querySelector('[name=confirmtoken]').value = detail.token;
    popup.submitFormAjax();
};

/**
 * Show that the form is loading. The popup opens before its form, and would be empty.
 *
 * @param {ModalForm} popup
 */
const showLoading = (popup) => {
    const holder = document.createElement('div');

    // The form replaces it, also when the icon comes after the form.
    holder.className = 'text-center p-4';
    popup.modal.getBody().html(holder);
    LoadingIcon.addIconToContainer(holder);

    // There is nothing to submit yet. The popup can still be closed.
    const button = popup.modal.getRoot().find('[data-action="save"]');

    button.prop('disabled', true);
    popup.modal.getRoot().one(ModalEvents.bodyRendered, () => button.prop('disabled', false));
};

/**
 * Open a form.
 *
 * @param {HTMLElement} link
 */
const open = (link) => {
    const {walletform, userid, id} = link.dataset;
    const [formClass, title, button] = FORMS[walletform];
    const args = {};

    if (userid) {
        args.userid = userid;
    }

    if (id) {
        args.id = id;
    }

    const popup = new ModalForm({
        formClass,
        args,
        modalConfig: {title: getString(...title)},
        saveButtonText: getString(...button),
        returnFocus: link,
    });

    popup.addEventListener(popup.events.LOADED, () => showLoading(popup));
    popup.addEventListener(popup.events.FORM_SUBMITTED, (e) => {
        if (e.detail.confirm) {
            e.preventDefault();
            confirm(popup, e.detail);
        } else {
            // The message is shown by the page, with the new balances.
            window.location.reload();
        }
    });
    popup.show();
};

export const init = () => {
    if (listening) {
        return;
    }

    listening = true;
    document.addEventListener('click', (e) => {
        const link = e.target.closest('[data-walletform]');

        if (!link || !FORMS[link.dataset.walletform] || e.ctrlKey || e.metaKey || e.shiftKey) {
            return;
        }

        e.preventDefault();
        open(link);
    });
};
