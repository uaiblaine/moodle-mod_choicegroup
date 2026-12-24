# Claude instructions for `mod_choicegroup`

This file is auto-loaded as context whenever Claude works in this plugin's
directory tree. **Fleet-wide standards live in `~/dev/CLAUDE.md`** (coding
style, CI gates, lang-string rules, the `mdl` environment, git rules) — do not
repeat them here. This file keeps only what is true for this plugin, as rules
with a one-line reason each; keep it under ~250 lines, because every session
and every subagent pays for it on every cache write. Measurements, incidents
and the long version of a gotcha go to `docs/` (export-ignored) with a pointer
from the rule.

Plugin context: a Moodle **activity module** ("Group choice") that lets students add themselves to
one (or several) of the course groups a teacher offers, with per-group member limits and an
open/close window. It owns two tables of settings (`choicegroup`, `choicegroup_options`); a
student's choice is a core `groups_members` row written with an empty component, so core_group
owns the personal data and the privacy provider is a null provider. No dependency on other
plugins. Supports Moodle **5.3 only** (`$plugin->requires = 2026100500`,
`$plugin->supported = [503, 503]`).
CI is the moodle-an-hochschulen reusable workflow (through `uaiblaine/moodle-workflows`), one job,
`ci-503`, in `.github/workflows/ci.yml` — **update it when `supported` changes**. Development
happens on m503; this repo is mounted into m503 and m503b at `mod/choicegroup` (see
`~/dev/moodle-dev/plugins.conf`).

This is a **fork** of `ndunand/moodle-mod_choicegroup` (remote `upstream`, single branch
`master`). Default branch here: `MOODLE_503_STABLE`. Sync with `git merge upstream/master`,
keeping our `.github/workflows/ci.yml`, `version.php` range and fork fixes. Keep the diff
upstream-friendly: fix defects where they live, leave upstream's structure, names and comments
alone unless a comment is wrong or fails a gate (fork-mode comment audit).

## Agent orchestration budget (fleet rule, repeated here on purpose)

Section 6 of `~/dev/CLAUDE.md` (`moodle-dev/CLAUDE.fleet.md`) is the authority and says why.
This short copy reaches sessions that do not load that file: cloud sessions and checkouts
outside `~/dev`. Every subagent gets the model and effort of its role from its agent
definition, and none runs on the session model.

| Role | model | effort | agent |
|---|---|---|---|
| Mechanical sweeps, greps, renames, counts, log reading | `haiku` | `medium` | `fleet-sweeper` |
| Checklists against evidence (handoff counts, spec lines against a sweep log, lang lockstep) | `haiku` | `high` | `fleet-checker` |
| Readers, measurers, graders | `sonnet` | `medium` | `fleet-reader` |
| Refuters and verifiers of a blocking finding | `sonnet` | `high` | `fleet-verifier` |
| Well-scoped implementation (established cause, settled design, written recipe) | `sonnet` | `medium` | `fleet-fixer` |
| Non-trivial implementation (open design, several files, long tasks) | `opus` | `medium`, `high` for tier 3 | `fleet-implementer` |
| Consolidators, critics, estimators, ADR and documentation drafters | `opus` | `medium` | `fleet-synthesist` |

- Launch the `Agent` tool with `subagent_type: "fleet-*"`; the definition carries the role's
  model and effort (`mdl claude-setup` installs them). Where they are not installed, pass
  `model` and `effort`. Aliases only; never `fable`; raise an implementer to `high` for a tier-3
  change (SQL, upgrade steps, privacy, web services, authentication, capabilities, file serving),
  to `xhigh` only for a long-horizon task whose prompt says why; never `xhigh`/`max` on Sonnet or
  Haiku.
- No long command inside a subagent: `mdl ci --matrix`, `mdl mutate` and Behat run from the
  main session in a background Bash command; a subagent runs the fast gate its prompt names and
  reports the command with its counts.
- Workflows only on the user's opt-in, every `agent()` with `agentType: 'fleet-*'`, under 10
  agents. Advisor off by default.
- Check once, in proportion: the tests of what you changed once, the tier's gate once on the
  final head, no benchmark or re-run of a passing test unless asked. Checks a rule requires
  (refusal tests, mutation sweep) stay, and a tier-3 change or a bug that is hard to reproduce
  gets as much checking as it needs.
- Do what was asked; list other work worth doing at the end and leave it alone. The same defect
  at a sibling is part of the fix.
- Think independently: another agent's finding or objection is a claim to check against the
  source, not an order, and only the owner authorises a commit, a push or a merge.

## Commands

```sh
mdl ci moodle-mod_choicegroup --matrix --behat   # tier-3 gate (5.3 x PHP x DB)
mdl phpunit m503 mod_choicegroup                 # targeted tests
mdl behat m503 @mod_choicegroup                  # Behat smoke tests
mdl grunt m503 mod/choicegroup                   # rebuild amd/build (commit with src)
mdl purge m503                                   # after PHP changes that affect output
```

