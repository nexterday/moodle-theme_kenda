@theme @theme_kenda
Feature: Take a quiz that is not an exam
  In order to know what to expect and to work quickly
  As a person in a course
  I need an overview before the start, and nothing in my way

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | tutor1   | Tam       | Tutor    |
      | student1 | Sam       | Student  |
      | student2 | Sky       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Biology  | BIO       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | tutor1   | BIO    | teacher        |
      | student1 | BIO    | student        |
      | student2 | BIO    | student        |
    And the following config values are set as admin:
      | theme | kenda |
    And the following "activities" exist:
      | activity | name  | course | idnumber | timelimit | attempts | navmethod  |
      | quiz     | Check | BIO    | check    | 1800      | 3        | free       |
      | quiz     | Steps | BIO    | steps    | 0         | 0        | sequential |
    And the following "question categories" exist:
      | contextlevel    | reference | name  |
      | Activity module | check     | Cells |
    And the following "questions" exist:
      | questioncategory | qtype       | name  | questiontext       | template    |
      | Cells            | multichoice | One   | Which one is odd?  | one_of_four |
      | Cells            | truefalse   | Two   | Cells have a wall. |             |
    And quiz "Check" contains the following questions:
      | question | page |
      | One      | 1    |
      | Two      | 2    |
    And quiz "Steps" contains the following questions:
      | question | page |
      | Two      | 1    |

  Scenario Outline: Everybody sees what to expect
    When I am on the "check" "Activity" page logged in as "<user>"
    Then I should see "What to expect"
    And I should see "30 mins" in the ".kenda-brief" "css_element"
    And I should see "0 of 3 used" in the ".kenda-brief" "css_element"
    And I should see "Grading method" in the ".kenda-brief" "css_element"
    And I should not see "Time limit: 30 mins"
    And "<button>" "button" should exist

    Examples:
      | user     | button       |
      | student1 | Attempt quiz |
      | tutor1   | Preview quiz |
      | teacher1 | Preview quiz |

  @javascript @accessibility
  Scenario: Nothing covers the questions, and the overview can be used by everybody
    Given I am on the "check" "Activity" page logged in as "student1"
    And the page should meet accessibility standards
    And I press "Attempt quiz"
    When I click on "Start attempt" "button" in the "Start attempt" "dialogue"
    Then I should see "Which one is odd?"
    And Kenda should have nothing at the bottom of the window
    And the content of the page should have its own coordinates
    And I press "Next page"
    And I should see "Cells have a wall."

  Scenario: An administrator switches the additions off
    Given the following config values are set as admin:
      | studios | assign,forum | theme_kenda |
    When I am on the "check" "Activity" page logged in as "student1"
    Then I should not see "What to expect"
    And I should see "Time limit: 30 mins"
