@theme @theme_kenda
Feature: Moodle's AI tools for courses work next to Kenda
  In order to understand what I read
  As a person in a course
  I need to open and close the drawer with the AI tools of Moodle

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Biology  | BIO       | 1                |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | BIO    | student |
    And the following "activities" exist:
      | activity | name  | course | idnumber | content                | completion |
      | page     | Cells | BIO    | cells    | A cell is small.       | 1          |
      | page     | Atoms | BIO    | atoms    | An atom is smaller.    | 1          |
    And the following "core_ai > ai providers" exist:
      | provider          | name | enabled | apikey | orgid |
      | aiprovider_openai | Test | 1       | 123    | abc   |
    And the following config values are set as admin:
      | enabled | 1     | aiplacement_courseassist |
      | theme   | kenda |                          |

  Scenario: The AI tools of Moodle only read the page, not the navigation of Kenda
    When I am on the "cells" "Activity" page logged in as "student1"
    Then "AI features" "button" should exist
    And ".kenda-line" "css_element" should exist
    And "[role='main'] .kenda-line, [role='main'] .kenda-reader, [role='main'] .kenda-rail" "css_element" should not exist

  @javascript
  Scenario Outline: I open and close the drawer on a computer and on a phone
    Given I change viewport size to "<size>"
    And I am on the "cells" "Activity" page logged in as "student1"
    When I click on "AI features" "button"
    And I click on "Summarise" "button"
    Then I should see "Welcome to the new AI feature!" in the "#ai-drawer" "css_element"
    And "#ai-drawer" should be the top element in its corners
    And I click on "#ai-drawer-close" "css_element"
    # Moodle 5.0 fades the drawer out.
    And I wait "1" seconds
    And "#ai-drawer" "css_element" should not be visible

    Examples:
      | size     |
      | 1300x900 |
      | 390x800  |

  @javascript
  Scenario: I open and close the drawer in the focus view
    Given I am on the "cells" "Activity" page logged in as "student1"
    And I click on "Focus view" "button"
    When I click on "AI features" "button"
    And I click on "Summarise" "button"
    Then I should see "Welcome to the new AI feature!" in the "#ai-drawer" "css_element"
    And "#ai-drawer" should be the top element in its corners
    And I click on "#ai-drawer-close" "css_element"
    # Moodle 5.0 fades the drawer out.
    And I wait "1" seconds
    And "#ai-drawer" "css_element" should not be visible
