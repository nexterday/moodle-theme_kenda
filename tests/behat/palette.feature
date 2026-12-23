@theme @theme_kenda
Feature: Search from anywhere with the Kenda navigation
  In order to get somewhere without looking for the way
  As a person with one or more roles
  I need a search that finds pages, courses and activities

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | student1 | Sam       | Student  |
      | both1    | Bo        | Both     |
    And the following "courses" exist:
      | fullname  | shortname |
      | Biology   | BIO       |
      | Chemistry | CHE       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | student1 | BIO    | student        |
      | both1    | BIO    | editingteacher |
      | both1    | CHE    | student        |
    And the following "activities" exist:
      | activity | name         | course | idnumber | visible |
      | page     | Reading      | BIO    | reading  | 1       |
      | page     | Heart lab    | BIO    | heart    | 1       |
      | page     | Heart secret | BIO    | secret   | 0       |
    And the following config values are set as admin:
      | theme | kenda |

  @javascript
  Scenario: A student goes to another activity with the search
    Given I am on the "reading" "Activity" page logged in as "student1"
    When I click on "Search" "button" in the "#usernavigation" "css_element"
    And I set the field "Search for a page, a course or an activity" to "heart"
    And I should see "Heart lab" in the "#kenda-palette-list" "css_element"
    And I should not see "Heart secret"
    And I should see "Results: 1" in the "#kenda-panel-palette" "css_element"
    And I press the enter key
    Then I should see "Heart lab" in the "page-header" "region"

  @javascript
  Scenario: The search has the entries of the navigation, tabs and buttons
    Given I am on the "reading" "Activity" page logged in as "both1"
    When I click on "Search" "button" in the "#usernavigation" "css_element"
    And I should see "Dashboard" in the "#kenda-palette-list" "css_element"
    And I set the field "Search for a page, a course or an activity" to "heart sec"
    And I should see "Heart secret" in the "#kenda-palette-list" "css_element"
    And I set the field "Search for a page, a course or an activity" to "settings"
    And I should see "On this page" in the "#kenda-palette-list" "css_element"
    And I set the field "Search for a page, a course or an activity" to "teaching"
    And I press the enter key
    Then ".kenda-rail [value=teaching][aria-current]" "css_element" should exist

  @javascript
  Scenario: The search says when there is nothing, and closes again
    Given I log in as "student1"
    When I click on "Search" "button" in the "#usernavigation" "css_element"
    And I set the field "Search for a page, a course or an activity" to "xyzzy"
    Then I should see "Nothing found. Try another word."
    And I press the escape key
    And I should not see "Nothing found. Try another word."

  @javascript
  Scenario: An administrator finds a setting
    Given I log in as "admin"
    When I click on "Search" "button" in the "#usernavigation" "css_element"
    And I set the field "Search for a page, a course or an activity" to "manage authentication"
    And I click on "[role=option]" "css_element" in the "[data-region=kenda-palette-found]" "css_element"
    Then I should see "Manage authentication" in the "region-main" "region"

  @javascript
  Scenario: The search works in the focus view and on a small screen
    Given I change window size to "mobile"
    And I am on the "reading" "Activity" page logged in as "student1"
    And I click on "Focus view" "button"
    When I click on "Search" "button" in the ".kenda-stage-bar" "css_element"
    And I set the field "Search for a page, a course or an activity" to "biology"
    And I click on "[role=option]" "css_element" in the "[data-region=kenda-palette-found]" "css_element"
    Then I should see "Heart lab" in the "region-main" "region"

  @javascript @accessibility
  Scenario: The search can be used by everybody
    Given I am on the "reading" "Activity" page logged in as "student1"
    When I click on "Search" "button" in the "#usernavigation" "css_element"
    And I set the field "Search for a page, a course or an activity" to "heart"
    And I should see "Results: 1" in the "#kenda-panel-palette" "css_element"
    Then the "#kenda-panel-palette" "css_element" should meet accessibility standards
