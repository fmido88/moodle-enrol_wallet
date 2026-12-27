@enrol @enrol_wallet
Feature: Manage the wallets from the dashboard
  In order to follow and change the money of the users
  As a manager
  I need the figures, the alerts and all the tools on one page

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
      | student2 | Student   | Two      | student2@example.com |
      | student3 | Student   | Three    | student3@example.com |
      | manager1 | Manager   | One      | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |
    And the following "categories" exist:
      | name       | idnumber | category |
      | Category 1 | CAT1     | 0        |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | CAT1     |
    And the following config values are set as admin:
      | currency | EGP | enrol_wallet |

  Scenario: A student cannot open the dashboard
    Given I log in as "student1"
    Then the "Dashboard" wallet page should be refused

  Scenario: A manager without the right to change balances has no link to do it
    Given the following "permission overrides" exist:
      | capability               | permission | role    | contextlevel | reference |
      | enrol/wallet:creditdebit | Prohibit   | manager | System       |           |
    And I log in as "manager1"
    When I am on the "enrol_wallet > Dashboard" page
    Then I should see "Latest transactions"
    And "Wallet transactions" "link" should exist in the "region-main" "region"
    And "Credit or debit a user" "link" should not exist in the "region-main" "region"
    And "Credit or debit a wallet" "link" should not exist in the "region-main" "region"
    And "Move balance between categories" "link" should not exist in the "region-main" "region"
    And I should not see "Change balances" in the "region-main" "region"
    And the "Charge" wallet page should be refused

  Scenario: A manager without the right to see transactions has no activity
    Given the following "permission overrides" exist:
      | capability               | permission | role    | contextlevel | reference |
      | enrol/wallet:transaction | Prohibit   | manager | System       |           |
    And I log in as "manager1"
    When I am on the "enrol_wallet > Dashboard" page
    Then "Total of all wallets now" "link" should exist in the "region-main" "region"
    And "Credit or debit a user" "link" should exist in the "region-main" "region"
    And I should not see "Latest transactions" in the "region-main" "region"
    And I should not see "Added and taken by week" in the "region-main" "region"
    And I should not see "Added in the last 30 days" in the "region-main" "region"
    And "Wallet transactions" "link" should not exist in the "region-main" "region"
    And "Wallet summary" "link" should not exist in the "region-main" "region"
    And "Undo a transaction or clear a debt" "link" should not exist in the "region-main" "region"

  Scenario: The dashboard of a site without any money
    Given I log in as "manager1"
    When I am on the "enrol_wallet > Dashboard" page
    Then the wallet dashboard figure "Total of all wallets now" should be "0.00 EGP"
    And I should see "No transactions yet."
    And ".enrol-wallet-dashboard .alert-warning" "css_element" should not exist

  Scenario: The figures and the latest transactions
    Given the following "enrol_wallet > balances" exist:
      | user     | balance | nonrefundable |
      | student1 | 100     | 20            |
      | student2 | 50      | 0             |
    And the following "enrol_wallet > transactions" exist:
      | user     | type  | amount | reason    | negative |
      | student3 | debit | 30     | Textbooks | 1        |
    And I log in as "manager1"
    When I am on the "enrol_wallet > Dashboard" page
    Then the wallet dashboard figure "Total of all wallets now" should be "150.00 EGP"
    And I should see "Users with a balance: 2"
    And the wallet dashboard figure "Refundable part of the balances" should be "130.00 EGP"
    And I should see "87% of the total"
    And the wallet dashboard figure "Added in the last 30 days" should be "150.00 EGP"
    And the wallet dashboard figure "Spent or taken in the last 30 days" should be "30.00 EGP"
    And I should see "Added and taken by week"
    And I should see "Latest transactions"
    And I should see "Student Three" in the "Textbooks" "list_item"
    And I should see "-30.00 EGP" in the "Textbooks" "list_item"
    And I click on "All transactions" "link" in the "region-main" "region"
    And I should see "Wallet transactions" in the "#page-header" "css_element"
    And I should see "Textbooks"

  Scenario: A debt is in the alerts
    Given the following "enrol_wallet > transactions" exist:
      | user     | type  | amount | reason    | negative |
      | student3 | debit | 30     | Textbooks | 1        |
    And I log in as "manager1"
    When I am on the "enrol_wallet > Dashboard" page
    And I click on "Users with a negative balance owe 30.00 EGP in total" "link" in the "region-main" "region"
    Then I should see "Balances" in the "#page-header" "css_element"

  Scenario: A balance that does not match its transactions is in the alerts after the check
    Given the following "enrol_wallet > balances" exist:
      | user     | balance |
      | student1 | 100     |
    And the stored wallet balance of "student1" is changed to "500" without a transaction
    And I run the scheduled task "\enrol_wallet\task\check_balances"
    And I log in as "manager1"
    When I am on the "enrol_wallet > Dashboard" page
    Then I should see "Balances that do not match their transactions: 1"
    And I click on "Balances that do not match their transactions" "link" in the "region-main" "region"
    And I should see "Balance check" in the "#page-header" "css_element"
    And I should see "Student One"

  Scenario: A coupon that expires soon is in the alerts
    Given the following "enrol_wallet > coupons" exist:
      | code    | type  | value | validto        |
      | SOON10  | fixed | 10    | ## +3 days ##  |
      | LATER10 | fixed | 10    | ## +30 days ## |
    And I log in as "manager1"
    When I am on the "enrol_wallet > Dashboard" page
    And I click on "Coupons that expire in the next 7 days: 1" "link" in the "region-main" "region"
    Then I should see "View wallet coupons" in the "#page-header" "css_element"
    And I should see "SOON10"

  Scenario: There are no alerts when there is nothing to report
    Given the following "enrol_wallet > balances" exist:
      | user     | balance |
      | student1 | 100     |
    And the following "enrol_wallet > coupons" exist:
      | code    | type  | value | validto        |
      | LATER10 | fixed | 10    | ## +30 days ## |
    And I run the scheduled task "\enrol_wallet\task\check_balances"
    And I log in as "manager1"
    When I am on the "enrol_wallet > Dashboard" page
    Then the wallet dashboard figure "Total of all wallets now" should be "100.00 EGP"
    And ".enrol-wallet-dashboard .alert-warning" "css_element" should not exist

  Scenario Outline: Each tool opens its page, with the way back to the dashboard
    Given I log in as "admin"
    And I am on the "enrol_wallet > Dashboard" page
    When I click on "<link>" "link" in the "region-main" "region"
    Then I should see "<heading>" in the "#page-header" "css_element"
    And "Wallet dashboard" "link" should exist in the ".breadcrumb" "css_element"

    Examples:
      | link                                            | heading                                         |
      | Credit or debit a wallet                        | Credit or debit a wallet                        |
      | Move balance between categories                 | Move balance between categories                 |
      | Undo a transaction or clear a debt              | Undo a transaction or clear a debt              |
      | Change many balances                            | Change many balances                            |
      | Balances                                        | Balances                                        |
      | Wallet transactions                             | Wallet transactions                             |
      | Wallet summary                                  | Wallet summary                                  |
      | Balance check                                   | Balance check                                   |
      | Create coupons                                  | Create coupons                                  |
      | Upload coupons                                  | Upload coupons                                  |
      | View wallet coupons                             | View wallet coupons                             |
      | Coupons usage history                           | Coupons usage history                           |
      | Edit the enrolments of many courses             | Edit the enrolments of many courses             |
      | Edit the wallet enrolment of many courses       | Edit the wallet enrolment of many courses       |
      | Add, edit or delete conditional discount rules  | Conditional discount                            |

  # The settings page belongs to the site administration, so it has no way back in its breadcrumb.
  Scenario: The wallet settings are a tool of the dashboard
    Given I log in as "admin"
    And I am on the "enrol_wallet > Dashboard" page
    When I click on "Wallet settings" "link" in the "region-main" "region"
    Then I should see "Wallet enrolment" in the "region-main" "region"

  @javascript
  Scenario: Each tool has a help text
    Given I log in as "manager1"
    And I am on the "enrol_wallet > Dashboard" page
    When I click on "[data-bs-toggle='popover']" "css_element" in the "Move balance between categories" "list_item"
    Then I should see "Move money of one user from one balance to another"

  @javascript
  Scenario: A credit and a debit in a popup change nothing until they are confirmed
    Given the following "enrol_wallet > balances" exist:
      | user     | balance |
      | student1 | 100     |
    And I log in as "manager1"
    And I am on the "enrol_wallet > Dashboard" page
    When I click on "Credit or debit a wallet" "link" in the "region-main" "region"
    And I set the following fields in the "Credit or debit a wallet" "dialogue" to these values:
      | Operation    | Credit      |
      | Value        | 30          |
      | Select users | Student One |
      | Reason       | Lost book   |
    And I click on "Continue" "button" in the "Credit or debit a wallet" "dialogue"
    Then I should see "You are about to add an amount of 30"
    And I click on "Cancel" "button" in the "Confirm" "dialogue"
    And the wallet balance of "student1" should be "100"
    # The form is still open with its values.
    And I set the following fields in the "Credit or debit a wallet" "dialogue" to these values:
      | Operation | Debit |
    And I click on "Continue" "button" in the "Credit or debit a wallet" "dialogue"
    And I should see "You are about to deduct an amount of 30"
    And I click on "Cancel" "button" in the "Confirm" "dialogue"
    And the wallet balance of "student1" should be "100"
    And I click on "Continue" "button" in the "Credit or debit a wallet" "dialogue"
    And I click on "Confirm" "button" in the "Confirm" "dialogue"
    And I should see "is now having a balance of 70"
    And the wallet balance of "student1" should be "70"
    And the wallet dashboard figure "Spent or taken in the last 30 days" should be "30.00 EGP"
    And I should see "-30.00 EGP" in the "Lost book" "list_item"

  @javascript
  Scenario: Money is moved between categories on the page of the tool
    Given the following "enrol_wallet > balances" exist:
      | user     | balance | category idnumber |
      | student1 | 100     | CAT1              |
    And I log in as "manager1"
    And I am on the "enrol_wallet > Dashboard" page
    When I click on "Move balance between categories" "link" in the "region-main" "region"
    And I set the field "User" to "Student One"
    And I press "Show balance"
    And I set the field "Amount to move" to "40"
    And I set the field "Reason" to "Wrong category"
    And I press "Move"
    Then I should see "40.00 moved from \"Category 1\" to \"Main balance\" for Student One."
    And the wallet balance of "student1" should be "100"

  @javascript
  Scenario: Money is moved in a popup from the balances report
    Given the following "enrol_wallet > balances" exist:
      | user     | balance | category idnumber |
      | student1 | 100     | CAT1              |
    And I log in as "manager1"
    And I am on the "enrol_wallet > Dashboard" page
    When I click on "Balances" "link" in the "region-main" "region"
    And I open the action menu in "Student One" "table_row"
    And I choose "Move balance between categories" in the open action menu
    And I set the following fields in the "Move balance between categories" "dialogue" to these values:
      | Amount to move | 40             |
      | Reason         | Wrong category |
    And I click on "Move" "button" in the "Move balance between categories" "dialogue"
    Then I should see "40.00 moved from \"Category 1\" to \"Main balance\" for Student One."
    And the wallet balance of "student1" should be "100"

  @javascript
  Scenario: A debit made by hand is undone in a popup
    Given the following "enrol_wallet > balances" exist:
      | user     | balance |
      | student1 | 100     |
    And the following "enrol_wallet > transactions" exist:
      | user     | type  | amount | reason    |
      | student1 | debit | 40     | Lost book |
    And I log in as "manager1"
    And I am on the "enrol_wallet > Dashboard" page
    When I click on "Undo a transaction or clear a debt" "link" in the "region-main" "region"
    And I set the field "User" to "Student One"
    And I press "Show balance"
    And I click on "Undo" "link" in the "Lost book" "table_row"
    Then I should see "40.00 will be given back"
    And I set the field "Reason" to "The book was found"
    And I click on "Confirm" "button" in the "Undo a transaction or clear a debt" "dialogue"
    And I should see "is undone"
    And the wallet balance of "student1" should be "100"

  @javascript
  Scenario: A debt is cleared
    Given the following "enrol_wallet > transactions" exist:
      | user     | type  | amount | reason    | negative |
      | student3 | debit | 30     | Textbooks | 1        |
    And I log in as "manager1"
    And I am on the "enrol_wallet > Dashboard" page
    When I click on "Undo a transaction or clear a debt" "link" in the "region-main" "region"
    And I set the field "User" to "Student Three"
    And I press "Show balance"
    Then I should see "This user owes 30.00 on the main balance."
    And I set the field "Reason" to "Forgiven"
    And I press "Clear the debt"
    And I should see "The debt of 30.00 is cleared."
    And the wallet balance of "student3" should be "0"

  Scenario: The dashboard is in the site administration
    Given I log in as "admin"
    When I navigate to "Plugins > Enrolments > Wallet dashboard" in site administration
    Then I should see "Latest transactions"

  Scenario: The wallet settings page has a button to the dashboard
    Given I log in as "admin"
    And I navigate to "Plugins > Enrolments > Wallet enrolment" in site administration
    When I click on "Wallet dashboard" "link" in the "region-main" "region"
    Then I should see "Latest transactions"
