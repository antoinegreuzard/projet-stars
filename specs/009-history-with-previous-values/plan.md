# Implementation Plan: History with previous values

**Branch**: `009-history-with-previous-values` | **Date**: 2026-12-28 | **Spec**: [spec.md](spec.md)

## Summary

`UpdateStar` already writes one history entry per edit, in the transaction of the change. It now also stores the old and new texts in a new column of that entry, and empties the entry that leaves the last 50 edits. The page of a profile receives the entries without these texts. It asks for them when someone opens a change, and shows the two versions in a window with the words that differ marked.

One pull request, no new dependency.

## Technical Context

**Language/Version**: PHP 8.4 or later, TypeScript

**Primary Dependencies**: Laravel 13, Inertia 3, Vue 3. Nothing new, see [research.md](research.md)

**Storage**: one nullable column on `star_activities`, see [data-model.md](data-model.md). SQLite and MySQL

**Testing**: PHPUnit, Vitest, Playwright

**Target Platform**: the existing site. The API does not change

**Performance Goals**: the page of a profile sends no more queries than today (3), and never loads the texts of the history

**Constraints**: a 390 px screen and the keyboard; the content security policy does not change; 512 MB of memory on the demo

**Scale/Scope**: two read-only addresses in the dashboard, two components, one migration. At most 50 edits with texts per profile, 80 KB each at worst

## Constitution Check

| Principle | Check |
| --- | --- |
| I. One rule, one place | `UpdateStar` serves the site and the API, so both keep the same values. Reading goes through `StarPolicy::manage()`, the rule that already opens the page of a profile |
| II. Review before publication | The values are written and deleted in the transaction of the change, on the locked row |
| III. Behaviour is tested | Each requirement has a test, see below |
| IV. Types all the way | `FieldChange` in PHP, `FieldChange` and `Activity` in TypeScript |
| V. As simple as the need | No dependency, no new table. The comparison of texts is about 30 lines |
| Constraints | The migration adds a nullable column and can be rolled back. `/api/v1` is untouched |

No departure to justify. Checked again after the design: same result.

## Changes

### Keeping the values

- Migration: add `field_changes` to `star_activities`.
- `App\Data\FieldChange`: a field, its old text and its new one.
- `UpdateStar`:
  - stores the texts of the fields that changed;
  - writes `portrait` in the details: `added`, `replaced` or `removed`;
  - after writing the entry, empties the 51st most recent edit;
  - keeps the stored biography when only its line endings differ, so that sending a portrait no longer adds a false change, see [research.md](research.md).
- `StarActivity`: the cast of the column, its property, and its place in `$fillable`.

### Reading them

- `StarActivity`: a scope that selects the columns of a list, without the texts, and says whether there are some.
- `Dashboard\StarHistoryController`: `index` gives older entries, `show` gives the texts of one entry. See [contracts/history.md](contracts/history.md).
- `App\Support\StarHistory`: the entries by 20, for the page and for the older ones.
- `Dashboard\StarController::edit()`: the same list, and `hasOlderActivities`. The entry read for `returned` uses the same scope.
- `StarActivityResource`: adds `has_values`.
- `routes/web.php` and `tests/js/support/routes.json`.

### Showing them

- `Components/StarHistory.vue`: the History section, taken out of `Dashboard/Edit.vue`, with "Show older changes". When the page gives new entries, the older ones already loaded are dropped: keeping them would leave a gap in the list.
- `Components/ChangeDialog.vue`: a native `<dialog>`, wide, with the two versions side by side, one above the other on a small screen. It says when a value is empty, and when only the spacing differs.
- `resources/js/wordDiff.ts`: which words were removed and added.
- `app.css`: the marks. Removed words are struck through and added ones underlined, besides their colour. A screen reader hears "removed" and "added", from CSS text that is not copied with the selection.
- `labels.ts`: what happened to the portrait. `lang/fr.json`: the translations.

### Specifications

- `specs/003-publishing-workflow/spec.md`: remove the assumption that previous values are not shown, and link here.
- README: complete the line on the history.

## Tests

| What | Requirements | Where |
| --- | --- | --- |
| Old and new values of the fields that changed, and only those | FR-001, FR-002 | `tests/Feature/Dashboard/StarHistoryTest.php` |
| Same values from the API, whose answers do not change | FR-003, FR-014, SC-006 | `tests/Feature/Api/StarApiTest.php`, existing contract tests |
| Nothing kept when the change fails | FR-002 | `StarHistoryTest.php` |
| Portrait added, replaced, removed; old file deleted | FR-004 | `StarHistoryTest.php` |
| 51 edits: the first one keeps its entry and loses its values, other profiles keep theirs | FR-005, SC-004 | `StarHistoryTest.php` |
| Deleted profile, deleted account | FR-006 | `StarHistoryTest.php` |
| Entry from before the feature | FR-007, FR-010 | `StarHistoryTest.php`, `tests/js/integration/history.test.ts` |
| Access: author, author of a published profile, editor, editor without two-factor authentication, other contributor, visitor, entry of another profile | FR-008, FR-009 | `StarHistoryTest.php` |
| No text of the history in the page, same number of queries | SC-003 | `StarHistoryTest.php`, `tests/Performance/QueryCountTest.php` |
| 25 entries reached down to the creation; nothing offered up to 20 | FR-012 | `StarHistoryTest.php`, `history.test.ts` |
| Line endings do not count as a change | - | `StarHistoryTest.php`, in the `regression` group |
| Marked words, only spacing, empty text, two unrelated texts of 5,000 characters | FR-011 | `tests/js/unit/wordDiff.test.ts` |
| Window, names in both languages, HTML shown as text, error and retry | FR-008, FR-010, FR-013 | `history.test.ts` |
| Erase a text, open the change, select it: the copied text is the old one. Keyboard only, then 390 px without scrolling sideways | SC-001, SC-002, SC-005 | `tests/browser/e2e/history.spec.ts` |

`tests/js/support/page.ts` only answers with Inertia pages today: it needs to answer with plain JSON and errors too.

The reference images of the visual tests should not change: the sample profiles have no edit in their history.

## Release

The migration adds an empty column, and no value is made up for older entries. Rolling it back deletes the kept values and nothing else.
