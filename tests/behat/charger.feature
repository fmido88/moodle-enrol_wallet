@enrol @enrol_wallet @javascript
Feature: Charge the wallet of a user
  In order to give users credit
  As a manager
  I need to add credit with a reason and see it in the transactions report

  Scenario: A manager credits a user with a reason
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
      | manager1 | Manager   | One      | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |
    And I log in as "manager1"
    And I am on the "enrol_wallet > Charge" page
    When I set the following fields to these values:
      | Operation    | Credit        |
      | Value        | 100           |
      | Select users | Student One   |
      | Reason       | Welcome bonus |
    And I press "Submit"
    Then I should see "You are about to add an amount of 100"
    And I should see "Reason: Welcome bonus"
    And I press "Confirm"
    And I should see "is now having a balance of 100"
    And the wallet balance of "student1" should be "100"
    And I am on the "enrol_wallet > Transactions" page
    And I should see "charging manually by Manager One: Welcome bonus"

    # The same transaction is undone from the page of corrections.
    And I am on the "enrol_wallet > Correct" page
    And I set the field "User" to "Student One"
    And I press "Show balance"
    And I click on "Undo" "link" in the "Welcome bonus" "table_row"
    And I should see "100.00 will be taken from this balance"
    And I set the field "Reason" to "Wrong student"
    And I click on "Confirm" "button" in the "Undo a transaction or clear a debt" "dialogue"
    And I should see "is undone"
    And I should see "Undone" in the "Welcome bonus" "table_row"
    And the wallet balance of "student1" should be "0"

  Scenario: A manager credits a user in a popup and undoes it from the report
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
      | manager1 | Manager   | One      | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |
    And I log in as "manager1"
    And I am on the "enrol_wallet > Dashboard" page
    When I click on "Credit or debit a user" "link" in the "region-main" "region"
    And I set the following fields in the "Credit or debit a wallet" "dialogue" to these values:
      | Operation    | Credit        |
      | Value        | 100           |
      | Select users | Student One   |
      | Reason       | Welcome bonus |
    And I click on "Show balance" "button" in the "Credit or debit a wallet" "dialogue"
    And I should see "Main balance" in the "Credit or debit a wallet" "dialogue"
    And I click on "Continue" "button" in the "Credit or debit a wallet" "dialogue"
    Then I should see "You are about to add an amount of 100"
    And the wallet balance of "student1" should be "0"
    And I click on "Confirm" "button" in the "Confirm" "dialogue"
    And I should see "is now having a balance of 100"
    And the wallet balance of "student1" should be "100"

    And I am on the "enrol_wallet > Transactions" page
    And I open the action menu in "Welcome bonus" "table_row"
    And I choose "Undo" in the open action menu
    And I should see "100.00 will be taken from this balance"
    And I set the field "Reason" to "Wrong student"
    And I click on "Confirm" "button" in the "Undo a transaction or clear a debt" "dialogue"
    And I should see "is undone"
    And the wallet balance of "student1" should be "0"

  Scenario: The wallet page has a tab for the managers
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And I log in as "admin"
    And I am on the "enrol_wallet > Wallet" page
    When I click on "Manage" "link" in the ".enrol-wallet-page .nav-tabs" "css_element"
    And I set the field "User" to "Student One"
    And I press "Show balance"
    Then "Credit or debit a user" "link" should exist in the ".enrol-wallet-page" "css_element"
    And I follow "Open the wallet dashboard"
    And I should see "Latest transactions"
