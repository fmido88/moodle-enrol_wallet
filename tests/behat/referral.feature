@enrol @enrol_wallet
Feature: Invite friends with the referral program
  In order to get a gift
  As a student
  I need to share my link and see who signed up with it

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
      | student2 | Student   | Two      | student2@example.com |
      | student3 | Student   | Three    | student3@example.com |
    And the following config values are set as admin:
      | referral_enabled | 1   | enrol_wallet |
      | referral_amount  | 50  | enrol_wallet |
      | referral_max     | 5   | enrol_wallet |
      | currency         | EGP | enrol_wallet |
      | registerauth     | email |            |

  Scenario: The page has the link, how it works and the invited friends
    Given the following "enrol_wallet > referrals" exist:
      | referrer | referred | amount | released |
      | student1 | student2 | 50     | 1        |
      | student1 | student3 | 30     | 0        |
    When I log in as "student1"
    And I am on the "enrol_wallet > Referral" page
    Then I should see "Invite your friends, and each of you gets 50.00 EGP"
    And "input[value*='/login/signup.php?refcode=']" "css_element" should exist
    And I should see "They enrol in a course, and you both get 50.00 EGP in the wallet."
    And "WhatsApp" "link" should exist in the ".enrol-wallet-referral" "css_element"
    And I should see "Received on" in the "Student Two" "list_item"
    And I should see "Waiting for the first enrolment" in the "Student Three" "list_item"
    And I should see "30.00 EGP" in the "Student Three" "list_item"
    And I should see "Gifts received"
    And I should see "Invitations left"
    # The way back.
    And I click on "My Wallet" "link" in the ".breadcrumb" "css_element"
    And I should see "Your latest transactions"

  Scenario: An invited friend sees the waiting gift
    Given the following "enrol_wallet > referrals" exist:
      | referrer | referred | amount | released |
      | student1 | student2 | 50     | 0        |
    When I log in as "student2"
    And I am on the "enrol_wallet > Referral" page
    Then I should see "A gift of 50.00 EGP is waiting for you because Student One invited you."
    And I should see "No one has signed up with your link yet."

  @javascript
  Scenario: Copy the link and the code
    When I log in as "student1"
    And I am on the "enrol_wallet > Referral" page
    And I press "Copy the link"
    Then I should see "The link is copied."
    And I press "Copy the code"
    And I should see "The code is copied."

  Scenario: The administrator is told why the referrals do not work
    Given the following config values are set as admin:
      | referral_amount | 0 | enrol_wallet |
      | registerauth    |   |              |
    When I log in as "admin"
    And I am on the "enrol_wallet > Referral" page
    Then I should see "The gift amount is 0"
    And I should see "Users cannot sign up on this site"
    And I should see "There is no gift for inviting friends at the moment."
    And I should not see "How it works"

  Scenario: The referral program is off
    Given the following config values are set as admin:
      | referral_enabled | 0 | enrol_wallet |
    When I log in as "student1"
    And I am on the "enrol_wallet > Referral" page
    Then I should see "Referrals not enabled"
