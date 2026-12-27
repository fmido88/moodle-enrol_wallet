@enrol @enrol_wallet
Feature: See the wallet summary
  In order to know what was paid and what the coupons added
  As an administrator
  I need to see the money of the wallets by course and by coupon type

  Scenario: The enrolments and the coupons of the period are in the summary
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "enrol_wallet > instances" exist:
      | course shortname | cost |
      | C1               | 45   |
    And the following "enrol_wallet > coupons" exist:
      | code     | type  | value |
      | TOPUP70X | fixed | 70    |
    And I log in as "student1"
    And I am on the "enrol_wallet > Wallet" page
    And I set the field "coupon" to "TOPUP70X"
    And I press "Apply coupon"
    And I am on "Course 1" course homepage
    And I press "Purchase"
    And I press "Confirm"
    And I log out
    And I log in as "admin"
    When I am on the "enrol_wallet > Summary" page
    # One table at a time.
    Then I should see "Opening balance"
    And "Course 1" "table_row" should not exist
    And I follow "Course enrolments and refunds"
    And I should see "45.00" in the "Course 1" "table_row"
    And I click on "Coupons" "link" in the "#region-main .nav-tabs" "css_element"
    And I should see "70.00" in the "Fixed value coupon" "table_row"
    And I follow "What the site owes now"
    And I should see "25.00" in the "Main balance" "table_row"
    # The way back.
    And I click on "Wallet dashboard" "link" in the ".breadcrumb" "css_element"
    And I should see "Latest transactions"
