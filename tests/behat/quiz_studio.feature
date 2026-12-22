@theme @theme_kenda
Feature: Take a quiz that is not an exam
  In order to know what to expect and to work quickly
  As a person in a course
  I need an overview before the start, and keys if I want them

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

  @javascript
  Scenario: I switch the keys on and answer with them
    Given I am on the "check" "Activity" page logged in as "student1"
    And I press "Attempt quiz"
    And I click on "Start attempt" "button" in the "Start attempt" "dialogue"
    And I press the key "2" on the page
    And answer "0" of the question should be chosen
    When I click on "Keyboard shortcuts" "text"
    And I click on "Use these shortcuts" "checkbox"
    And I press the key "2" on the page
    Then answer "2" of the question should be chosen
    And I press the key "f" on the page
    And I should see "Remove flag"
    And I press the key "n" on the page
    And I should see "Cells have a wall."
    And I press the key "1" on the page
    And the field "True" matches value "1"
    And I press the key "p" on the page
    And I should see "Which one is odd?"
    And answer "2" of the question should be chosen
    And the content of the page should have its own coordinates

  @javascript
  Scenario: A quiz without a way back has no keys to leave the page
    Given I am on the "steps" "Activity" page logged in as "student1"
    And I press "Attempt quiz"
    When I click on "Keyboard shortcuts" "text"
    And I click on "Use these shortcuts" "checkbox"
    Then I should not see "Previous page" in the ".kenda-keys" "css_element"
    And I press the key "n" on the page
    And I should see "Cells have a wall."

  @javascript @accessibility
  Scenario: The overview and the list of keys can be used by everybody
    Given I am on the "check" "Activity" page logged in as "student1"
    And the page should meet accessibility standards
    When I am on the "steps" "Activity" page
    And I press "Attempt quiz"
    And I click on "Keyboard shortcuts" "text"
    Then the page should meet accessibility standards

  Scenario: An administrator switches the additions off
    Given the following config values are set as admin:
      | studios | assign,forum | theme_kenda |
    When I am on the "check" "Activity" page logged in as "student1"
    Then I should not see "What to expect"
    And I should see "Time limit: 30 mins"
