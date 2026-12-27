# Wallet Enrollment for Moodle #
==========
## Unreleased ##
- An empty coupon code returns the user to the page of the form with a message. It opened a "403 Forbidden" page of the web server.
- Coupon codes typed with Arabic or Persian digits are accepted, on the website and in the Moodle app.
- The message of a coupon that does not exist gives the reason. The reason was missing.

## V 6.4.0 ##
- New page "Wallet summary" for managers: the opening and closing balance, the money added and taken and the number of transactions by month, the same by source, what was paid and refunded in each course, the used coupons by type, and what the site owes now by category. Each table is in a tab and can be downloaded.
- The transactions report has a new "Source" column and filter for managers.
- New page "Balance check" for managers: the users whose transactions do not give their stored balance. It changes nothing.
- New wallet dashboard: the total of all wallets, the refundable part, the money added and spent in the last 30 days compared with the 30 days before, a chart by week, the latest transactions, and the links of all management pages in groups, each with a help icon. An alert shows balances that do not match their transactions (checked every night by a new scheduled task), debts, and coupons that expire soon. It replaces the list "Extra by wallet enrollments" in the site administration, and is linked under Plugins > Enrolments and from the wallet settings.
- The management pages and the reports have the same header: the title, breadcrumbs, what the page is for, and buttons to the related pages. The page to credit or debit a user had no title.
- Credit or debit a user, move a balance and undo a transaction open in a popup from the dashboard, the reports and the wallet page. The pages are still there.
- The wallet page has the balance with the main actions on top, and tabs that load only when they are opened. The tab of the managers finds a user and has the actions for this user. Old links to a tab still work.
- The amounts keep their order in right to left languages.
- "More details" opens after "Show balance" in the form to credit or debit a user. It never did because of a script error.
- New page "Move balance between categories" in the dashboard: move money of a user from one balance to another, also from a deleted category, or change it between refundable and non-refundable. A reason is required, both sides are in the transactions, and the total does not change.
- New page "Change many balances" in the dashboard: add or take the same amount for up to 500 users or a cohort at once, with a preview before anything is changed. A debit never makes a balance negative.
- New page "Undo a transaction or clear a debt" in the dashboard, also linked from each manual transaction in the report: undo a manual credit or debit one time, with the extra of the discount rules, or set a negative main balance to 0. A reason is required.
- The reason is required in the form to credit, debit or reset a balance.
- Moodle app: a wallet page in the main menu with the balance, the balance of each category and the transactions.
- Moodle app: enrol in a course from the app and pay from the wallet, with the price after discount, a confirmation, and an optional discount coupon. Nothing is charged if the price changed after the confirmation.
- Moodle app: use a coupon that adds money to the wallet from the wallet page.
- Moodle app: an offers page, opened from the wallet page, with the cashback and the free and discounted courses. The discounts on topping up are there if the links to the website are allowed.
- Moodle app: send balance to another user from the wallet page, if transfers are enabled on the site and paying from the wallet is allowed in the app. The app shows what will be taken and what the receiver gets before sending.
- Moodle app: a referral page with the code of the user, buttons to copy the code and the sign up link or share it on WhatsApp, and the past referrals.
- New settings tab "Moodle app": pay from the wallet in the app, coupons in the app, and links to the website to top up. All are off by default, check the rules of the app stores before you enable them.
- A discount coupon with a limited number of uses is used up together with the enrolment. Two students who used its last use at the same moment both got the discount, now the second one is not charged and sees that the coupon is used up.
- The conditions of a set of offers are readable, such as "20% DISCOUNT with all of these conditions", and a set with one condition is no longer a list of its own.
- The transactions of a transfer tell each user who the other one is: "Sent 30 EGP to ..." and "Received 30 EGP from ...".
- PHP 8.2 stopped sometimes with a segmentation fault when the offers page was opened. PHP 8.3 and later were not affected.
- Resetting a balance runs under the same lock as the other operations.
- Offers based on other courses: "All" counts the courses and not the enrolments, so two enrolments in one course are not enough. The option "active only" was never saved, now it works: tick it again in the offers that need it.
- Arabic: all strings are translated, and the wrong ones are corrected. The message of an added amount said that it was deducted.
- Resetting a negative balance saved a transaction with a negative amount, now it is a credit of the debt.
- The tellers of the top up options no longer call a function that is deprecated on Moodle 5.3.
- The email link of the referral page has the site name, the gift and the sign up link instead of raw placeholders.
- New referral page: the link and the code with copy and share buttons, how the program works, the gifts received and waiting, and the invited friends. It no longer says that a gift waits after it was received, and administrators see why the program does not work, for example that the gift is 0.
- The tabs of the wallet page and of the wallet summary load without a new page, and so does the search for a user in the tab of the managers. The address changes with the tab, so a reload, a bookmark and the back button work.
- The quick top up values are cards with what the user receives, saves and pays.
- The popups show a loading icon until the form is there.
- Transactions chart: it fits a phone, the money taken is a positive number in red and the money added is in green, also on the dashboard. Without transactions there is no empty chart and no script error.
- The links to edit the enrolments of many courses are on the dashboard only for managers who can open these pages.
- The page to edit the enrolments of many courses gave a warning on a site without courses.
- The transaction of a sign up fee kept only the given reason, now it also says that it is the fee.

