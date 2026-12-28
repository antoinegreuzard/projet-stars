# Implementation Plan: Scheduled publication

**Branch**: `010-scheduled-publication` | **Date**: 2026-12-28 | **Spec**: [spec.md](spec.md)

## Summary

A profile in review can carry a date, `scheduled_for`, and the person who chose it. Every minute, a command publishes the profiles whose date has come. It makes the same change as an editor who clicks "Publish", through the same code. Everything that ends the review also clears the date, in the same transaction.

One pull request, no new dependency.

## Technical Context

**Language/Version**: PHP 8.4 or later, TypeScript

**Primary Dependencies**: Laravel 13 and its scheduler, Inertia 3, Vue 3. Nothing new, see [research.md](research.md)

**Storage**: two nullable columns on `stars`, see [data-model.md](data-model.md). SQLite and MySQL

**Testing**: PHPUnit, Vitest, Playwright

**Target Platform**: the existing site. The answers of the API do not change

**Performance Goals**: every page sends the same number of queries as today: `count(scheduled_for)` joins the query that already counts the profiles by status

**Constraints**: a 390 px screen and the keyboard; 512 MB of memory on the demo, so no extra process that stays in memory

**Scale/Scope**: two addresses in the dashboard, one command, one component, one migration

## Constitution Check

| Principle | Check |
| --- | --- |
| I. One rule, one place | One internal class changes the status, for the button, the API and the command |
| II. Review before publication | **One departure**, justified below. Every change is made on the locked row, with its history entry in the same transaction |
| III. Behaviour is tested | Each requirement has a test, see below |
| IV. Types all the way | New cases in `ActivityType`, typed properties in PHP and TypeScript |
| V. As simple as the need | The scheduler of Laravel, no queue worker, no new table |
| Constraints | The migration adds nullable columns and can be rolled back. `/api/v1` keeps its answers. No permanent process on the demo |

Checked again after the design: same result.

## Changes

### Data

- Migration: add `scheduled_for`, with an index, and `scheduled_by` to `stars`.
- `Star`: the cast and the two properties. Neither column is in `$fillable`.
- `ActivityType`: `scheduled`, `rescheduled`, `schedule_cancelled`.

### Actions

- `App\Actions\Stars\ApplyStarStatus`, new, internal to the actions: on a row already locked and checked, it sets the status and the publication date, clears the planned date and writes the history entry. It also sends the emails, once the transaction is over.
- `ChangeStarStatus`: keeps its lock, its policy and its checks, then calls it. A date that was waiting is thus cancelled by a return to draft or an immediate publication, from the site and from the API.
- `ScheduleStar`: locks the row, checks the right to publish, sends a draft to review, then sets the date. Choosing the same date again writes nothing.
- `Star::ensureUnchangedSince()`: refuses a decision made on a page that is out of date, for the two actions above. Only the dashboard sends what it showed.
- `CancelStarSchedule`: locks the row, checks the same right, clears the date. If there is none any more, it changes nothing and says so.
- `PublishScheduledStar`: locks the row, checks that the profile is still in review and that its date has come, then publishes it.

### Publishing on time

- `stars:publish-scheduled`: publishes the profiles that are due, the oldest date first. A failure is reported, and the others go on.
- `bootstrap/app.php`: `withSchedule()`, every minute.
- `docker/entrypoint.sh`: a loop that runs the scheduler every minute, next to the one that draws the pages.
- README: the line to add to `cron` on another server.

### Dashboard

- `StarScheduleController`: `update` and `destroy`, with `ScheduleStarRequest`. See [contracts/schedule.md](contracts/schedule.md).
- `DashboardStarResource`, which extends `StarResource` with `scheduled_for`. The API and the public pages keep `StarResource`, so the date cannot leak there.
- `ListDashboardStarsRequest`, which extends `ListStarsRequest` with `scheduled`. The API keeps ignoring this parameter.
- `StarBuilder::scheduled()`: the profiles that have a date, the nearest first.
- `StarController`: the filter and its count in `index()`; the date in `edit()`. Whoever may publish may schedule, so the page already knows it from `can.transitions`.

### Interface

- `Components/ScheduleDialog.vue`: a native date and time field, in the time of the device. Under it, the chosen moment written in full with its zone, so that a time skipped by the clock change is seen before confirming.
- `Dashboard/Edit.vue`: the planned date above the form, with "Change the date" and "Cancel the publication". "Publish" becomes "Publish now" when a date is set. Returning to draft always asks for confirmation then, for the author too, who has no window today.
- `Dashboard/Index.vue`: a "Scheduled" tab, and the date under the name, on a phone too.
- On the demo, the window says that the publication only takes place if the demo stays awake.
- `i18n.ts`: `formatLocalDateTime()`, with the zone. `labels.ts`, `StarHistory.vue`: the new entries. `lang/fr.json`: the translations.

