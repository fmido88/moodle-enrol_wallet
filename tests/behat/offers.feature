@enrol @enrol_wallet
Feature: See the courses with offers
  In order to pay less for courses
  As a student
  I need to see the courses with discounts on the offers page

  Scenario: A course with a time offer is listed with its discount
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "enrol_wallet > instances" exist:
      | course shortname | cost |
      | C1               | 100  |
    And the wallet enrolment of course "C1" has a time offer of "25" percent
    And I log in as "student1"
    When I am on the "enrol_wallet > Offers" page
    Then I should see "Available courses with discounts"
    And I should see "Course 1"
    And I should see "Up to 25% off"
    And I should see "25% DISCOUNT"
