# Tasks: Scheduled publication

**Input**: Design documents from `specs/010-scheduled-publication/`

**Tests**: required by the constitution: a change in behaviour comes with a test.

**Organization**: by user story, in one pull request.

## Phase 1: Foundational

- [x] T001 Add the columns of `Star.scheduled_for` and `Star.scheduled_by`, see data-model.md, in `database/migrations/2026_12_28_130000_add_schedule_to_stars_table.php`
- [x] T002 Add the cast and the properties to `app/Models/Star.php`, see `Star.scheduled_for` in data-model.md, and the three types to `app/Enums/ActivityType.php`, see `StarActivity.type` in data-model.md
- [x] T003 Take the change of status and its emails out of `app/Actions/Stars/ChangeStarStatus.php` into `app/Actions/Stars/ApplyStarStatus.php`, which also clears the date, see `StarActivity.details` in data-model.md

## Phase 2: User Story 1 - Choose when a profile goes public (P1)

**Independent test**: schedule a profile in review, let the time pass without touching the site, then find the profile in the catalogue.

- [x] T004 [US1] Set and move the date in `app/Actions/Stars/ScheduleStar.php`
- [x] T005 [US1] Publish one profile whose date has come in `app/Actions/Stars/PublishScheduledStar.php`
- [x] T006 [US1] Publish them all in `app/Console/Commands/PublishScheduledStars.php`, every minute in `bootstrap/app.php`
- [x] T007 [US1] Run the scheduler in `docker/entrypoint.sh`
- [x] T008 [US1] Receive the date in `app/Http/Controllers/Dashboard/StarScheduleController.php`, `app/Http/Requests/Stars/ScheduleStarRequest.php`, `routes/web.php` and `tests/js/support/routes.json`, as in contracts/schedule.md
- [x] T009 [US1] Give the date to the dashboard only in `app/Http/Resources/DashboardStarResource.php`
- [x] T010 [P] [US1] Write a moment with its zone in `resources/js/i18n.ts`
- [x] T011 [US1] Choose the date in `resources/js/Components/ScheduleDialog.vue`, opened from `resources/js/Pages/Dashboard/Edit.vue`
- [x] T012 [US1] Test the publication in `tests/Feature/Console/PublishScheduledStarsTest.php`, the rights and the dates in `tests/Feature/Dashboard/ScheduleStarsTest.php`, the zones in `tests/js/unit/i18n.test.ts`

## Phase 3: User Story 2 - Change one's mind (P1)

**Independent test**: schedule a profile, move its date, cancel it. Nothing is published when either time passes.

- [x] T013 [US2] Cancel the date in `app/Actions/Stars/CancelStarSchedule.php` and `app/Http/Controllers/Dashboard/StarScheduleController.php`
- [x] T014 [US2] Offer to move, cancel or publish now, and warn before a return to draft, in `resources/js/Pages/Dashboard/Edit.vue`
- [x] T015 [US2] Test them in `tests/Feature/Dashboard/ScheduleStarsTest.php`, `tests/Feature/Api/StarApiTest.php` and `tests/js/integration/schedule.test.ts`

## Phase 4: User Story 3 - See what is coming (P2)

**Independent test**: schedule three profiles on different days, then filter the dashboard. They are listed with their dates, the nearest first.

- [x] T016 [US3] Filter and count in `app/Builders/StarBuilder.php`, `app/Http/Requests/Stars/ListDashboardStarsRequest.php` and `app/Http/Controllers/Dashboard/StarController.php`
- [x] T017 [US3] Show the tab and the dates in `resources/js/Pages/Dashboard/Index.vue`
- [x] T018 [P] [US3] Word the new history entries in `resources/js/labels.ts`
- [x] T019 [US3] Test them in `tests/Feature/Dashboard/ScheduleStarsTest.php`, `tests/js/integration/dashboard.test.ts` and `tests/js/unit/labels.test.ts`

## Phase 5: Polish

- [x] T020 [P] Translate the texts in `lang/fr.json`
- [x] T021 Test the journey, the keyboard and the 390 px screen in `tests/browser/e2e/schedule.spec.ts`
- [x] T022 [P] Update `specs/003-publishing-workflow/spec.md`, `specs/005-public-demo/spec.md`, `README.md` and the documentation of the API
- [x] T023 Take the three reference images again in `tests/browser/visual/images` and look at them
- [x] T024 See a planned publication take place in the Docker image, as in quickstart.md
- [x] T025 Run every check of `AGENTS.md`

## Dependencies

Phase 1 comes first. Story 2 needs the date of story 1. Story 3 needs it too, and does not depend on story 2.
