# Tasks: Search in the biographies

**Input**: Design documents from `specs/011-search-in-biographies/`

**Tests**: required by the constitution: a change in behaviour comes with a test.

**Organization**: by user story, in one pull request.

## Phase 1: Foundational

- [x] T001 Give apostrophes one form and cut a text into words in `app/Support/SearchText.php`
- [x] T002 Add the column of `Star.search_text` and compute `Star.search_name` again, see data-model.md, in `database/migrations/2026_12_28_140000_add_search_text_to_stars_table.php`
- [x] T003 Keep `Star.search_text` up to date, see data-model.md, in `app/Models/Star.php`

## Phase 2: User Story 1 - Find a star from what they do (P1)

**Independent test**: search a word that is only in a biography, in each language. The profile is listed.

- [x] T004 [US1] Read what the visitor typed in `app/Support/SearchTerms.php` and `app/Support/SearchTerm.php`, as in contracts/search.md
- [x] T005 [US1] Search the names and the biographies in `app/Builders/StarBuilder.php`
- [x] T006 [US1] Say what the search covers in `resources/js/Pages/Stars/Index.vue`, `resources/js/Pages/Dashboard/Index.vue` and `lang/fr.json`
- [x] T007 [US1] Test the words in `tests/Unit/SearchTextTest.php`, the results, the visibility and the migration in `tests/Feature/SearchTest.php`, the API in `tests/Feature/Api/StarApiTest.php`

## Phase 3: User Story 2 - Names still come first (P1)

**Independent test**: search a word that is the name of one star and in the biographies of others. The star comes first, in both orders.

- [x] T008 [US2] Put the names first in `app/Builders/StarBuilder.php`
- [x] T009 [US2] Test both orders and the pages in `tests/Feature/SearchTest.php`

## Phase 4: User Story 3 - Understand why a profile is listed (P2)

**Independent test**: search a word of a biography. A passage appears under the poster, with the word marked.

- [x] T010 [US3] Cut the passages, see Passage in data-model.md, in `app/Support/SearchPassage.php`
- [x] T011 [US3] Give them to the catalogue only in `app/Http/Resources/CatalogueStarResource.php` and `app/Http/Controllers/CatalogueController.php`
- [x] T012 [US3] Show them in `resources/js/Components/SearchPassage.vue` and `resources/js/Pages/Stars/Index.vue`, and keep their room in `resources/views/first-load.blade.php`
- [x] T013 [US3] Test them in `tests/Unit/SearchPassageTest.php`, `tests/Feature/SearchTest.php`, `tests/js/integration/catalogue.test.ts` and `tests/js/regression/loading.test.ts`

## Phase 5: Polish

- [x] T014 Test the journey, the keyboard, the back button and the 390 px screen in `tests/browser/e2e/search.spec.ts`
- [x] T015 [P] Search "zzzz" instead of "nobody" in `tests/browser/acceptance/001-public-catalogue.spec.ts` and `tests/browser/visual/pages.spec.ts`
- [x] T016 [P] Update `specs/001-public-catalogue/spec.md`, `specs/004-rest-api/spec.md`, `README.md` and the documentation of the API
- [x] T017 Take the reference images again in `tests/browser/visual/images` and look at them
- [x] T018 Measure the speed on 1,000 profiles, as in quickstart.md
- [x] T019 Run every check of `AGENTS.md`

## Dependencies

Phase 1 comes first. Story 2 needs the search of story 1. Story 3 needs it too, and does not depend on story 2.
