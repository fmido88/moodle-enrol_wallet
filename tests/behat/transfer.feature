@enrol @enrol_wallet
Feature: Transfer wallet balance to another user
  In order to share credit
  As a student
  I need to send part of my balance to another user

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
      | student2 | Student   | Two      | student2@example.com |
    And the following config values are set as admin:
      | transfer_enabled | 1      | enrol_wallet |
      | transferpercent  | 10     | enrol_wallet |
      | transferfee_from | sender | enrol_wallet |
      | mintransfer      | 0      | enrol_wallet |
    And the following "enrol_wallet > balances" exist:
      | user     | balance |
      | student1 | 100     |
    And I log in as "student1"
    And I am on the "enrol_wallet > Transfer" page

  Scenario: Send balance, the fee is paid by the sender
    When I set the field "Email address" to "student2@example.com"
    And I set the field "Amount" to "30"
    And I press "Confirm"
    Then I should see "Transferring a net amount of 30 with a transfer fees 3 to Student Two"
    And the wallet balance of "student1" should be "67"
    And the wallet balance of "student2" should be "30"

  Scenario: Cannot send more than the balance
    When I set the field "Email address" to "student2@example.com"
    And I set the field "Amount" to "200"
    And I press "Confirm"
    Then I should see "Sorry, you have insufficient balance for this operation."
    And the wallet balance of "student1" should be "100"
    And the wallet balance of "student2" should be "0"