In a Claude Code cloud session none of `mdl`, the stacks or `~/dev/CLAUDE.md` exist. The cloud
environment's setup script (`moodle-dev/cloud/setup.sh`) installs `moodle-plugin-ci` and the `mpci`
runner instead: `mpci` runs every gate on the highest branch in `ci.yml`, `mpci --branch <branch>`
another one, `mpci --reuse --only phpunit --filter <test>` iterates. It cannot run Behat, PHP 8.4 or
MariaDB, so the owner runs the gate the change's tier asks (fleet `CLAUDE.md` section 4; the
matrix, `mdl ci moodle-mod_choicegroup --matrix --behat`, for a tier-3 change) before merging: push a
branch, open the pull request, leave the merge to them. If `which mpci` prints nothing, the session
was resumed on a container that skipped the setup script: attach `moodle-dev` and run
`bash cloud/setup.sh` from it. See `moodle-dev/cloud/README.md`.

## Code layout

```
lib.php                 module callbacks + the choice logic (submit, delete, response data)
view.php                activity page; POST handling for choosing / removing
report.php              responses report, delete and ODS/XLS/TXT downloads
renderer.php            the table layout (templates/options_table), the results (results_names|results_anonymous), the cards
classes/local/selection.php   the card layout's rules: search, filters, sort, and what a card shows to whom
classes/external/get_cards.php + templates/selection_page|card|card_details + amd/src/selection.js   the cards
mod_form.php            settings form; the group picker is hand-built HTML + amd/src/choicegroupsetting.js
classes/external.php    the four web services (also used by the Moodle App)
classes/output/mobile.php + templates/mobile_* + mobile/js/latest/   Moodle App handler
classes/manager.php, classes/courseformat/overview.php   5.x course overview
backup/moodle2/         backup/restore; options map through the `group` mapping
```

## Versions

`$plugin->version` follows upstream's date numbers (upstream is already past 2026062401, above
the 5.3 namespace `20261005XX`); a fork bump takes the current date (`YYYYMMDD00`). On a
`version.php` conflict in an upstream sync keep the higher number. Upgrade steps added by the fork
need an idempotent body, because an upstream step dated below the fork's version is skipped on a
fork site. The other way round too: a site that comes from upstream stands above the fork's earlier
steps, so a fork column is added by a step dated above upstream's latest version, and at each sync the
columns of both sides are added again by a step above both (`choicegroup_add_selection_page_fields()`).

## Architecture gotchas

- A choice is a core group membership, not a plugin row: removing a choice is
  `groups_remove_member()`, and the plugin cannot tell its memberships from hand-made ones (no
  component stamp). Never stamp them without adding a full core_group privacy cover
  (`tests/marketplace_readiness_test.php` enforces it).
- `choicegroup_options.id` (the posted `answer`) is not a group id; every write must resolve it
  within this instance (`choicegroupid`) before touching a group.
- The web path (view.php) and the web services must enforce the same rules (option belongs to the
  instance, allowupdate, dates, limits, enrolment); keep them in one lib.php helper.
- `choicegroup_get_choicegroup()` never reads the request's `group`: upstream filters the options by it
  (62797ed), and a save removes the choices missing from the page. Keep our side at a sync. It reads no
  membership either; the report's `grpsmemberid` comes with the response data.
- Seats are counted by `choicegroup_count_taken()` everywhere they are shown, and by the same rows in
  `choicegroup_user_submit_response()`: with a limit, every membership.
- Names of members go through `choicegroup_filter_visible_members()` (separate groups, then the group's
  visibility).
- A membership stamped by another component is not the student's to leave
  (`choicegroup_check_groups_can_be_left()`): refuse before writing, never skip it in a self-service change.
- Request-level caches must be keyed by instance (and user): completion, the course overview and
  WS batches evaluate several instances in one request.
- The card layout decides what a viewer sees in `classes/local/selection.php` only; the page and
  `get_cards` render from it. Group custom field values bypass `group_handler::can_view()` on
  purpose, for the fields the teacher placed (`cardfields`, keyed by shortname); seat counts and
  names never show more than showresults, publish and the group's visibility allow.
- Multi-choice cards post `answers[]` (option ids); the table posts `answer_N`. view.php reads by
  the instance's `selectionlayout`, and choices on unloaded pages travel as hidden inputs.
- A member-limit lock (`choicegroup_lock_groups()`) is released only after the transaction that
  wrote under it commits: another request cannot count an uncommitted member.

## Testing notes

- PHPUnit covers the choice rules, web services, backup/restore, events and the privacy
  compliance; Behat (`tests/behat`) is the smoke layer, all `@javascript`.
- The group picker in the settings form is driven in Behat as the field `availablegroups`; any
  change to its markup updates the features in the same commit.

## When in doubt

Follow the patterns in existing files. The codebase is internally
consistent — if a new file feels like it matches no existing shape,
re-examine the approach.
