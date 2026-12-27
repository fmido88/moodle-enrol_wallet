@enrol @enrol_wallet
Feature: Top up the wallet with a coupon
  In order to add credit without paying online
  As a student
  I need to use a fixed value coupon

  Scenario: Top up with a fixed value coupon
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "enrol_wallet > coupons" exist:
      | code     | type  | value |
      | TOPUP50X | fixed | 50    |
    And I log in as "student1"
    And I am on the "enrol_wallet > Wallet" page
    When I set the field "coupon" to "TOPUP50X"
    And I press "Apply coupon"
    Then I should see "Coupon code applied successfully"
    And the wallet balance of "student1" should be "50"