## V 6.3.3 ##
- The same code as 6.3.2, with a version number in the format that the Moodle Marketplace accepts.

## V 6.3.2 ##
- Reading a balance does not save it again. A page opened while a payment was being saved could write the old balance over the new one, so the payment, or the price of a course, was lost from the balance although it was in the transactions.
- Two pages opened together by a user without a wallet yet no longer fail with a database error.

## V 6.3.1 ##
- Security: the web service `enrol_wallet_get_user_balance` returned the balance of any user to any logged in user. It now needs the capability `enrol/wallet:viewotherbalance` for the balance of others.
- Two requests of the same user for the same course at the same moment (two devices, or a repeated web service request) are charged once. The second one finds the user enrolled and does nothing.
- The Wallet settings are listed again under Enrolments in the site administration (missing since the settings were split into tabs).

## V 6.3.0 ##
- Every money operation (debit, credit, restore, turn to non-refundable) now runs in one database transaction under a row lock on the user's balance, so concurrent requests can no longer overdraw or lose an update. Amounts are rounded once, to 3 decimals.
- Percentage discount coupons (6.2.1 and 6.2.2): the discount and the part to pay were swapped, so a coupon of 20% took 80% off. The coupon now takes exactly its percentage off.
- Refund on unenrolment after using a coupon (6.2.1 and 6.2.2): the user gets back what was really paid. A free enrolment coupon was refunded with the full price.
- Tellers are displayed to all users on the top up options, not only to users who can charge wallets themselves.
- Applying a coupon needs the session key, so a link from another site cannot do it.
- Paying for an activity or a section through the wallet API no longer stops with a PHP error.
- The confirmation page of the charger form no longer has a JavaScript error.
- A failed operation leaves no transaction id and no half written ledger rows.
- Coupons: a limited coupon can no longer be used past its limit by simultaneous requests, the use counter counts every use, repeated wrong codes are throttled (5 failures in 15 minutes), codes are generated with a secure random source, and codes typed with spaces or the `-` / `_` separators are resolved.
- Category coupons credit the coupon's category, other coupons credit the main balance, and an area that cannot take a coupon makes it invalid instead of valid.
- Awards cannot be paid twice and a referral hold cannot be released half way.
- The "reason" typed in the credit/debit form is now saved with the transaction (the page was dropping it).
- Users can no longer transfer balance to themselves.
- The offers page and the top up form now show the conditional discounts as tier cards (renderable `discount_tiers`, template `discount-tiers`): what the user receives, pays and saves. The old `discount_line` class and `discount-line` template are kept, but a theme override of that template is no longer used by these pages.
- Reports no longer call the deprecated `get_main_table()` on Moodle 5.3.
- Bulk edit of instances: the page opens again, fields left empty no longer reset the payment account and the maximum enrolled users, the number of required courses and the expiry notification are saved, dates use the timezone of the user, and values of one instance no longer leak to the next one. Disabled instances are updated too, so they can be enabled again, instead of adding another instance to the course.
- Transactions chart: each category shows its own balance (all used the first category), and the query works on PostgreSQL.
- A failed transfer is shown as an error in every language, and disabled conditional discounts no longer lower the price shown on the bundles.
- The referral page works when an invited user was deleted.
- The offers page shows the courses in its own cards (template `offers-courses`) with the image, the category and the highest discount, instead of changing the course box of the theme.
- The Arabic descriptions of the offers do not repeat the discount as an empty "%".
- The form of the conditional discounts refuses 100%, which gave a database error (the highest value is 99.99).
- Privacy: the coupon failure counter user preference is declared and exported.
- Moodle Plugin CI now runs Moodle 5.0, 5.1, 5.2, 5.3 and main on PHP 8.2 to 8.5 with MariaDB, MySQL and PostgreSQL (up to the latest releases).
- Paying for the access of an activity no longer reads a missing property, the transaction description now shows the activity name.
- Add Behat features (enrolment, charging, coupon top up, transfer, offers, conditional discounts, bulk edit) and the data generator entities `enrol_wallet > balances`, `coupons`, `instances` and `discount rules`; Moodle Plugin CI now runs Behat.

