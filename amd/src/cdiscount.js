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
 * Handling and calculate the values before and after discount in top up form and charger form.
 *
 * @module     enrol_wallet/cdiscount
 * @copyright  2024 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
/* eslint-disable camelcase */
import {get_string} from 'core/str';

export const init = (formid, formType) => {

    let form;
    let valueInput;
    let opInput;
    let categoryInput;
    let valueAfterInput;
    let chargingLabel = '';
    let calculateValueHolder;
    let rules = [];

    /**
     * For the charger form.
     * calculate the actual charge value and display it.
     */
    function calculateCharge() {
        const value = parseFloat(valueInput.value ?? 0);
        const op = opInput.value;
        const cat = parseInt(categoryInput.value);

        let maxDiscount = 0;
        let calculatedValue = value;
        for (let i = 0; i < rules.length; i++) {
            const category = rules[i].category;
            if (category !== cat) {
                continue;
            }
            const discount = rules[i].discount;
            const condition = rules[i].condition;
            const valueBefore = value + (value * discount / (1 - discount));

            if (valueBefore >= condition && discount > maxDiscount) {
                maxDiscount = discount;
                calculatedValue = valueBefore;
            }
        }

        if (op == "credit") {
            calculateValueHolder.innerHTML = chargingLabel + Math.round(calculatedValue * 100) / 100;
            calculateValueHolder.style.display = '';
        } else {
            calculateValueHolder.innerHTML = "";
            calculateValueHolder.style.display = 'none';
        }
    }

    /**
     * Add listeners for the inputs of charger form.
     */
    function addListenersChargerForm() {
        valueInput.addEventListener('change', calculateCharge);
        valueInput.addEventListener('keyup', calculateCharge);
        opInput.addEventListener('change', calculateCharge);
        categoryInput.addEventListener('change', calculateCharge);
    }

    /**
     * Continue the procedure of the charger form.
     */
    function proceedChargerForm() {
        calculateValueHolder = form.querySelector("[data-holder=calculated-value]");
        opInput = form.querySelector("[name=op]");
        addListenersChargerForm();
        get_string('charging_value', 'enrol_wallet').done((data) => {
            chargingLabel = data;
        });
    }

    /**
     * Calculate the value after discount and put it in the discounted input.
     */
    function calculateAfter() {
        const value = parseFloat(valueInput.value ?? 0);
        const cat = parseInt(categoryInput.value);

        let maxDiscount = 0;
        for (let i = 0; i < rules.length; i++) {
            const category = rules[i].category;
            if (category !== cat) {
                continue;
            }
            const discount = rules[i].discount;
            const condition = rules[i].condition;

            if (value >= condition && discount > maxDiscount) {
                maxDiscount = discount;
            }
        }

        let calculatedValue = value - (value * maxDiscount);
        valueAfterInput.value = calculatedValue;
    }

    /**
     * Calculate the value before the discount and put it in the value input.
     */
    function calculateBefore() {
        const value = parseFloat(valueAfterInput.value);
        const cat = parseInt(categoryInput.value);

        let maxDiscount = 0;
        for (let i = 0; i < rules.length; i++) {
            const category = rules[i].category;
            if (category !== cat) {
                continue;
            }
            const discount = rules[i].discount;
            const condition = rules[i].condition;

            const valueBefore = value / (1 - discount);
            if (valueBefore >= condition && discount > maxDiscount) {
                maxDiscount = discount;
            }
        }

        let realValueBefore = value / (1 - maxDiscount);
        valueInput.value = realValueBefore;
    }

    /**
     * Hide discount rule for non-selected category.
     */
    function hideElse() {
        let container = form.getElementsByClassName('enrol-wallet-discounts-container');

        let cat = parseInt(categoryInput.value);
        for (let i = 0; i < container.length; i++) {
            let children = container[i].children;

            for (let x = 0; x < children.length; x++) {
                let catid = children[x].getAttribute('data-catid');
                if (catid == cat) {
                    children[x].style.display = '';
                } else {
                    children[x].style.display = 'none';
                }
            }
        }
    }

    /**
     * Adding event listeners to the top up form.
     */
    function addListenersTopUpForm() {
        valueInput.onchange = calculateAfter;
        valueInput.onkeyup = calculateAfter;
        valueAfterInput.onchange = calculateBefore;
        valueAfterInput.onkeyup = calculateBefore;
        categoryInput.addEventListener('change', () => {
            calculateAfter();
            hideElse();
        });
    }

    /**
     * Continue the procedure for the top up form.
     */
    function proceedTopUpForm() {
        valueAfterInput = form.querySelector('[name=value-after]');
        addListenersTopUpForm();
    }

    form = document.getElementById(formid);

    if (!form) {
        // The confirmation page builds the form without displaying it.
        return;
    }

    valueInput = form.querySelector("[name=value]");
    categoryInput = form.querySelector("[name=category]");

    for (let i = 1; ; i++) {
        let element = form.querySelector("[name=discount_rule_" + i + "]");
        if (!element) {
            break;
        }
        var object = JSON.parse(element.value);
        object.condition = parseFloat(object.condition);
        object.discount = parseFloat(object.discount);
        object.category = parseInt(object.category);
        rules.push(object);
    }

    hideElse();

    if (formType == 'charge') {
        proceedChargerForm();
    } else {
        proceedTopUpForm();
    }
};