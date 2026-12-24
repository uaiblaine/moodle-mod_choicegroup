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

use cm_info;
use context_module;
use stdClass;

/**
 * Manager of a choicegroup instance: the record, its course module and the counts the course overview shows.
 *
 * @package   mod_choicegroup
 * @copyright 2025 Luca Bösch <luca.boesch@bfh.ch>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** Module name. */
    public const MODULE = 'choicegroup';

    /** @var context_module the current context. */
    private $context;

    /** @var stdClass $course record. */
    private $course;

    /** @var \moodle_database the database instance. */
    private \moodle_database $db;

    /**
     * Class constructor.
     *
     * @param cm_info $cm course module info object
     * @param stdClass $instance activity instance object.
     */
    public function __construct(
        /** @var cm_info $cm the given course module info */
        private cm_info $cm,
        /** @var stdClass $instance activity instance object */
        private stdClass $instance
    ) {
        $this->context = context_module::instance($cm->id);
        $this->db = \core\di::get(\moodle_database::class);
        $this->course = $cm->get_course();
    }

    /**
     * Create a manager instance from an instance record.
     *
     * @param stdClass $instance an activity record
     * @return manager
     */
    public static function create_from_instance(stdClass $instance): self {
        $cm = get_coursemodule_from_instance(self::MODULE, $instance->id);
        // Ensure that $this->cm is a cm_info object.
        $cm = cm_info::create($cm);
        return new self($cm, $instance);
    }

    /**
     * Create a manager instance from a course_modules record.
     *
     * @param stdClass|cm_info $cm an activity record
     * @return manager
     */
    public static function create_from_coursemodule(stdClass|cm_info $cm): self {
        // Ensure that $this->cm is a cm_info object.
        $cm = cm_info::create($cm);
        $db = \core\di::get(\moodle_database::class);
        $instance = $db->get_record(self::MODULE, ['id' => $cm->instance], '*', MUST_EXIST);
        return new self($cm, $instance);
    }

    /**
     * Return the current context.
     *
     * @return context_module
     */
    public function get_context(): context_module {
        return $this->context;
    }

    /**
     * Return the current instance.
     *
     * @return stdClass the instance record
     */
    public function get_instance(): stdClass {
        return $this->instance;
    }

    /**
     * Return the current cm_info.
     *
     * @return cm_info the course module
     */
    public function get_coursemodule(): cm_info {
        return $this->cm;
    }

    /**
     * Check if the current user has responded in the choicegroup.
     *
     * @return bool true if the user has answered, false otherwise
     */
    public function has_answered(): bool {
        global $USER;
        $answer = \choicegroup_get_user_answer($this->instance, $USER->id);
        return !empty($answer);
    }

    /**
     * Return the count of users who can choose in this choicegroup, that the current user can see.
     *
     * @param int[] $groupids the group identifiers to filter by, empty array means no filtering
     * @return int the number of answers that the user can see
     */
    public function count_all_users(
        array $groupids = [],
    ): int {
        return count($this->get_users_who_can_choose($groupids));
    }

    /**
     * The users both numbers of the overview count: enrolled, able to choose, active ones only when onlyactive is set.
     *
     * @param int[] $groupids the group identifiers to filter by, empty array means no filtering
     * @return array user records keyed by user id; empty when the current user may not read the responses
     */
    private function get_users_who_can_choose(array $groupids): array {
        if (!has_capability('mod/choicegroup:readresponses', $this->context)) {
            return [];
        }

        $users = get_enrolled_users(
            $this->context,
            'mod/choicegroup:choose',
            0,
            'u.id',
            'u.id',
            0,
            0,
            !empty($this->instance->onlyactive)
        );
        if (!$users || empty($groupids)) {
            return $users;
        }

        // With group filtering: keep the users that are in any of the requested groups
        // or that are not in any group (group 0 semantics).
        return array_filter($users, function ($user) use ($groupids) {
            $ug = groups_get_user_groups($this->course->id, $user->id)[0] ?? [];
            return empty($ug) || array_intersect($ug, $groupids);
        });
    }

    /**
     * Return the count of users who have chosen a group in this choicegroup, that the current user can see.
     *
     * @param int[] $groupids the group identifiers to filter by, empty array means no filtering
     * @return int the number of answers that the user can see
     */
    public function count_all_users_answered(
        array $groupids = [],
    ): int {
        $users = $this->get_users_who_can_choose($groupids);
        if (!$users) {
            return 0;
        }

        // Every group's responses: the users above decide who counts, so both numbers are about the same people.
        $allresponses = choicegroup_get_response_data($this->instance, $this->cm, 0, !empty($this->instance->onlyactive));
        // Users, not memberships: with multiple enrolments (or a membership added by hand) a user sits in several
        // option groups, and the overview sets this count against a count of users.
        $respondents = [];
        foreach ($allresponses as $optionid => $userlist) {
            if ($optionid) {
                foreach ($userlist as $user) {
                    $respondents[$user->id] = true;
                }
            }
        }

        return count(array_intersect_key($respondents, $users));
    }
}
