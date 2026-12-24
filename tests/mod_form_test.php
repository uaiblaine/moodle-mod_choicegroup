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

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The settings form refuses limits nobody can meet, reads the default completion rule and names its group lists.
 *
 * @package    mod_choicegroup
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\mod_choicegroup_mod_form::class)]
final class mod_form_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var int[] The ids of the two groups offered. */
    private array $groupids = [];

    /** @var \stdClass The data the form was opened with. */
    private \stdClass $data;

    /**
     * Load the form.
     *
     * @return void
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/choicegroup/lib.php');
        require_once($CFG->dirroot . '/mod/choicegroup/mod_form.php');
        parent::setUpBeforeClass();
    }

    /**
     * Open the settings of an activity that offers two of a course's groups.
     *
     * @return \mod_choicegroup_mod_form
     */
    private function create_form(): \mod_choicegroup_mod_form {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course(['enablecompletion' => 1]);
        $this->groupids = array_map(
            fn($name) => (int)$generator->create_group(['courseid' => $this->course->id, 'name' => $name])->id,
            ['Alpha', 'Bravo']
        );
        $module = $generator->create_module('choicegroup', ['course' => $this->course->id, 'groups' => $this->groupids]);
        $PAGE->set_url('/course/modedit.php', ['update' => $module->cmid]);
        $PAGE->set_course($this->course);
        $cm = get_coursemodule_from_id('choicegroup', $module->cmid, 0, true);
        [$cm, , , $data, $cw] = get_moduleinfo_data($cm, $this->course);
        $this->data = $data;

        return new \mod_choicegroup_mod_form($data, $cw->section, $cm, $this->course);
    }

    /**
     * The errors of a submission.
     *
     * @param \mod_choicegroup_mod_form $form The form
     * @param array $values The values that differ from the stored ones
     * @return array Messages by field
     */
    private function validate(\mod_choicegroup_mod_form $form, array $values): array {
        return $form->validation($values + [
            'serializedselectedgroups' => ';' . implode(';', $this->groupids),
            'timeopen' => 0,
            'timeclose' => 0,
            'availabilityconditionsjson' => '',
        ] + (array)$this->data, []);
    }

    /**
     * A minimum above the groups offered and a negative number are refused on their own field.
     *
     * @return void
     */
    public function test_limits_nobody_can_meet_are_refused(): void {
        $form = $this->create_form();
        $multiple = ['multipleenrollmentspossible' => 1, 'minenrollments' => 0, 'maxenrollments' => 0];

        $this->assertSame([], $this->validate($form, ['minenrollments' => 2] + $multiple));
        $this->assertSame(
            ['minenrollments' => get_string('minenrollments_exceeds_groups', 'choicegroup', 2)],
            $this->validate($form, ['minenrollments' => 3] + $multiple)
        );
        // A group offered through two groupings is posted twice and is one group.
        $twice = ['serializedselectedgroups' => ';' . $this->groupids[0] . ';' . $this->groupids[0]];
        $this->assertSame(
            ['minenrollments' => get_string('minenrollments_exceeds_groups', 'choicegroup', 1)],
            $this->validate($form, ['minenrollments' => 2] + $twice + $multiple)
        );
        foreach (['minenrollments', 'maxenrollments'] as $field) {
            $this->assertSame(
                [$field => get_string('enrollmentsnegative', 'choicegroup')],
                $this->validate($form, [$field => -1] + $multiple)
            );
        }
        // With a single choice the numbers mean nothing.
        $this->assertSame([], $this->validate($form, ['multipleenrollmentspossible' => 0, 'minenrollments' => 3] + $multiple));
    }

    /**
     * The completion rule is read under the name the form gave it, with core's suffix and without.
     *
     * @return void
     */
    public function test_the_completion_rule_is_read_with_its_suffix(): void {
        $form = $this->create_form();

        foreach (['', '_choicegroup'] as $suffix) {
            $form->set_suffix($suffix);
            $this->assertTrue($form->completion_rule_enabled(['completionsubmit' . $suffix => 1]));
            $this->assertFalse($form->completion_rule_enabled([]));

            $data = (object)['completionunlocked' => 1];
            $form->data_postprocessing($data);
            $this->assertSame(0, $data->{'completionsubmit' . $suffix} ?? null);
        }
    }

    /**
     * Each of the two group lists is named by the heading above it.
     *
     * @return void
     */
    public function test_the_group_lists_have_a_name(): void {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?>' . $this->create_form()->render());
        libxml_clear_errors();

        $names = [];
        foreach (['availablegroups', 'id_selectedGroups'] as $id) {
            $label = $document->getElementById($document->getElementById($id)->getAttribute('aria-labelledby'));
            $names[] = $label ? $label->textContent : '';
        }
        $this->assertSame([get_string('available_groups', 'choicegroup'), get_string('selected_groups', 'choicegroup')], $names);
    }
}
