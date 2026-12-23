@theme @theme_kenda
Feature: Work with a tool in the focus view
  In order to have room for my work
  As a person in a course
  I need the navigation to step aside, without losing anything

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | tutor1   | Tam       | Tutor    |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Biology  | BIO       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | tutor1   | BIO    | teacher        |
      | student1 | BIO    | student        |
    And the following "activities" exist:
      | activity | name       | course | idnumber | toolurl                                 |
      | lti      | Simulation | BIO    | tool     | /mod/lti/tests/fixtures/tool_provider.php |
      | page     | Reading    | BIO    | reading  |                                         |
      | book     | Handbook   | BIO    | book     |                                         |
    And the following "mod_book > chapters" exist:
      | book     | title | content |
      | Handbook | Cells | Text    |
    And the following config values are set as admin:
      | theme | kenda |

  @javascript
  Scenario Outline: A tool is not loaded again when I open and leave the focus view
    When I am on the "tool" "Activity" page logged in as "<user>"
    Then "body.kenda-stage" "css_element" should not exist
    And I mark the content of the "#contentframe" frame
    And I click on "Focus view" "button"
    And "body.kenda-stage" "css_element" should exist
    And I should see "Simulation" in the ".kenda-stage-bar" "css_element"
    And ".kenda-rail" "css_element" should not be visible
    And "#page-header" "css_element" should not be visible
    And the content of the page should have its own coordinates
    And I click on "Leave focus view" "button"
    And "body.kenda-stage" "css_element" should not exist
    And ".kenda-rail" "css_element" should be visible
    And the content of the page should have its own coordinates
    And the "#contentframe" frame should not have been loaded again

    Examples:
      | user     |
      | student1 |
      | tutor1   |
      | teacher1 |

  @javascript
  Scenario: The focus view never opens by itself
    Given I am on the "tool" "Activity" page logged in as "student1"
    And I click on "Focus view" "button"
    When I reload the page
    Then ".kenda-rail" "css_element" should be visible
    And "body.kenda-stage" "css_element" should not exist

  @javascript
  Scenario: I look at the course from the focus view and go back to it
    Given I am on the "reading" "Activity" page logged in as "student1"
    And ".kenda-stage-bar" "css_element" should not be visible
    When I click on "Focus view" "button"
    And I click on "Course at a glance" "button" in the ".kenda-stage-bar" "css_element"
    Then I should see "You are here" in the "#kenda-panel-peek" "css_element"
    And I press the escape key
    And I click on "BIO" "link" in the ".kenda-stage-bar" "css_element"
    And I should see "Handbook" in the "region-main" "region"
    And ".kenda-rail" "css_element" should be visible

  @javascript
  Scenario: Navigation that an activity adds as a block stays within reach
    Given I am on the "book" "Activity" page logged in as "student1"
    When I click on "Focus view" "button"
    Then "body.kenda-stage" "css_element" should exist
    And I should see "Cells" in the "#theme_boost-drawers-blocks" "css_element"

  @javascript
  Scenario: A teacher who edits keeps the tools for editing
    Given I am on the "Biology" course page logged in as "teacher1"
    And I turn editing mode on
    When I am on the "tool" "Activity" page
    Then ".kenda-rail" "css_element" should be visible
    And "Focus view" "button" should not exist

  @javascript
  Scenario: The focus view on a small screen
    Given I change window size to "mobile"
    And I am on the "tool" "Activity" page logged in as "student1"
    When I click on "Focus view" "button"
    Then ".kenda-stage-bar" "css_element" should be visible
    And Kenda should have nothing at the bottom of the window
    And I click on "Leave focus view" "button"
    And ".kenda-stage-bar" "css_element" should not be visible

  Scenario: An administrator switches the focus view off for an activity
    Given I log in as "admin"
    And I visit "/admin/themeselector.php"
    And I click on "Edit theme settings 'Kenda'" "link" in the "#theme-card-kenda" "css_element"
    When I set the field "External tool" to "Off"
    And I press "Save changes"
    Then the field "External tool" matches value "Off"
    And I am on the "tool" "Activity" page
    And "Focus view" "button" should not exist
    And I am on the "reading" "Activity" page
    And "Focus view" "button" should exist

  @javascript @accessibility
  Scenario: The focus view can be used by everybody
    Given I am on the "reading" "Activity" page logged in as "student1"
    When I click on "Focus view" "button"
    Then the focused element is "Leave focus view" "button"
    And the page should meet accessibility standards
    And I press the enter key
    And the focused element is "Focus view" "button"
    And the page should meet accessibility standards