### Specifications

- `specs/003-publishing-workflow/spec.md`: a profile can be published at a planned date.
- `specs/005-public-demo/spec.md`: the limit of the demo.
- The documentation of the API: one sentence on the status address, which cancels a planned date. Generated again.

## Tests

| What | Requirements | Where |
| --- | --- | --- |
| Editor, contributor on their own profile, editor without two-factor authentication, visitor | FR-001 | `tests/Feature/Dashboard/ScheduleStarsTest.php` |
| Past, one year, one year and a minute, a date without its zone | FR-002 | `ScheduleStarsTest.php` |
| A draft goes to review; a published profile is refused | FR-003 | `ScheduleStarsTest.php` |
| Move, same date again, cancel, cancel twice | FR-004 | `ScheduleStarsTest.php` |
| Return to draft, publish at once and delete clear the date; an edit keeps it | FR-005 | `ScheduleStarsTest.php` |
| The author of a scheduled profile cannot edit it, and taking it back to do so clears the date | SC-004 | `ScheduleStarsTest.php` |
| Hidden from the catalogue, the page, the portrait, the API and the sitemap | FR-006 | `ScheduleStarsTest.php` |
| One second before, on time, three days late; every minute in the schedule | FR-007, FR-008 | `tests/Feature/Console/PublishScheduledStarsTest.php` |
| Same status, date, history and email as by hand; the real date of publication | FR-009 | `PublishScheduledStarsTest.php` |
| Command run twice, date moved or cancelled after the command read its list, one failure among three | FR-010, SC-003 | `PublishScheduledStarsTest.php` |
| A page opened before the publication cannot undo it; a text changed since the page was opened is not scheduled | FR-010, SC-003, SC-004 | `PublishScheduledStarsTest.php`, `ScheduleStarsTest.php` |
| An email that fails is reported, and the profile stays published | FR-009 | `PublishScheduledStarsTest.php` |
| Author deleted, planner deleted or without their role | FR-009, FR-014 | `PublishScheduledStarsTest.php` |
| Date shown to the author and to editors | FR-011 | `ScheduleStarsTest.php`, `tests/js/integration/schedule.test.ts` |
| Paris in summer and in winter, the hour skipped in March, the zone in both languages | FR-012 | `tests/js/unit/i18n.test.ts`, `schedule.test.ts` |
| Filter, order, count, and nothing about the profiles of others | FR-013 | `ScheduleStarsTest.php` |
| One entry for each action, none if the change fails | FR-014 | `ScheduleStarsTest.php` |
| The sentence of the demo, there only | FR-015 | `schedule.test.ts` |
| Same answers from the API, which ignores `scheduled`; its status address cancels the date | FR-016, SC-006 | `tests/Feature/Api/StarApiTest.php`, existing contract tests |
| Number of queries | - | `tests/Performance/QueryCountTest.php` |
| Schedule, move, filter and cancel with the keyboard, then at 390 px | SC-001, SC-005 | `tests/browser/e2e/schedule.spec.ts` |

A real publication without anyone acting (SC-002) is checked once by hand in the Docker image, see [quickstart.md](quickstart.md): waiting for the clock has no place in the automatic tests.

Three reference images change: the dashboard gets a tab, and the form gets a button, also seen behind the window that deletes. They are taken again and looked at. The change is smaller than the tolerance of the comparison (0.2 % of the page), so the old ones would still pass. The public pages must not change.

## Release

The migration adds empty columns: nothing is scheduled at first. On a server that does not use the Docker image, planned publications wait until the line is added to `cron`. The pull request and the README say so.

Rolling the migration back forgets the planned dates and deletes their history entries, which the previous code could not read. The profiles stay in review.

## Complexity Tracking

| Departure | Why it is needed | Simpler alternative rejected because |
| --- | --- | --- |
| Principle II checks the rights on the locked row at the time of the change. Here, they are checked when the date is chosen, not when the profile is published | Nobody is there at that moment. The specification keeps the decision of an editor who has left since, and the review stays: only an editor can choose the date, and the author cannot change the text without cancelling it | Checking the rights of the planner again: the publication would silently not take place, which the validated specification rules out |
