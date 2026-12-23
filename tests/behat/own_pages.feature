@theme @theme_kenda
Feature: The home page of the site and the sign-in page
  In order to know where I am and how to get in
  As a visitor
  I need the name of the site, its courses and one clear way in

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname | summary             |
      | Biology  | BIO       | Cells and plants    |
      | History  | HIS       | Cities and markets  |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | BIO    | student |
    And the following config values are set as admin:
      | theme             | kenda |
      | frontpage         | 6     |
      | enablemyhome      | 1     |
      | forcelogin        | 0     |
      | frontpageloggedin | 6     |

  @javascript @accessibility
  Scenario: A visitor goes from the home page to the sign-in page and gets in
    Given I am on site homepage
    And I should see "Cells and plants"
    And the page should meet accessibility standards
    When I click on "Log in" "link" in the ".kenda-front-start" "css_element"
    Then ".kenda-door-panel" "css_element" should be visible
    And the page should meet accessibility standards
    And I set the field "Username" to "student1"
    And I set the field "Password" to "wrong"
    And I press "Log in"
    And "#loginerrormessage" "css_element" should be visible
    And ".kenda-door-panel" "css_element" should be visible
    And I set the field "Username" to "student1"
    And I set the field "Password" to "student1"
    And I press "Log in"
    And I should not see "Log in" in the ".navbar" "css_element"
    And ".kenda-rail" "css_element" should be visible

  Scenario: Somebody who lost the password stays on the same kind of page
    Given I am on site homepage
    And I click on "Log in" "link" in the ".kenda-front-start" "css_element"
    When I follow "password?"
    Then ".kenda-door-panel" "css_element" should exist
    And I should see "To reset your password"

  Scenario: The site can have the pages of Boost
    Given the following config values are set as admin:
      | frontpage  | 0 | theme_kenda |
      | signinpage | 0 | theme_kenda |
    When I am on site homepage
    Then I should see "Biology"
    And ".kenda-front-start" "css_element" should not exist
    And I click on "Log in" "link" in the ".navbar" "css_element"
    And ".kenda-door-panel" "css_element" should not exist
    And the field "Username" matches value ""
