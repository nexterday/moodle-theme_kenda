@theme @theme_kenda
Feature: Read pages and books in comfort
  In order to understand what I read
  As a person in a course
  I need an outline, text that suits me and a clear way on

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | tutor1   | Tam       | Tutor    |
      | mentor1  | Mel       | Mentor   |
      | manager1 | Max       | Manager  |
      | mixed1   | Mia       | Mixed    |
      | student1 | Sam       | Student  |
      | student2 | Sky       | Student  |
    And the following "courses" exist:
      | fullname  | shortname |
      | Biology   | BIO       |
      | Chemistry | CHE       |
    And the following "roles" exist:
      | shortname | name   | archetype |
      | mentor    | Mentor | teacher   |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | tutor1   | BIO    | teacher        |
      | mentor1  | BIO    | mentor         |
      | mixed1   | BIO    | student        |
      | mixed1   | CHE    | editingteacher |
      | student1 | BIO    | student        |
      | student2 | BIO    | student        |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |
    And the following config values are set as admin:
      | theme | kenda |
    And the following "activities" exist:
      | activity | name  | course | idnumber | numbering | externalurl         | display |
      | book     | Atlas | BIO    | atlas    | 1         |                     |         |
      | url      | Film  | BIO    | film     |           | https://example.com | 1       |
    And a page to read "Cells" exists in course "BIO"
    And the following "mod_book > chapters" exist:
      | book  | title  | content          | pagenum | subchapter | hidden |
      | Atlas | Heart  | About the heart. | 1       | 0          | 0      |
      | Atlas | Valves | About valves.    | 2       | 1          | 0      |
      | Atlas | Draft  | Not ready.       | 3       | 0          | 1      |
      | Atlas | Lungs  | About the lungs. | 4       | 0          | 0      |

  Scenario Outline: Everybody finds the way through a book
    When I am on the "atlas" "Activity" page logged in as "<user>"
    Then I should see "Chapter 1 of <count>" in the ".kenda-chapter-end" "css_element"
    And I follow "Continue with 1.1. Valves"
    And I should see "About valves."
    And I follow "Continue with <next>"
    And I should see "<text>"
    And "Draft" "link" <draft> exist in the ".kenda-reader" "css_element"

    Examples:
      | user     | count | next     | text             | draft      |
      | student1 | 3     | 2. Lungs | About the lungs. | should not |
      | mixed1   | 3     | 2. Lungs | About the lungs. | should not |
      | tutor1   | 4     | x. Draft | Not ready.       | should     |
      | mentor1  | 4     | x. Draft | Not ready.       | should     |
      | teacher1 | 4     | x. Draft | Not ready.       | should     |
      | manager1 | 4     | x. Draft | Not ready.       | should     |

  Scenario: The last chapter leads back to the course
    Given I am on the "atlas" "Activity" page logged in as "student1"
    When I click on "2. Lungs" "link" in the ".kenda-reader" "css_element"
    Then I should see "This was the last chapter"
    And I follow "Back to the course"
    And I should see "Biology" in the "page-header" "region"

  Scenario: A teacher who switches to the role of a student does not see hidden chapters
    Given I am on the "Biology" "course" page logged in as "teacher1"
    When I follow "Switch role to..." in the user menu
    And I press "Student"
    And I am on the "atlas" "Activity" page
    Then I should see "Chapter 1 of 3"

  Scenario: A guest reads with the outline
    Given I log in as "admin"
    And I am on the "Biology" "enrolment methods" page
    And I click on "Enable" "link" in the "Guest access" "table_row"
    And I log out
    When I log in as "guest"
    And I am on the "Cells" "page activity" page
    Then ".kenda-reader" "css_element" should exist
    And I am on the "film" "Activity" page
    And ".kenda-reader" "css_element" should not exist

  Scenario: The site switches the reader off
    Given the following config values are set as admin:
      | studio_reader | 0 | theme_kenda |
    When I am on the "atlas" "Activity" page logged in as "student1"
    Then ".kenda-reader" "css_element" should not exist
    And ".kenda-chapter-end" "css_element" should not exist
    And I should see "About the heart."

  @javascript @accessibility
  Scenario: I use the outline and choose how the text looks
    Given I am on the "Cells" "page activity" page logged in as "student1"
    And I should see "About 3 minutes" in the ".kenda-reader" "css_element"
    When I click on "On this page" "text" in the ".kenda-reader" "css_element"
    And I click on "Walls" "link" in the ".kenda-reader" "css_element"
    Then the heading "Walls" should be right below the reader
    And "Walls" "link" should not be visible
    And I click on "Text" "text" in the ".kenda-reader" "css_element"
    And the page should meet accessibility standards
    And I click on "Clear and wide" "radio"
    And the font "Atkinson Hyperlegible Next" should be loaded
    And I click on "Like in a book" "radio"
    And I click on "130%" "radio"
    And I click on "Most" "radio"
    And I click on "One paragraph at a time" "checkbox"
    And ".kenda-reader-frame" "css_element" should be visible
    And the content of the page should have its own coordinates
    And I reload the page
    And ".kenda-reading-font-serif.kenda-reading-size-130.kenda-reading-lines-200" "css_element" should exist
    And ".kenda-reader-frame" "css_element" should be visible

  @javascript @accessibility
  Scenario: I save the notes that I took with an earlier version
    Given I am on the "Cells" "page activity" page logged in as "student1"
    And I should not see "Your notes in this browser"
    And "Save as a file" "button" should not be visible
    And this browser has the note "Walls hold the cell" of "student1" from an earlier version
    When I am on the "film" "Activity" page
    Then "Save as a file" "button" should be visible
    And "Delete the notes" "button" should not be visible
    And the "[data-region=kenda-old-notes]" "css_element" should meet accessibility standards
    And I press "Save as a file"
    And I press "Delete the notes"
    And I should see "Notes that are deleted from this browser: 1." in the ".modal-dialog" "css_element"
    And I click on "Delete" "button" in the ".modal-dialog" "css_element"
    And "Save as a file" "button" should not be visible
    And I reload the page
    And "Save as a file" "button" should not be visible

  @javascript
  Scenario: Nobody gets the notes of somebody else
    Given I am on the "Cells" "page activity" page logged in as "student1"
    And this browser has the note "Walls hold the cell" of "student1" from an earlier version
    When I am on the "Cells" "page activity" page logged in as "student2"
    Then "Save as a file" "button" should not be visible
    And I am on the "Cells" "page activity" page logged in as "student1"
    And "Save as a file" "button" should be visible