## V 6.2.6 ##
- Add `coupons::release_usage` and the `coupon_released` event, and let other components register coupon types by hook.

## V 6.2.3 - 6.2.5 ##
- Refunds go back to the user as the money was paid (refundable, non-refundable and gift).
- Self enrolment charge and the enrolment are atomic.
- Fix the discount between several wallet instances of one course.
- Fix topping up with a coupon from the wallet page.
- Handle deleted courses, cohorts, activities and grade items in restrictions.
- Keep wallet transactions when a user is deleted.
- Fix transferring to another user (issue #53).
- Add characterization tests for known defects and an API contract test.

## V 6.2.2 ##
- Revert some changed for php 8.1 compatibility.
- Add more phpunit tests.
- Fix bugs.

## V 6.2.1 ##
- Fix coupon edit error.

## V 6.2.0 ##
- Create separated classes for coupons areas and coupons types to make it easier for adding or modifying them in the future.
- Add new hooks to allow other component to define new coupon types and applying areas.
- Refactor discounts and its classes for how to apply discounts to enrol instances and by availability made it much more flexible and easy to modify in the future.
- Add new hook to add discounts upon purchase by other components.
- Final deprecation of coupons related methods in transactions class.

## V 6.1.0 ##
- Refactor transaction report table to use system report instead for better filtering.
- Add new report for balances through the whole site.
- Add charts for credit and debit transaction for visual statistics.

## V 6.0.2 ##
- Fix double instance creation bug.

## V 6.0.1 ##
- Major refactor to modern namespaced architecture for Moodle 5.0+.
- New wallet entity classes and clean separation for instance and course calculations.
- Added fixed-value coupons alongside percentage coupons.
- Added advanced conditional offers engine: time-based, profile-field, course enrolment count, and nested offer set support.
- Improved restriction engine and repurchase flow (course restriction and category-based conditions).
- Improved wallet balance and deduction operations with strict wallet/borrow eligibility checks.
- Added detailed plugin settings page, UI enhancements for top-up options and balance widget.
- Bugfix: enrol coupon submission path, enrollment state checks, and invalid cost handling (retries no-cost and no-discount states).
- Added/expanded PHPUnit coverage for offers, discounts, transactions, referrals, privacy, and API external methods.

## V 5.6.0 ##
- Fix free cut calculations.
- Add static cashes for discount calculation.
- Fix deleted or hidden category balance error.
- Skip confirm and transaction record for free instances.
- Replace deprecated function mb_convert_encoding().

## V 5.5.0 ##
- Changes for moodle 4.3 and 4.4 compatibility.

## V 5.4.6 ##
- Fix discount line bug when no discount available.

## V 5.4.5 ##
- Add more to operation logging.
- Fix logic in completion award.

## V 5.4.1 ##
- Fix balance operation bug.

## V 5.4.0 ##
- increase precisions of data fields holding amounts.
- Improve the UI of the referrals page (thanks to Davor Budimir)
- Fix bug in referral page that always redirect users.

## V 5.3.2 ##
- Adding main page for wallet (when the user click my wallet).
- Add bundles for quick top up with conditional discounts
- Fix conditional discount precision.
- Bug fixes.

## V 5.2.0 ##
- Add a page to display offers.
- Display conditional discounts available to users in the top up form.
- Bug fixes.

## V 5.1.0 ##
- Add offers system.
- Add discount badge.
- Bug fixes.

## V 5.0.0 ##
- Overall code improvement.
- Add a category based wallet.
- Enhance all operations and coupon validation.
- using caches to store balance data to avoid multiple requests.
- Add enrol page view event.
- using ajax to view any user wallet balance from charger form.
- Fix negative balance bug.

## V 4.5.0 ##
- Add option to display users with capabilities to credit other users wallets in topping up option, this is helpful in case no payment account exists.
- Fix: In case of no topping up options available, nothing will be displayed even the policy.

## V 4.4.0 ##
- Fix exception thrown when add another instance.
- Confirmation page before purchase the course.
- Fix wrong enrollments due to multiple instances.

## V 4.3.0 ##
- Fix exception thrown when no availability specified or disabled.
- Add Lang strings instead of hard coded strings in the charging process.
- Add confirmation step for charging process.
- Add an option to allow negative deduction in charging form.
- Fix and enhance the validation process of charger form.

## V 4.2.0 ##
- Add an option to migrate credits, users enrollments and enrol instances from enrol_credit.

## V 4.1.0 ##
- Add a new future (Availability Restrictions). Now you can use availability condition plugin to restrict enrollments in courses as you wish.
- Some fixes.

## V 4.0.10 ##
- Fix generation of enrol coupons null value bug.
- Fix privacy provider class.

## V 4.0.9 ##
- Fix non existence class bug in moodle 3.9
- Update Privacy provider class and add get_meta_data() function.
- Fix minor bugs.

## V 4.0.5 ##
- Add missing capability check for generating coupons page.
- Use curl class instate of curl_init() when requesting data from wordpress.
- Some lang string fixes.

## V 4.0.0 ##
- Many fixes.
- Improve the validation of forms.
- Add new types of coupons.
- Add coupons usage page.
- Add repurchase option.
- Improve filtrations of transaction table and coupons tables.
- After creating coupons, redirect to coupons table with only the newly created coupons displayed.

## V 3.1.0 ##
- Add Referral program.
- Fix some bugs.
- Fix typo.

## V 2.5.0 ##
- Display a warning in case of low balance.
- Add multiple rules for conditional discount.
- Fix bugs.

## V 2.0.0 ##
- Add option to display a notice for low balance.
- Enhance user creation in wordpress.
- Fix minor bugs.

## V 1.8.2 ##
- Fix the the table name in get_record().
- Fix the functionality of the function get_unenrolself_link().
- Add tests for get_unenrolself_link() and unenrol_user() to make sure refunding is working well.

## V 1.8.1 ##
- Some fixes.
- Apply  coupons now compatible with availability_wallet.

## V 1.8.0 ##
- Add more useful links to homepage navigation.
- Adding the ability to transfer credit to other users.
- Adding option to enable or disable self unenrol with conditions.
- Adding option to refund users upon unenrol.

## V 1.7.0 ##
- Add ability for editing coupons.
- Hide cheaper instances or non available enrol wallet instance in the same course.
- Fix and test logging in and out to wordpress.
- Bug fixes and enhancement.

## V 1.6.7 ##
- Fix and enhance coupons and transaction pages.

## V 1.6.6 ##
- Rebuilt the restrictions according to other course enrolment so that to check minimum number from multiple selected courses to check.
- Hide instance in case of existence of a cheaper one in the same course.

## V 1.6.5 ##
- Fix the functionality of logging in and logging out from wordpress website.
- Fix bug in bulkedit page

## V 1.6.4 ##
- Adding some translatable language strings.
- some code improvement.

## V 1.6.3 ##
- Some code improvement
- Enable plugin upon installation

## V 1.6.2 ##
- Add automate PHPUnit test for external service.
- Add cost to external services info.
- Wallet balance now displayed in users profiles.
- Fix task to automatically convert balance to nonrefundable after grace period is over.

## V 1.6.1 ##
- Enhance the calculation of conditional discount.
- Slight improvements.

## V 1.6 ##
- Enhance the security during connection with wordpress website.
- Add conditional discounts rules
- Add refunding policy and expiry date
- Add the ability to login or out from wordpress when the user logged in or out from moodle
- Add events for transaction, awards, gifts, using coupons and cashback.

## V 1.5.1 ##
- Implant payment privacy API.
- Prevent generation or use of percent discount coupons with value grater that 100.
- Fix course discounted cost with negative value.

## V 1.5 ##
- Adding PHPUnit tests for the major functions.
- Fixing a payment service provider bug.

## V 1.4 ##
- Migrate function to different classes.
- Fix observer class.
- Make moodle source a default setting.
- Adding filtration for to transactions page.
- Fix issues with applying coupons.

## V 1.3 ##
- Adding discount coupons.
- Adding page for bulk editing users enrollments.
- Adding page for bulk editing wallet enrolment instances.
- Adding page to charge user with another user with capability.
