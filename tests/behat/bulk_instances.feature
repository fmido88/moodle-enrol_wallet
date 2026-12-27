@enrol @enrol_wallet @javascript
Feature: Bulk edit the wallet enrolment instances
  In order to manage many courses at once
  As an administrator
  I need to edit their wallet instances from one page

  Background:
    Given the following "categories" exist:
      | name       | idnumber | category |
      | Category 1 | CAT1     | 0        |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | CAT1     |

  Scenario: A disabled instance is enabled again and no second instance is added
    Given the following "enrol_wallet > instances" exist:
      | course shortname | cost | status |
      | C1               | 50   | 1      |
    And I log in as "admin"
    And I am on the "enrol_wallet > Bulk instances" page
    When I set the field "courses[]" to "Category 1: Course 1"
    And I set the field "status" to "Yes"
    And I press "submit"
    Then I should see "1 enrol instances has been updated AND 0 has been created."
    And course "C1" should have "1" wallet enrolment instances
    And the wallet enrolment of course "C1" should be "enabled" with cost "50" and name ""

  Scenario: A blank submit keeps the present values
    Given the following "enrol_wallet > instances" exist:
      | course shortname | cost | name       |
      | C1               | 70   | Paid entry |
    And the following "core_payment > payment accounts" exist:
      | name      | gateways |
      | Account 1 | paypal   |
    And the wallet enrolment of course "C1" has account "Account 1", "25" maximum users and "30" days duration
    And I log in as "admin"
    And I am on the "enrol_wallet > Bulk instances" page
    When I set the field "courses[]" to "Category 1: Course 1"
    And I press "submit"
    Then I should see "1 enrol instances has been updated AND 0 has been created."
    And course "C1" should have "1" wallet enrolment instances
    And the wallet enrolment of course "C1" should be "enabled" with cost "70" and name "Paid entry"
    And the wallet enrolment of course "C1" should have account "Account 1", "25" maximum users and "30" days duration
