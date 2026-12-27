# Wallet Enrollment for Moodle #

[![Moodle Plugin CI](https://github.com/fmido88/moodle-enrol_wallet/actions/workflows/moodle-ci.yml/badge.svg)](https://github.com/fmido88/moodle-enrol_wallet/actions/workflows/moodle-ci.yml)

## Wallet Enrollment ##
by Mo. Farouk

This plugin adds a wallet system to Moodle. Users can enrol themselves in courses with their wallet balance, top up the wallet with coupons or payment gateways, and pay part or all of a course directly.

There are two wallet sources (setting `Wallet source`):

* **Internal Moodle wallet**: balances, transactions and coupons are all stored in Moodle.
* **External Tera wallet (WooWallet) on WordPress with WooCommerce**: balances and coupons come from WooCommerce, and users are also created in WordPress. See [Moo-Wallet](#moo-wallet).

## Requirements ##

* Moodle 5.0 to 5.3 (`main` is also tested).
* PHP 8.2 or later (8.3 or later for Moodle 5.2 and newer).
* MariaDB, MySQL or PostgreSQL.
* The `enrol_manual` plugin (part of Moodle).

## Other wallet plugins ##

* [auth_wallet](https://github.com/fmido88/moodle-auth_wallet): self registration confirmed by a minimum wallet balance or a fee, and/or by email.
* [availability_wallet](https://github.com/fmido88/moodle-availability_wallet): pay from the wallet to access an activity or a section.
* [block_wallet](https://github.com/fmido88/moodle-block_wallet): show the balance and top up options in a block.

## Features ##

**Enrolment**

* Self enrolment paid from the wallet balance. The charge and the enrolment are one atomic step.
* Direct enrolment with coupons or a payment gateway. If the balance is not enough, the user can pay only the missing part.
* Several wallet instances in one course, with different costs, roles and durations.
* Restrictions per instance: cohort, required enrolment in other courses, and availability restrictions.
* Optional self un-enrolment, with refund of the paid amount (fee and grace period can be set).
* Repurchase of a course after the enrolment ends, with discounts for the second and third purchase.

**Wallet**

* Top up with fixed value coupons or payment gateways, including quick top up bundles.
* Managers can credit, debit or reset the wallet of other users, with a reason saved in the transaction.
* Category balances: money can be limited to the courses of one category.
* Refundable and non-refundable balance. A refundable credit becomes non-refundable after the grace period.
* Transfer of balance to another user by email, with an optional fee.
* Optional borrowing (negative balance) for users who meet the conditions.
* Low balance notice and a notification for every transaction.
* Transaction and balance reports.

**Discounts and programs**

* Coupons: fixed value, percentage discount, fixed discount, category and enrol coupons, limited by number of uses (total and per user), dates, category and courses. Coupons can be created one by one, generated in bulk, uploaded from a CSV file and edited.
* Conditional discounts: pay less than the value you receive when you top up enough. The top up page and the offers page show them as cards.
* Offers on courses: by time, by enrolment in other courses, by number of courses in a category, by profile field and by location. An offers page lists the courses with offers and free courses.
* A custom profile field can give a user a percentage discount on all courses.
* Cashback, awards for good grades on course completion, referral program and a gift for new users.

**Administration**

* Bulk edit of the wallet instances of many courses, and bulk edit of user enrolments.
* Migration from the `enrol_credit` plugin.
* Events for wallet operations and coupons.
* Web services, also available in the official mobile service.

Money operations (credit, debit, refund, transfer) run in one database transaction under a row lock on the user balance, amounts are rounded to 3 decimals, and each change is written to the transactions ledger. Wrong coupon codes are throttled.

## Installing via uploaded ZIP file ##

1. Log in to your Moodle site as an admin and go to _Site administration >
   Plugins > Install plugins_.
2. Upload the ZIP file with the plugin code. You should only be prompted to add
   extra details if your plugin type is not automatically detected.
3. Check the plugin validation report and finish the installation.

## Installing manually ##

The plugin can be also installed by putting the contents of this directory to

    {your/moodle/dirroot}/enrol/wallet

Afterwards, log in to your Moodle site as an admin and go to _Site administration >
Notifications_ to complete the installation.

Alternatively, you can run

    $ php admin/cli/upgrade.php

to complete the installation from the command line.

## Settings ##

Settings are in _Site administration > Plugins > Enrolments > Wallet enrolment_.

| Group | Settings |
|---|---|
| Wallet source | Internal or WordPress wallet. For WordPress: URL, secret key and login/logout of the user in WordPress. |
| General | What happens when an enrolment expires and when to notify, number of allowed instances per course, self un-enrolment and its time limits, show price on the enrol icon, "My wallet" in the navigation bar, offers link on the front page and in the primary navigation. |
| Repurchase | Allow buying a course again, with the first and second repurchase discounts. |
| Low balance | Show a notice and set the minimum balance. |
| Payments and currency | Payment account, currency or a custom currency and its code. |
| Category balance | Keep a separate balance for each category, usable only there, next to the site balance (Moodle wallet source only). |
| Coupons | Which coupon types are allowed. No type selected means coupons are off. |
| Refunds | Refund on un-enrolment (grace period, fee, policy text), manual refund policy, enable refunds and the grace period. |
| Teller men | Users with the credit capability to list as a way to top up. |
| Transfer | Enable transfer to other users, minimum amount, fee percentage and whether the sender or the receiver pays the fee. |
| Discounts | Enable conditional discounts, how several discounts are combined, and the profile field used as a discount. |
| Cashback | Enable and set the percentage. |
| New users gifts | Enable and set the gift value. |
| Awards program | Allow course creators to set awards in their courses. |
| Borrowing | Enable borrowing and the number of transactions and period required. |
| Referrals | Enable, gift amount, maximum number of referrals and the enrolment methods which release the gift. |
| Restrictions | Enable restrictions and choose the availability plugins. |
| Instance defaults | Add the instance to new courses, status, new enrolments, role, duration, expiry notification, inactivity un-enrolment, maximum enrolled users, welcome message and awards. |

## Capabilities ##

| Capability | Default roles | Allows |
|---|---|---|
| `enrol/wallet:config` | manager, editing teacher | Configure wallet instances |
| `enrol/wallet:manage` | manager, editing teacher | Manage enrolled users |
| `enrol/wallet:unenrol` | manager, editing teacher | Un-enrol users |
| `enrol/wallet:unenrolself` | student | Un-enrol yourself |
| `enrol/wallet:enrolself` | authenticated user | Purchase a course |
| `enrol/wallet:bulkedit` | manager, editing teacher | Bulk edit pages |
| `enrol/wallet:creditdebit` | manager | Credit and debit other users |
| `enrol/wallet:transfer` | authenticated user | Transfer balance to another user |
| `enrol/wallet:transaction` | manager | View all transactions (others see only their own) |
| `enrol/wallet:viewotherbalance` | manager | View the balance of others |
| `enrol/wallet:viewcoupon` | manager | View coupons and their usage |
| `enrol/wallet:createcoupon` | manager | Create and upload coupons |
| `enrol/wallet:editcoupon` | manager | Edit coupons |
| `enrol/wallet:deletecoupon` | manager | Delete coupons |
| `enrol/wallet:downloadcoupon` | manager | Download coupons |

## How to use ##

1. Enable the plugin in _Site administration > Plugins > Enrolments > Manage enrol plugins_.
2. In the settings, choose the wallet source and the currency. To sell balance online, set a payment account.
3. In a course, go to _Participants > Enrolment methods_, add or edit the wallet instance and set its cost. New courses get an instance automatically when that setting is on.
4. Give users credit: use the charging page in _Site administration > Plugins > Enrolments > Wallet dashboard_, coupons, or let users top up themselves on the wallet page (`/enrol/wallet/wallet.php`).
5. The student opens the course, checks the cost, presses _Purchase_ and confirms.
6. To edit many courses at once, use _Edit the wallet enrolment of many courses_ in the wallet dashboard. Empty fields and "no change" keep the present values.

## Moodle app ##

The Moodle app shows a "Wallet" page in the main menu with the balance and the transactions of the user. The settings tab "Moodle app" can add more, everything is off by default:

* **Pay from the wallet in the app**: users see the price after discount, confirm, and pay from their wallet inside the app, to enrol in a course and to open an activity or a section with the restriction of availability_wallet 6.1.0 or later.
* **Coupons in the app**: a coupon that adds money can be used in the wallet page of the app, and a discount coupon can be typed when enrolling in the app.
* **Link to the website**: buttons that open the wallet page of the site to top up.

Card and gateway payments always happen on the website. The app stores can restrict selling digital content with a balance or coupons bought outside the app, and links to such pages. Check their rules before you enable these settings.

## Privacy ##

The plugin implements the Moodle privacy API. It stores data about the wallet balance, transactions, items, awards, coupon usage, referrals, held gifts, conditional discounts edited by a user and a counter of failed coupon attempts. With the WordPress source, user data is also sent to the WordPress site.

## Tests ##

The plugin has PHPUnit tests and Behat features (tag `@enrol_wallet`). From the Moodle root:

    $ vendor/bin/phpunit --testsuite enrol_wallet_testsuite
    $ vendor/bin/behat --config /path/to/behatdata/behatrun/behat/behat.yml --tags=@enrol_wallet

The GitHub workflow `Moodle Plugin CI` (moodle-plugin-ci) runs lint, code style, PHPDoc, validation, mustache, grunt, PHPUnit and Behat on every push and pull request, across Moodle 5.0 to 5.3 and `main`, PHP 8.2 to 8.5, MariaDB, MySQL and PostgreSQL.

## Wallet block ##

You can install block_wallet to display the balance to the user. The block lets users top up their wallet with fixed value coupons or payment gateways and links to their transaction history. Managers can credit or debit users from it.

## Moo-Wallet ##

If you want to use the existing Tera wallet in WooCommerce, you can download a WordPress plugin (moo-wallet) from here:
https://github.com/fmido88/moo-wallet/archive/refs/heads/main.zip

This lite WordPress plugin connects the enrol_wallet plugin in Moodle with the WordPress site.
Install it in WordPress and enable it.
Make sure that you have the Tera wallet plugin in WordPress.
Then you can use WooCommerce coupons and Tera wallet, and users can charge their wallets from WooCommerce or from Moodle.

## License ##

2023 Mohammad Farouk <phun.for.physics@gmail.com>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <https://www.gnu.org/licenses/>.
