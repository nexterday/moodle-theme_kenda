@theme @theme_kenda
Feature: Find my way with the Kenda navigation
  In order to get to my work quickly
  As a person with one or more roles
  I need a navigation that fits what I do on the site

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | tutor1   | Tam       | Tutor    |
      | student1 | Sam       | Student  |
      | both1    | Bo        | Both     |
      | custom1  | Cat       | Custom   |
      | manager1 | Mia       | Manager  |
    And the following "roles" exist:
      | shortname | name   | archetype |
      | grader    | Grader | teacher   |
    And the following "courses" exist:
      | fullname  | shortname | enablecompletion |
      | Biology   | BIO       | 1                |
      | Chemistry | CHE       | 1                |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | tutor1   | BIO    | teacher        |
      | student1 | BIO    | student        |
      | custom1  | BIO    | grader         |
      | both1    | BIO    | editingteacher |
      | both1    | CHE    | student        |
    And the following "system role assigns" exist:
      | user     | role    |
      | manager1 | manager |
    And the following "activities" exist:
      | activity | name    | course | idnumber | completion |
      | page     | Reading | BIO    | reading  | 1          |
      | page     | Lab     | CHE    | lab      | 1          |
    And the following config values are set as admin:
      | theme | kenda |

  Scenario Outline: People are offered the spaces of their roles
    When I log in as "<user>"
    Then "Dashboard" "link" should exist in the ".kenda-rail" "css_element"
    And "Teaching" "button" <teaching> in the ".kenda-panel-body" "css_element"
    And "Admin" "button" <admin> in the ".kenda-panel-body" "css_element"

    Examples:
      | user     | teaching         | admin            |
      | teacher1 | should exist     | should not exist |
      | tutor1   | should exist     | should not exist |
      | custom1  | should exist     | should not exist |
      | both1    | should exist     | should not exist |
      | student1 | should not exist | should not exist |
      | manager1 | should not exist | should exist     |
      | admin    | should not exist | should exist     |

  Scenario: A guest gets the menu of the site and no spaces
    Given the following config values are set as admin:
      | forcelogin      | 0                       |
      | defaulthomepage | 0                       |
      | enablemyhome    | 1                       |
      | custommenuitems | Help\|/course/index.php |
    When I log in as "guest"
    And I am on site homepage
    Then "body.kenda-workspace" "css_element" should exist
    And ".kenda-spaces" "css_element" should not exist
    And "Help" "link" should exist in the ".primary-navigation" "css_element"

  Scenario: The space for administration leads to the site administration
    Given I log in as "admin"
    When I click on "Admin" "button" in the ".kenda-rail" "css_element"
    And I click on "Site administration" "link" in the ".kenda-rail" "css_element"
    Then I should see "Site administration" in the "page-header" "region"
    And I click on "Users" "link" in the ".kenda-rail" "css_element"
    And I should see "Terry Teacher"
    And I click on "Learning" "button" in the ".kenda-rail" "css_element"
    And "Users" "link" should not exist in the ".kenda-rail" "css_element"

  @javascript
  Scenario: Someone who teaches one course and studies in another changes the space
    Given I log in as "both1"
    And I click on "[data-kenda-panel=courses]" "css_element" in the ".kenda-rail" "css_element"
    And I should see "Biology" in the "#kenda-panel-courses" "css_element"
    And I should see "Chemistry" in the "#kenda-panel-courses" "css_element"
    And I press the escape key
    And I should not see "Chemistry" in the "#kenda-panel-courses" "css_element"
    When I click on "Teaching" "button" in the ".kenda-rail" "css_element"
    And ".kenda-rail [value=teaching][aria-current]" "css_element" should exist
    And I click on "[data-kenda-panel=courses]" "css_element" in the ".kenda-rail" "css_element"
    Then I should see "Biology" in the "#kenda-panel-courses" "css_element"
    And I should not see "Chemistry" in the "#kenda-panel-courses" "css_element"

  @javascript
  Scenario: A teacher who looks at the course as a student has the navigation of a student
    Given I am on the "Biology" course page logged in as "teacher1"
    And "Teaching" "button" should exist in the ".kenda-rail" "css_element"
    When I follow "Switch role to..." in the user menu
    And I press "Student"
    Then "Teaching" "button" should not exist in the ".kenda-rail" "css_element"
    And I follow "Return to my normal role" in the user menu
    And "Teaching" "button" should exist in the ".kenda-rail" "css_element"

  @javascript
  Scenario: A student looks into the course without leaving the activity
    Given I am on the "reading" "Activity" page logged in as "student1"
    When I click on "Course at a glance" "button" in the "page-header" "region"
    Then I should see "Biology" in the "#kenda-panel-peek" "css_element"
    And I should see "You are here" in the "#kenda-panel-peek" "css_element"
    And I click on "Close" "button" in the "#kenda-panel-peek" "css_element"
    And I should not see "You are here"
    And I should see "Reading" in the "page-header" "region"

  @javascript
  Scenario: On a small screen, the menu button at the top has everything
    Given the following config values are set as admin:
      | custommenuitems | Library\|/course/index.php?library=1 |
    And I change window size to "mobile"
    When I am on the "reading" "Activity" page logged in as "student1"
    Then ".kenda-rail" "css_element" should not be visible
    And Kenda should have nothing at the bottom of the window
    And I click on "[data-kenda-panel=more]" "css_element" in the ".navbar" "css_element"
    And I should see "Dashboard" in the "#kenda-panel-more" "css_element"
    And I should see "Grades" in the "#kenda-panel-more" "css_element"
    And I should see "Library" in the "#kenda-panel-more" "css_element"
    And I click on "[data-kenda-panel=courses]" "css_element" in the "#kenda-panel-more" "css_element"
    And I click on "Look into Biology" "button" in the "#kenda-panel-courses" "css_element"
    And I should see "Reading" in the "#kenda-panel-peek" "css_element"

  @javascript
  Scenario: The custom menu of the site stays in the bar at the top
    Given the following config values are set as admin:
      | custommenuitems | Library\|/course/index.php?library=1 |
    When I am on the "reading" "Activity" page logged in as "student1"
    Then I should see "Library" in the ".primary-navigation" "css_element"
    And I should not see "Dashboard" in the ".primary-navigation" "css_element"
    And I click on "More" "button" in the ".kenda-rail" "css_element"
    And I should not see "Library" in the "#kenda-panel-more" "css_element"

  @javascript @accessibility
  Scenario: The navigation can be used by everybody
    Given I am on the "reading" "Activity" page logged in as "both1"
    Then the page should meet accessibility standards
    And I click on "[data-kenda-panel=courses]" "css_element" in the ".kenda-rail" "css_element"
    And I should see "Chemistry" in the "#kenda-panel-courses" "css_element"
    And the "#kenda-panel-courses" "css_element" should meet accessibility standards
    And I press the escape key
    And I click on "Course at a glance" "button" in the "page-header" "region"
    And I should see "Reading" in the "#kenda-panel-peek" "css_element"
    And the "#kenda-panel-peek" "css_element" should meet accessibility standards
