@theme @theme_kenda
Feature: Courses start with what comes next
  In order to see where to go on
  As a student
  I need a course page that starts with my next step and the way through the course

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname | enablecompletion | numsections | initsections |
      | Biology  | BIO       | 1                | 2           | 1            |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | student1 | BIO    | student        |
    And the following "activities" exist:
      | activity | name          | course | section | completion |
      | page     | Look at cells | BIO    | 1       | 1          |
      | page     | Draw a cell   | BIO    | 1       | 1          |
      | page     | Heart lab     | BIO    | 2       | 1          |
    And the following config values are set as admin:
      | theme        | kenda        |             |
      | courselayout | syllabus_hub | theme_kenda |

  @javascript
  Scenario: A student follows the units of a course
    Given I am on the "BIO" "Course" page logged in as "student1"
    When I click on "Start" "link" in the ".kenda-hero" "css_element"
    And I press "Mark as done"
    And I am on "Biology" course homepage
    Then I should see "Draw a cell" in the ".kenda-hero" "css_element"
    And I should see "Look at cells" in the ".kenda-start-units" "css_element"
    And I should not see "Heart lab" in the ".kenda-start-units" "css_element"
    And I click on "Section 2" "text" in the ".kenda-start-units" "css_element"
    And I should see "Heart lab" in the ".kenda-start-units" "css_element"
    And I should see "Heart lab" in the ".course-content" "css_element"

  Scenario: A teacher chooses the layout of a course
    Given I am on the "BIO" "course editing" page logged in as "teacher1"
    When I set the field "theme_kenda_layout" to "Board"
    And I press "Save and display"
    Then I should see "Heart lab" in the ".kenda-start-board" "css_element"
    And I am on the "BIO" "course editing" page
    And the field "theme_kenda_layout" matches value "Board"
    And I set the field "theme_kenda_layout" to "Course format only"
    And I press "Save and display"
    And ".kenda-start" "css_element" should not exist

  @javascript @accessibility
  Scenario Outline: All layouts can be used by everybody
    Given the following config values are set as admin:
      | courselayout | <layout> | theme_kenda |
    When I am on the "BIO" "Course" page logged in as "student1"
    Then ".kenda-start" "css_element" should be visible
    And the ".kenda-start" "css_element" should meet accessibility standards
    And I change window size to "mobile"
    And I should see "Look at cells" in the ".kenda-hero" "css_element"

    Examples:
      | layout          |
      | syllabus_hub    |
      | cinema_playlist |
      | kanban_sprint   |
