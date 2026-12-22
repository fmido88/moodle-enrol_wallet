@enrol @enrol_wallet
Feature: See the conditional discounts when topping up
  In order to choose how much to add to my wallet
  As a student
  I need to see what I receive, pay and save for each discount

  Scenario: The top up page shows a card for each discount rule
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "core_payment > payment accounts" exist:
      | name      | gateways |
      | Account 1 | paypal   |
    And the wallet top up uses the payment account "Account 1"
    And the following "enrol_wallet > discount rules" exist:
      | cond | percent |
      | 100  | 10      |
      | 200  | 25      |
    And I log in as "student1"
    When I am on the "enrol_wallet > Wallet" page
    Then I should see "10% off" in the "#linktopup" "css_element"
    And I should see "Receive 100 USD" in the "#linktopup" "css_element"
    And I should see "Pay only 90 USD" in the "#linktopup" "css_element"
    And I should see "You save 10 USD" in the "#linktopup" "css_element"
    And I should see "25% off" in the "#linktopup" "css_element"
    And I should see "Pay only 150 USD" in the "#linktopup" "css_element"
    And I should see "Best offer" in the "#linktopup" "css_element"
