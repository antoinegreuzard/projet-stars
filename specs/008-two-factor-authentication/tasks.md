# Tasks: Two-factor authentication

**Input**: Design documents from `specs/008-two-factor-authentication/`

**Tests**: required by the constitution: a change in behaviour comes with a test.

**Organization**: by user story. Phases 1 to 6 are pull request 1, phase 7 is pull request 2.

## Phase 1: Setup

- [x] T001 Add `pragmarx/google2fa` and `bacon/bacon-qr-code` to `composer.json` and `composer.lock`

## Phase 2: Foundational

- [x] T002 Add the four columns of `users` in `database/migrations/2026_12_28_110000_add_two_factor_to_users_table.php`, see `User.two_factor_secret`, `User.two_factor_confirmed_at`, `User.two_factor_last_step` and `User.two_factor_recovery_codes` in data-model.md
- [x] T003 Add the casts, hidden attributes and `hasTwoFactor()` to `app/Models/User.php`, and a `withTwoFactor()` state to `database/factories/UserFactory.php`
- [x] T004 [P] Wrap the libraries in `app/Support/Authenticator.php`
- [x] T005 Check and use up a code in `app/Actions/Accounts/VerifySecondFactor.php`, with its result in `app/Enums/SecondFactorResult.php`
- [x] T006 [P] Add the email in `app/Notifications/TwoFactorChanged.php`, with its events in `app/Enums/TwoFactorEvent.php`
- [x] T007 Test codes used twice, clock differences and the limit in `tests/Feature/VerifySecondFactorTest.php`

## Phase 3: User Story 1 - Protect one's account (P1)

**Independent test**: turn it on, sign out, then sign in with the password and a code.

- [x] T008 [US1] Turn it on or replace the app in `app/Actions/Accounts/EnableTwoFactor.php`
- [x] T009 [US1] Add the setup routes in `app/Http/Controllers/TwoFactorController.php` and `routes/web.php`
- [x] T010 [US1] Stop the sign-in of a protected account in `app/Http/Requests/Auth/LoginRequest.php`
- [x] T011 [US1] Ask for the code in `app/Http/Controllers/Auth/TwoFactorChallengeController.php` and `resources/js/Pages/Auth/TwoFactorChallenge.vue`
- [x] T012 [US1] End the sessions that did not pass it in `app/Http/Middleware/EnsureSecondFactor.php` and `bootstrap/app.php`
- [x] T013 [US1] Add the section of the account page in `resources/js/Components/TwoFactor.vue`
- [x] T014 [US1] Test the setup in `tests/Feature/TwoFactorTest.php` and the sign-in in `tests/Feature/Auth/TwoFactorChallengeTest.php`

## Phase 4: User Story 3 - Use the API with a protected account (P1)

**Independent test**: request a token without a code, with a wrong code, then with a correct one.

- [x] T015 [US3] Accept `code` in `app/Http/Controllers/Api/V1/TokenController.php`, as in contracts/api.md, and regenerate the API documentation
- [x] T016 [US3] Test each answer in `tests/Feature/Api/TokenTest.php`

## Phase 5: User Story 4 - Get back in without the phone (P2)

**Independent test**: a recovery code works once; the command resets the account.

- [x] T017 [US4] Renew the recovery codes in `app/Actions/Accounts/RenewRecoveryCodes.php` and `app/Http/Controllers/RecoveryCodeController.php`
- [x] T018 [US4] Reset an account in `app/Actions/Accounts/ResetTwoFactor.php` and `app/Console/Commands/ResetTwoFactor.php`
- [x] T019 [US4] Test the command in `tests/Feature/ResetTwoFactorTest.php`

## Phase 6: User Story 5 - Turn it off (P3), and end of pull request 1

**Independent test**: turn it off, then sign in with the password alone.

- [x] T020 [US5] Turn it off in `app/Actions/Accounts/DisableTwoFactor.php`
- [x] T021 [P] Hide and refuse the setup on the demo, tested in `tests/Feature/DemoModeTest.php`
- [x] T022 [P] Translate the texts in `lang/fr.json`
- [x] T023 [P] Test the pages in `tests/js/integration/two-factor.test.ts` and the journey in `tests/browser/e2e/two-factor.spec.ts`
- [x] T024 Update `specs/002-accounts-and-roles/spec.md`, `specs/004-rest-api/spec.md`, `specs/005-public-demo/spec.md` and `README.md`
- [x] T025 Run every check of `AGENTS.md` and quickstart.md

## Phase 7: User Story 2 - Require it to publish (P1), pull request 2

**Independent test**: each editor action is refused, then allowed once it is on.

- [ ] T026 [US2] Include the condition and the exemption in `isEditor()` of `app/Models/User.php`, and update `database/factories/UserFactory.php`
- [ ] T027 [US2] Refuse the role without it in `app/Console/Commands/SetUserRole.php`, and turning it off with the role in `app/Actions/Accounts/DisableTwoFactor.php`
- [ ] T028 [US2] Share `is_editor` in `app/Http/Middleware/HandleInertiaRequests.php`, use it in `resources/js/Pages/Dashboard/Index.vue` and `resources/js/Pages/Dashboard/Edit.vue`, and show the message
- [ ] T029 [US2] Test each editor action in `tests/Feature/EditorTwoFactorTest.php`, and the exemptions in `tests/Feature/SetUserRoleTest.php`
- [ ] T030 [US2] Update `specs/002-accounts-and-roles/spec.md`, `specs/005-public-demo/spec.md` and `README.md`

## Dependencies

- Phase 2 blocks every story. US1 comes first: US3, US4 and US5 need an account that has it on.
- US3, US4 and US5 do not depend on each other.
- US2 has priority P1 but ships last, so that editors can turn it on before it is required.

## Parallel work

- T004 and T006 touch separate files. So do T021, T022 and T023.
- Once US1 is done: T015, T017 and T020.

## Strategy

US1 alone already protects those who choose it. Pull request 1 adds the ways out and the API, without which it should not ship. Pull request 2 reaches the goal of the feature.
