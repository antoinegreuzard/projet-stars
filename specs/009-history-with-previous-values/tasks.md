# Tasks: History with previous values

**Input**: Design documents from `specs/009-history-with-previous-values/`

**Tests**: required by the constitution: a change in behaviour comes with a test.

**Organization**: by user story, in one pull request.

## Phase 1: Foundational

- [x] T001 Add the column of `StarActivity.field_changes`, see data-model.md, in `database/migrations/2026_12_28_120000_add_field_changes_to_star_activities_table.php`
- [x] T002 Describe one changed field in `app/Data/FieldChange.php`, see `StarActivity.field_changes` in data-model.md
- [x] T003 Add the cast and the list without texts to `app/Models/StarActivity.php`
- [x] T004 Keep the texts, name what happened to the portrait, and ignore line endings in `app/Actions/Stars/UpdateStar.php`, see `StarActivity.details` in data-model.md
- [x] T005 Delete the texts of the edit that leaves the last 50 in `app/Actions/Stars/UpdateStar.php`
- [x] T006 Test what is kept and deleted in `tests/Feature/Dashboard/StarHistoryTest.php`, and from the API in `tests/Feature/Api/StarApiTest.php`

## Phase 2: User Story 1 - See what a change replaced (P1)

**Independent test**: change the category and erase a biography, then read and copy both old values.

- [x] T007 [US1] Give the texts of one edit in `app/Http/Controllers/Dashboard/StarHistoryController.php`, `routes/web.php` and `tests/js/support/routes.json`, as in contracts/history.md
- [x] T008 [US1] Say in `app/Http/Resources/StarActivityResource.php` whether an entry has texts
- [x] T009 [US1] Take the history out of `resources/js/Pages/Dashboard/Edit.vue` into `resources/js/Components/StarHistory.vue`, with the state of each edit
- [x] T010 [US1] Show the two versions in `resources/js/Components/ChangeDialog.vue`
- [x] T011 [P] [US1] Name what happened to the portrait in `resources/js/labels.ts`
- [x] T012 [US1] Test access and answers in `tests/Feature/Dashboard/StarHistoryTest.php`, and the window in `tests/js/integration/history.test.ts`

## Phase 3: User Story 2 - Spot the difference in a long text (P2)

**Independent test**: change one word in a biography of 5,000 characters. This word alone is marked.

- [x] T013 [P] [US2] Compare two texts in `resources/js/wordDiff.ts`, tested in `tests/js/unit/wordDiff.test.ts`
- [x] T014 [US2] Mark the words in `resources/js/Components/ChangeDialog.vue` and `resources/css/app.css`

## Phase 4: User Story 3 - Go back beyond the last changes (P2)

**Independent test**: make 25 changes, then reach the first one.

- [x] T015 [US3] List the entries by 20 in `app/Support/StarHistory.php`, for the page and for the older ones
- [x] T016 [US3] Offer the older entries in `resources/js/Components/StarHistory.vue`
- [x] T017 [US3] Test them in `tests/Feature/Dashboard/StarHistoryTest.php` and `tests/js/integration/history.test.ts`

## Phase 5: Polish

- [x] T018 [P] Translate the texts in `lang/fr.json`
- [x] T019 Test the journey, the copy, the keyboard and the 390 px screen in `tests/browser/e2e/history.spec.ts`
- [x] T020 [P] Update `specs/003-publishing-workflow/spec.md` and `README.md`
- [x] T021 Run every check of `AGENTS.md` and quickstart.md

## Dependencies

Phase 1 comes first. Stories 2 and 3 build on the window and the section of story 1, and do not depend on each other. Story 1 alone is already useful.
