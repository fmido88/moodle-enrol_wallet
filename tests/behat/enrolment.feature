@enrol @enrol_wallet
Feature: Enrol in a course with the wallet balance
  In order to join a paid course
  As a student
  I need to pay its cost from my wallet balance

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "enrol_wallet > instances" exist:
      | course shortname | cost |
      | C1               | 50   |

  Scenario: Enrol with enough balance
    Given the following "enrol_wallet > balances" exist:
      | user     | balance |
      | student1 | 80      |
    And I log in as "student1"
    And I am on "Course 1" course homepage
    When I press "Purchase"
    And I should see "You are about to get enrolled"
    And I press "Confirm"
    Then "student1" should be enrolled in course "C1" using the wallet
    And the wallet balance of "student1" should be "30"

  Scenario: The balance is not enough
    Given the following "enrol_wallet > balances" exist:
      | user     | balance |
      | student1 | 10      |
    And I log in as "student1"
    When I am on "Course 1" course homepage
    Then I should see "You have insufficient wallet balance to enroll."
    And "Purchase" "button" should not exist
    And the wallet balance of "student1" should be "10"
