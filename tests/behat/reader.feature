@theme @theme_kenda
Feature: Read pages and books in comfort
  In order to understand what I read
  As a person in a course
  I need an outline, text that suits me, my own notes and a clear way on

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

  Scenario: A guest reads without notes
    Given I log in as "admin"
    And I am on the "Biology" "enrolment methods" page
    And I click on "Enable" "link" in the "Guest access" "table_row"
    And I log out
    When I log in as "guest"
    And I am on the "Cells" "page activity" page
    Then ".kenda-reader" "css_element" should exist
    And ".kenda-notes" "css_element" should not exist
    And I am on the "film" "Activity" page
    And ".kenda-reader" "css_element" should not exist

  Scenario: The site switches the reader off
    Given the following config values are set as admin:
      | studios | quiz | theme_kenda |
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
    And ".kenda-reader-fading" "css_element" should be visible
    And the content of the page should have its own coordinates
    And I reload the page
    And ".kenda-reading-font-serif.kenda-reading-size-130.kenda-reading-lines-200" "css_element" should exist
    And ".kenda-reader-fading" "css_element" should be visible

  @javascript @accessibility
  Scenario: I take notes that only I see
    Given I am on the "Cells" "page activity" page logged in as "student1"
    When I click on "Notes" "button" in the ".kenda-reader" "css_element"
    And the notes should not cover the text
    And I set the field "Your note" to "Walls <b>hold</b> the cell"
    And I press "Keep this note"
    Then I should see "The note is saved in this browser."
    And I should see "Walls <b>hold</b> the cell" in the ".kenda-notes-list" "css_element"
    And I should see "Notes: 1" in the ".kenda-reader" "css_element"
    And the page should meet accessibility standards
    And I set the field "Your note" to "Not finished"
    And I reload the page
    And I click on "Notes: 1" "button" in the ".kenda-reader" "css_element"
    And the field "Your note" matches value "Not finished"
    And I click on "Delete the note" "button" in the ".kenda-notes-list" "css_element"
    And I should see "No notes here yet."
    And I press "Undo"
    And I should see "Walls <b>hold</b> the cell" in the ".kenda-notes-list" "css_element"
    And I log out
    And I am on the "Cells" "page activity" page logged in as "student2"
    And I click on "Notes" "button" in the ".kenda-reader" "css_element"
    And I should see "No notes here yet."
    And the field "Your note" matches value ""

  @javascript
  Scenario: I listen, and only voices of this device are used
    Given I am on the "Cells" "page activity" page logged in as "student1"
    When this device has a voice from a service only
    Then "Listen" "button" should not be visible
    And this device has a voice of its own
    And I press "Listen"
    And "Stop" "button" should be visible
    And ".kenda-reader-frame" "css_element" should be visible
    And I press "Stop"
    And "Listen" "button" should be visible
    And ".kenda-reader-frame" "css_element" should not be visible

  @javascript
  Scenario: I turn the pages of a book with the arrows if I want to
    Given I am on the "atlas" "Activity" page logged in as "student1"
    And I press the arrow key "right" on the page
    And I should see "About the heart."
    When I click on "Keyboard shortcuts" "text"
    And I click on "Use these shortcuts" "checkbox"
    And I press the arrow key "right" on the page
    Then I should see "About valves."
    And I press the arrow key "left" on the page
    And I should see "About the heart."
    And I click on "Chapters" "text" in the ".kenda-reader" "css_element"
    And I click on "2. Lungs" "link" in the ".kenda-reader" "css_element"
    And I should see "About the lungs."
