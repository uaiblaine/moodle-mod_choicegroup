# Changelog

All notable changes of this fork are documented in this file. Upstream
([ndunand/moodle-mod_choicegroup](https://github.com/ndunand/moodle-mod_choicegroup)) keeps no
changelog; its history is in its git log.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## Unreleased

Fork of upstream `master` at db93774 (version 2026062401, release 1.53-dev), merged with upstream
release 1.54 (545204a, version 2026111003) on 2026-12-03 and with upstream `master` at c1a44df
(version 2026120400, release 1.55) on 2026-12-08.

### Added

- `choicegroup_reset_request_cache()` and `choicegroup_require_choice_editable()`, upstream's
  names from release 1.54, so upstream's code and tests run on the fork unchanged. The first
  purges the fork's request cache. The second refuses the dates with upstream's error codes and
  then applies the fork's rules, so it also refuses a user who is not enrolled with
  `mod/choicegroup:choose`. Every refusal carries the caller's link.
- Moodle 5.3 support: `MOODLE_503_STABLE` branch, `$plugin->supported = [503, 503]`,
  `$plugin->requires = 2026100500`.
- CI through the moodle-an-hochschulen reusable workflow (`uaiblaine/moodle-workflows`), one job
  for 5.3 with the full PHP x database matrix.
- `LICENSE` and `COPYING.txt` (GNU GPL v3), `.gitattributes` release hygiene, `phpcs.xml`.
- `tests/marketplace_readiness_test.php` (plugins directory rules).
- PHPUnit tests for the choice rules, web services, backup and restore, events, renderer and
  privacy compliance.
- `lang/pt_br` (kept out of the release zip).
- README section on the data the plugin keeps, its capabilities, settings and Moodle App support.
- A card layout of the selection page (*Selection page* settings, the default for new activities):
  clickable cards with the native group picture and the seats, search by name, filters by the group
  custom fields the activity picks, an "only groups with free seats" filter, sorting, "Load more"
  and a details dialogue that can choose the group. Search, filters and paging run on the server
  through the new `mod_choicegroup_get_cards` web service. Existing activities keep the table.
- Card layout, second round: on a phone the filters fold behind a "Filters" button that counts the
  active ones; with several choices the save bar lists the chosen groups as chips that remove them
  and counts against the maximum; an optional filter by grouping (*Offer a filter by grouping*);
  singular strings for one group found and one member.

### Changed

- Version 2026122400: one upgrade step adds the columns of the selection page that are missing. A site that
  replaced upstream 1.54 or 1.55 with this fork already stood above the fork's own steps and never got them.
- *Allow choice to be updated* no longer lets a student leave a group whose membership another component
  manages (a cohort sync, for example): the page and the Moodle App say so, and a save that would leave it is
  refused. The component would add the student again, who then held two groups of a single choice. Deleting
  responses keeps such a membership and tells the teacher how many were kept.
- With limited answers, every membership of a group takes a seat wherever seats are counted (the cards, the
  table, the web service and the save), a suspended member's too. With "Filter out response data..." on, the
  page could offer a seat that the save then refused.
- In a course that uses separate groups, a student without *Access all groups* reads in the cards' details and
  in the table only the names of the people they share a group with, and those of their own groups. The counts
  stay.
- The course overview counts the same people in both numbers: enrolled, able to choose, active ones only when
  the activity asks for that, and in the groups the viewer may see. Whoever reads the responses gets the total.
- Version 2026120400: upstream release 1.55 merged (ndunand#295, issue #294). Its upgrade step adds
  `minenrollments` when it is missing, which happens on a site upgraded from 1.53 (2026062400),
  because that version already stands above the 2026060401 step that adds the field. The step
  runs after the fork's own 2026110301 and 2026110302 steps; `$plugin->release` is
  `1.55+uai.1 for Moodle 5.3`.
- Version 2026120300: upstream release 1.54 merged. Its access fixes (an option of another
  activity, deleting memberships outside the activity's groups, the per-instance caches, "Allow
  choice to be updated" enforced on the server, the closing date in the web services' error) were
  already in the fork, through `choicegroup_save_user_choices()` and the request cache, so the
  fork's code was kept. Taken from upstream: the test generator's `groups` field (group ids or
  idnumbers with an optional `:<limit>`), its web service tests (`tests/external_test.php`) and
  its Behat feature on responses, the integer intro format of the Moodle App handler, and its
  comment layout. Not taken: the all-or-nothing refusal of a teacher's deletion that names a
  membership outside the activity (the fork skips such ids and still respects separate groups).
- Version 2026110302 (eleven `choicegroup` columns for the selection page settings).
- The submit web service refuses a change of choice with `updatenotallowed` (it threw
  `missingrequiredcapability`).
- Group choice strings in sentence case.
- The upgrade step 2012042500 is its own block with its own savepoint (it was nested in
  2013070900 without one).
- JavaScript validation messages use `core/notification` instead of `alert()`.
- The mobile templates load the view web service from an `ion-text` element, which the template
  linter accepts.
- The table layout, the responses report, the download buttons and the enrolment conditions box
  render from Mustache templates (`options_table`, `results_names`, `results_anonymous`,
  `report_downloads`, `enrollment_conditions`); no `html_writer` is left. `index.php` only redirects
  to the activities overview, and the unreachable legacy results table of
  `prepare_choicegroup_show_results()` is gone.
- `choicegroupdatadisplay` and `select_all_choices` are ES modules without jQuery.
- The "Show group members" and "Show descriptions" toggles are buttons that state
  `aria-expanded` and name the regions they control (`aria-controls`).
- The borders of the table layout read the theme's colour tokens, which also follows dark mode.
- The Behat scenarios for Moodle versions before 5.3 are gone, with the version steps of the rest.
- Release zips and GitHub downloads now carry `lang/pt_br`, with every other language in the
  repository: many sites install straight from GitHub. The package for the Moodle plugins
  directory stays English-only and is built apart.

### Security

- A posted option is resolved within the activity and its group must belong to the course; before,
  any option id of any activity added the user to that group.
- Deleting responses removes only memberships of the activity's option groups (and, in separate
  groups mode, only those the teacher may see); before, any `groups_members` row id was accepted.
- The web page and the web services share one set of rules: enrolment, open and close dates,
  "allow choice update", the option groups of the activity, and the minimum and maximum number of
  choices. Removing a choice is checked the same way.
- `mod_choicegroup_get_choicegroup_options` returns another user's choice only to users with
  `mod/choicegroup:readresponses`, only for a user enrolled in the course and, in separate groups
  mode, sharing a group with the caller.
- In multiple-choice mode a set of choices is saved as a whole: a full group no longer leaves the
  earlier additions and removals of the same submission in place.
- The settings form accepts only groups of the course.
- Member limits are checked under a lock, so two students can no longer take the last seat at once.
- Member names follow core group visibility, and user and group names are escaped.
- Downloads carry only the identity fields the site shows (`showuseridentity`); the text export
  strips tabs and line breaks from cells.
- `mod_choicegroup_get_choicegroup_options` and the Moodle App return and show the member count of a
  group only when *Publish results* lets the user see it (or to a reader of the responses); before,
  every student could read the counts the setting hides. A full group is still marked full.
- A change of a user's choice runs under a lock of that user, so two submissions sent together can
  no longer each keep their own group (two groups in single-choice mode, or past the maximum).
- A single choice is saved in one transaction, like a set: a new group that refuses the user no
  longer leaves them without the group they held.
- The text export prefixes cells that start with `=`, `+`, `-` or `@` with an apostrophe, so a
  spreadsheet does not run them as formulas.

### Fixed

- Choosing a group in core's group menu no longer narrows the options of the page to that group: saving then
  removed the student's other choices. The menu still picks whose responses are read.
- Enter in the search box of the cards searches at once; it saved the card picked so far.
- "Load more" pressed while a search is on its way, or after one that failed, no longer leaves the earlier cards
  under the new count: it asks the search again.
- The cards announce the counter, the limit message and the cards just loaded, and the keyboard focus stays in
  the save bar when a chip is removed and goes to the first new card when the last page loads. The table's
  limit message is announced too.
- Without JavaScript, a card picked on the first page is no longer overridden by a stored choice of a later page.
- A change that a full group refuses no longer leaves the activity incomplete in core's completion cache.
- The options web service returns no option before the opening date, like the page (a reader of the responses
  still gets them).
- The course page reads the activity's dates from the course cache, and viewing the activity no longer reads
  every membership of the offered groups.
- *User chooses a group* can be set on the default activity completion page.
- A course reset that moves the start date moves the opening and closing dates.
- The settings form refuses a negative minimum or maximum of choices and a minimum above the number of groups
  offered; a negative member limit is stored as 0, and a negative maximum stored earlier means no maximum.
- The settings form keeps group names with brackets whole when a group is added or removed.
- The report's checkboxes and the settings form's two group lists have an accessible name.
- The Moodle App shows a group name with `&` as it is, and two offline syncs of one choice no longer send it twice.
- The results on the report show to users with `mod/choicegroup:readresponses` in the activity's own
  context; they asked for `mod/choicegroup:downloadresponses` in whatever context a global held.
- An opening date ahead keeps the activity shut on the page and in the cards even without a closing
  date, as saving the choice already refused it.
- The Moodle App view no longer stops on `external_format_text()`, which Moodle 5.3 does not load.
- Saving several choices redirects with "Your choice has been saved", as a single choice does: the page
  showed the selection from before the save, and a reload posted the set again.

- Backup carries `minenrollments`, `maxenrollments` and `defaultgroupdescriptionstate`; restore
  maps option groups through the backup's group mapping first.
- `mod/choicegroup:addinstance` is defined like core Choice's (course context, editing teacher and
  manager, `RISK_XSS`, cloned from `moodle/course:manageactivities`).
- The choice events name the `choicegroup` table, the affected user (`relateduserid`) and the group
  (`other['groupid']`), and map for restore; `choice_updated` fires once per group joined.
- `choicegroup_view()` triggers the view event and marks the activity viewed, for the page and the
  view web service.
- Request caches are keyed by activity, so completion and the course overview no longer mix two
  activities of one request.
- The course reset form no longer offers a "remove responses" option that did nothing.
- An undefined variable in the web services (closed activity message) and in the course overview
  count; a call to a missing renderer method for vertical anonymous results.
- A closing date of integer 0 no longer counts as closed.
- An update of the activity without the group field (bulk completion edit) keeps its options.
- Option and group names in the settings form are escaped.
- `border-collapse` on the choice table no longer needs `!important`.
- Lint warnings in the AMD modules and a missing licence header in `choicegroupdatadisplay.js`.
- With several choices, the member-limit locks of the groups a submission joins are held until its
  transaction commits: released earlier, a concurrent submission could not yet count the new member
  and a limited group could overfill by one.
- The report's Select all and Deselect all are buttons, like the table's toggles; a toggle with no
  rows no longer carries an empty `aria-controls`, and a toggle clicked twice quickly keeps a label
  that matches its state.
- Unused rules for the old member toggle are gone from `styles.css`.
