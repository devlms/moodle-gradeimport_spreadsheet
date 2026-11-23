@gradeimport @gradeimport_spreadsheet @javascript @_file_upload
Feature: Import grades from an Excel or LibreOffice file
  In order to use the grade sheet I already keep
  As a teacher
  I need to upload an .xlsx or .ods file and see its grades in the gradebook

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | student1 | Student   | 1        | student1@example.com |
      | student2 | Student   | 2        | student2@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "grade item" exists:
      | course   | C1            |
      | itemname | Manual item 1 |
      | grademax | 500           |

  Scenario Outline: Grades from a spreadsheet file reach the gradebook
    Given I am on the "Course 1" "Course" page logged in as "teacher1"
    And I navigate to "Spreadsheet file (Excel, LibreOffice)" import page in the course gradebook
    And I upload "grade/import/spreadsheet/tests/fixtures/<file>" file to "File" filemanager
    And I click on "Upload grades" "button"
    And I should see "412.5"
    And I set the field "Map from" to "Email address"
    And I set the field "Map to" to "Email address"
    And I set the field "Manual item 1" to "Manual item 1"
    When I click on "Upload grades" "button"
    Then I should see "Grade import success"
    And I click on "Continue" "button"
    And the following should exist in the "user-grades" table:
      | -1-       | -2-                  | -3-    |
      | Student 1 | student1@example.com | 412.50 |
      | Student 2 | student2@example.com | 300.25 |

    Examples:
      | file        |
      | grades.xlsx |
      | grades.ods  |

  Scenario: A file that is not a spreadsheet is refused with a clear message
    Given I am on the "Course 1" "Course" page logged in as "teacher1"
    And I navigate to "Spreadsheet file (Excel, LibreOffice)" import page in the course gradebook
    And I upload "grade/import/spreadsheet/tests/fixtures/notaspreadsheet.xlsx" file to "File" filemanager
    When I click on "Upload grades" "button"
    Then I should see "This file could not be read as an Excel (.xlsx) or LibreOffice (.ods) spreadsheet."
