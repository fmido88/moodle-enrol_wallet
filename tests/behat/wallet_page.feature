@enrol @enrol_wallet
Feature: Use the wallet page
  In order to manage my money
  As a user
  I need to see my balance, and open each tab of the wallet page

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
      | student2 | Student   | Two      | student2@example.com |
    And the following "categories" exist:
      | name    | category | idnumber |
      | Physics | 0        | PHY      |
    And the following config values are set as admin:
      | currency     | EGP | enrol_wallet |
      | refundpolicy |     | enrol_wallet |
    And the following "enrol_wallet > balances" exist:
      | user     | balance | nonrefundable | category idnumber |
      | student1 | 100     | 30            |                   |
      | student1 | 40      | 0             | PHY               |
      | student2 | 15      | 0             |                   |

  Scenario: The balance with its details
    When I log in as "student1"
    And I am on the "enrol_wallet > Wallet" page
    Then I should see "140.00 EGP" in the "#linkbalance" "css_element"
    And I should see "70.00" in the "#linkbalance" "css_element"
    And I should see "30.00" in the "#linkbalance" "css_element"
    And I should see "Physics: 40.00" in the "#linkbalance" "css_element"
    And I should not see "Refund Policy" in the "#linkbalance" "css_element"
    # The transactions of the user only.
    And I should see "+40.00 EGP" in the ".enrol-wallet-page" "css_element"
    And I should not see "15.00"

  Scenario: The transfer button is there only if transfers are enabled
    Given I log in as "student1"
    And I am on the "enrol_wallet > Wallet" page
    And "Transfer" "link" should not exist in the "#linkbalance" "css_element"
    When the following config values are set as admin:
      | transfer_enabled | 1 | enrol_wallet |
    And I am on the "enrol_wallet > Wallet" page
    And I click on "Transfer" "link" in the "#linkbalance" "css_element"
    Then I should see "Email address"

  Scenario: The tabs are links without scripts
    Given the following config values are set as admin:
      | referral_enabled | 1  | enrol_wallet |
      | referral_amount  | 50 | enrol_wallet |
    When I log in as "student1"
    And I am on the "enrol_wallet > Wallet" page
    And I click on "Offers" "link" in the ".enrol-wallet-page .nav-tabs" "css_element"
    Then I should see "Invite a friend, and each of you gets 50.00 EGP"
    And I follow "Invite friends"
    And I should see "Your invitation link"
    And I am on the "enrol_wallet > Wallet" page
    And I click on "Referral" "link" in the ".enrol-wallet-page .nav-tabs" "css_element"
    And I should see "Your invitation link"
    And "Manage" "link" should not exist in the ".enrol-wallet-page .nav-tabs" "css_element"

  @javascript
  Scenario: The tabs open without a new page
    Given the following config values are set as admin:
      | referral_enabled | 1  | enrol_wallet |
      | referral_amount  | 50 | enrol_wallet |
    And I log in as "student1"
    And I am on the "enrol_wallet > Wallet" page
    When I start watching to see if a new page loads
    And I click on "Referral" "link" in the ".enrol-wallet-page .nav-tabs" "css_element"
    Then I should see "Your invitation link"
    And I should not see "Your latest transactions"
    # The scripts of the tab work.
    And I press "Copy the link"
    And I should see "The link is copied."
    And I click on "Transactions" "link" in the ".enrol-wallet-page .nav-tabs" "css_element"
    And I should not see "Your invitation link"
    And I should see "More transaction details"
    And I should see "Physics" in the "reportbuilder-table" "table"
    And I click on "Offers" "link" in the ".enrol-wallet-page .nav-tabs" "css_element"
    And I should see "Invite a friend, and each of you gets"
    And I click on "Overview" "link" in the ".enrol-wallet-page .nav-tabs" "css_element"
    And I should see "Your latest transactions"
    And a new page should not have loaded since I started watching
    # A reload keeps the tab, and the back button opens the one before.
    And I click on "Referral" "link" in the ".enrol-wallet-page .nav-tabs" "css_element"
    And I reload the page
    And I should see "Your invitation link"
    And I press the "back" button in the browser
    And I should see "Your latest transactions"

  @javascript
  Scenario: Top up with a coupon after opening the tab without a new page
    Given the following "enrol_wallet > coupons" exist:
      | code     | type  | value |
      | TOPUP50X | fixed | 50    |
    And I log in as "student1"
    And I am on the "enrol_wallet > Wallet" page
    And I click on "Offers" "link" in the ".enrol-wallet-page .nav-tabs" "css_element"
    When I click on "Top up" "link" in the "#linkbalance" "css_element"
    And I set the field "coupon" to "TOPUP50X"
    And I press "Apply coupon"
    Then I should see "Coupon code applied successfully"
    # Back to the wallet page.
    And I should see "190.00 EGP" in the "#linkbalance" "css_element"
    And the wallet balance of "student1" should be "190"

  @javascript
  Scenario: The refund policy is accepted before topping up
    Given the following config values are set as admin:
      | refundpolicy | Not refunded after 14 days | enrol_wallet |
    And the following "enrol_wallet > coupons" exist:
      | code     | type  | value |
      | TOPUP50X | fixed | 50    |
    And I log in as "student1"
    When I am on the "enrol_wallet > Wallet" page
    Then I should not see "Not refunded after 14 days"
    And I should not see "Apply coupon"
    And I click on "[data-wallet-action='toggle-policy']" "css_element" in the "#linktopup" "css_element"
    And I should see "Not refunded after 14 days" in the "#linktopup" "css_element"
    And I set the field "I agree to the manual refund policy." to "1"
    And I should see "Using Coupons" in the "#linktopup .accordion" "css_element"

  @javascript
  Scenario: Pay for a quick top up value
    Given the following "core_payment > payment accounts" exist:
      | name      | gateways |
      | Account 1 | paypal   |
    And the wallet top up uses the payment account "Account 1"
    And the following "enrol_wallet > discount rules" exist:
      | cond | percent | bundle | bundledesc           |
      | 200  | 20      | 200    | Enough for 4 courses |
    And I log in as "student1"
    When I am on the "enrol_wallet > Wallet" page
    Then I should see "200.00 USD" in the ".enrol-wallet-bundle" "css_element"
    And I should see "20% off" in the ".enrol-wallet-bundle" "css_element"
    And I should see "You save 40.00 USD" in the ".enrol-wallet-bundle" "css_element"
    And I should see "Enough for 4 courses" in the ".enrol-wallet-bundle" "css_element"
    And I click on "Pay 160.00 USD" "button" in the ".enrol-wallet-bundle" "css_element"
    And I should see "160" in the "region-main" "region"
    And "Yes" "button" should exist

  @javascript
  Scenario: A manager finds a user without a new page and opens each action
    Given I log in as "admin"
    And I am on the "enrol_wallet > Wallet" page
    When I start watching to see if a new page loads
    And I click on "Manage" "link" in the ".enrol-wallet-page .nav-tabs" "css_element"
    And I set the field "User" to "Student Two"
    And I press "Show balance"
    Then I should see "15.00 EGP" in the "[data-region='tab-content']" "css_element"
    And I click on "Move balance" "link" in the "[data-region='tab-content']" "css_element"
    And I should see "Student Two" in the ".modal-dialog" "css_element"
    And I click on "Cancel" "button" in the ".modal-dialog" "css_element"
    And a new page should not have loaded since I started watching
    # The user stays after the balance is changed in a popup.
    And I click on "Credit or debit a user" "link" in the "[data-region='tab-content'] .card" "css_element"
    And I set the following fields in the "Credit or debit a wallet" "dialogue" to these values:
      | Operation | Credit |
      | Value     | 10     |
      | Reason    | Bonus  |
    And I click on "Continue" "button" in the "Credit or debit a wallet" "dialogue"
    And I click on "Confirm" "button" in the "Confirm" "dialogue"
    And I should see "is now having a balance of 25"
    And I should see "25.00 EGP" in the "[data-region='tab-content']" "css_element"
    And I click on "Wallet transactions" "link" in the "[data-region='tab-content']" "css_element"
    And I should see "Bonus"

  @javascript
  Scenario: The links of the old tabs still work
    Given I log in as "student1"
    When I visit "/enrol/wallet/wallet.php#linktransactions"
    Then I should see "More transaction details"
