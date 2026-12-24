<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_choicegroup;

use PHPUnit\Framework\Attributes\CoversFunction;

/**
 * A site that comes from upstream, above the fork's first steps, gets the columns of the selection page.
 *
 * @package    mod_choicegroup
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversFunction('xmldb_choicegroup_upgrade')]
#[CoversFunction('choicegroup_add_selection_page_fields')]
final class upgrade_test extends \advanced_testcase {
    /** @var string[] The fork's columns, none of which upstream has. */
    private const COLUMNS = [
        'selectionlayout', 'cardsperpage', 'searchmode', 'filterfreeseats', 'filtergrouping', 'picturecard', 'picturemodal',
        'modaldescription', 'modalseats', 'modalmembers', 'cardfields',
    ];

    /**
     * Load the upgrade steps.
     *
     * @return void
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/choicegroup/db/upgrade.php');
        parent::setUpBeforeClass();
    }

    /**
     * From upstream 1.54 and 1.55 the table ends up with the columns install.xml declares.
     *
     * @return void
     */
    public function test_a_site_from_upstream_gets_the_columns(): void {
        global $DB;

        $this->resetAfterTest();
        // MySQL commits a schema change at once, so the test cannot count on the rollback.
        $this->preventResetByRollback();
        $dbman = $DB->get_manager();
        $table = new \xmldb_table('choicegroup');
        $file = new \xmldb_file(__DIR__ . '/../db/install.xml');
        $file->loadXMLStructure();
        $declared = $file->getStructure()->getTable('choicegroup');
        $before = $DB->get_columns('choicegroup', false);

        try {
            foreach ([2026111003, 2026120400] as $upstream) {
                foreach (self::COLUMNS as $name) {
                    $dbman->drop_field($table, new \xmldb_field($name));
                    $this->assertFalse($dbman->field_exists($table, $name));
                }
                set_config('version', $upstream, 'mod_choicegroup');

                $this->assertTrue(xmldb_choicegroup_upgrade($upstream));

                $after = $DB->get_columns('choicegroup', false);
                foreach (self::COLUMNS as $name) {
                    $this->assertArrayHasKey($name, $after, "From $upstream");
                    foreach (['meta_type', 'not_null', 'has_default', 'default_value'] as $property) {
                        $this->assertEquals($before[$name]->$property, $after[$name]->$property, "$name $property");
                    }
                }
            }
        } finally {
            foreach (self::COLUMNS as $name) {
                if (!$dbman->field_exists($table, $name)) {
                    $dbman->add_field($table, $declared->getField($name));
                }
            }
        }
    }
}
