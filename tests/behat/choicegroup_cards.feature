@mod @mod_choicegroup
Feature: Choose a group from the card layout
  In order to find my group among many
  As a student
  I need to search the cards, read a group's details and choose it from there

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Vinnie    | Student1 | student1@example.com |
      | teacher1 | Darrell   | Teacher1 | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "groups" exist:
      | name    | course | idnumber | description                 |
      | Alpha   | C1     | C1G1     | Meets on Tuesdays.          |
      | Bravo   | C1     | C1G2     | Meets on Thursdays.         |
      | Charlie | C1     | C1G3     | Meets on Saturday mornings. |
    And the following "activities" exist:
      | activity    | name           | intro                      | course | idnumber     |
      | choicegroup | Group choice 1 | Group choice 1 for testing | C1     | choicegroup1 |
    And I am on the "Group choice 1" "choicegroup activity editing" page logged in as teacher1
    And I set the following fields to these values:
      | Show the groups as | Cards with search and filters |
      | Search by name     | Always                        |
    And I set the field "availablegroups" to "Alpha"
    And I press "Add"
    And I set the field "availablegroups" to "Bravo"
    And I press "Add"
    And I set the field "availablegroups" to "Charlie"
    And I press "Add"
    And I press "Save and return to course"
    And I log out

  @javascript
  Scenario: Search the cards, open the details and choose the group from them
    Given I am on the "Group choice 1" "choicegroup activity" page logged in as student1
    And I should see "Showing 3 of 3 groups"
    When I set the field "Search by name" to "rav"
    Then I should see "1 group found"
    And I should see "Bravo" in the ".mod_choicegroup-cards" "css_element"
    And I should not see "Alpha" in the ".mod_choicegroup-cards" "css_element"
    And I click on "Clear filters" "button"
    And I should see "3 groups found"
    And I click on "Details of Charlie" "button"
    And I should see "Meets on Saturday mornings." in the "Charlie" "dialogue"
    And I click on "Choose this group" "button" in the "Charlie" "dialogue"
    And the field "Charlie" matches value "1"
    And I press "Save my choice"
    And I should see "Your choice has been saved"
    And I should see "Your selection: Charlie"

  @javascript
  Scenario: A choice made on a card replaces the previous one when updates are allowed
    Given I am on the "Group choice 1" "choicegroup activity editing" page logged in as teacher1
    And I set the field "Allow choice to be updated" to "Yes"
    And I press "Save and display"
    And I log out
    And I am on the "Group choice 1" "choicegroup activity" page logged in as student1
    And I set the field "Alpha" to "1"
    And I press "Save my choice"
    When I set the field "Bravo" to "1"
    And I press "Save my choice"
    Then I should see "Your selection: Bravo"

  @javascript
  Scenario: With several choices allowed, a chip removes a chosen group before saving
    Given I am on the "Group choice 1" "choicegroup activity editing" page logged in as teacher1
    And I set the field "Allow enrollment to multiple groups" to "1"
    And I press "Save and display"
    And I log out
    And I am on the "Group choice 1" "choicegroup activity" page logged in as student1
    And I set the field "Alpha" to "1"
    And I set the field "Bravo" to "1"
    And I should see "2 selected"
    When I click on "Remove Alpha from the selection" "button"
    Then I should see "1 selected"
    And the field "Alpha" matches value "0"
    And I press "Save my choice"
    And I should see "Your selection: Bravo"

  @javascript
  Scenario: Enter in the search box searches and does not save the card already picked
    Given I am on the "Group choice 1" "choicegroup activity" page logged in as student1
    And I set the field "Alpha" to "1"
    When I set the field "Search by name" to "rav"
    And I press the enter key
    Then I should see "1 group found"
    And I should not see "Your choice has been saved"
    And I should not see "Your selection"

  @javascript
  Scenario: The keyboard focus stays in the save bar when a chip is removed
    Given I am on the "Group choice 1" "choicegroup activity editing" page logged in as teacher1
    And I set the field "Allow enrollment to multiple groups" to "1"
    And I press "Save and display"
    And I log out
    And I am on the "Group choice 1" "choicegroup activity" page logged in as student1
    And I set the field "Alpha" to "1"
    And I set the field "Bravo" to "1"
    And I should see "2 selected"
    When I click on "Remove Alpha from the selection" "button"
    Then I should see "1 selected"
    And the focused element is "Remove Bravo from the selection" "button"

  @javascript
  Scenario: Load more after a search that failed asks the search again
    Given the following "activities" exist:
      | activity    | name           | course | idnumber     | groups         | selectionlayout | searchmode | cardsperpage |
      | choicegroup | Group choice 2 | C1     | choicegroup2 | C1G1,C1G2,C1G3 | 1               | 1          | 1            |
    And I am on the "Group choice 2" "choicegroup activity" page logged in as student1
    And I press "Load more"
    And I should see "Showing 2 of 3 groups"
    And the choicegroup card search for "r" fails
    And I should see "Showing 2 of 3 groups"
    When I press "Load more"
    Then I should see "Showing 1 of 2 groups"
    And I should see "Bravo" in the ".mod_choicegroup-cards" "css_element"
    And I should not see "Alpha" in the ".mod_choicegroup-cards" "css_element"
    And I press "Load more"
    And I should see "Showing 2 of 2 groups"
    And I should see "Charlie" in the ".mod_choicegroup-cards" "css_element"
