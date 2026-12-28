# Implementation Plan: Two-factor authentication

**Branch**: `008-two-factor-authentication` | **Date**: 2026-12-28 | **Spec**: [spec.md](spec.md)

## Summary

The account keeps an encrypted key, and a small library checks the codes of the authenticator app. One action checks a code for the site, the API and the account page. `User::isEditor()`, which every right already goes through, becomes false for an editor without two-factor authentication: no policy changes.

The work ships in two pull requests, so that existing editors can turn it on before it is required.

## Technical Context

**Language/Version**: PHP 8.4 or later, TypeScript

**Primary Dependencies**: Laravel 13, Sanctum 4, Inertia 3, Vue 3. New: `pragmarx/google2fa` and `bacon/bacon-qr-code`, explained in [research.md](research.md)

**Storage**: four nullable columns on `users`, see [data-model.md](data-model.md)

**Testing**: PHPUnit, Vitest, Playwright

**Target Platform**: the existing site and API

**Constraints**: 512 MB of memory on the demo; a 390 px screen and the keyboard; the content security policy does not change; `/api/v1` stays compatible

**Scale/Scope**: one new page, one new section of the account page, one command, one optional field in the API

## Changes

### Pull request 1: turn it on, sign in with it, get back in

**Rules**

- `App\Actions\Accounts\VerifySecondFactor`: the only place where a code is checked and used up. It locks the row of the user, counts the errors, accepts a code from the app or a recovery code, and returns an enum: accepted, refused or blocked.
- `App\Actions\Accounts\EnableTwoFactor`, `DisableTwoFactor`, `RenewRecoveryCodes`, `ResetTwoFactor`: one class per use case, each in a transaction.
- `App\Support\Authenticator`: wraps the library. Creates a key, draws the QR code, checks a code at the time given by `now()`.
- `User`: `hasTwoFactor()`, casts, and the new columns in `$hidden`.

**Signing in**

- `LoginRequest::authenticate()`: with the correct password of a protected account, the session keeps the account, "remember me" and the time, for 10 minutes. The person is not signed in.
- `TwoFactorChallengeController` and `Pages/Auth/TwoFactorChallenge.vue`: one field, for either kind of code. Success signs in, renews the session and goes to the page first asked for, including a confirmation link.
- `EnsureSecondFactor`: a middleware on the site. A session of a protected account that did not pass the current second factor is signed out. This closes any way in that would forget to ask for a code, and ends the other sessions when it is turned on.
- `Api\V1\TokenController`: accepts an optional `code`, see [contracts/api.md](contracts/api.md).

**Account page**

- `TwoFactorController` and `RecoveryCodeController`, with `block-in-demo`.
- `Components/TwoFactor.vue`: its states are off, being set up, on, and new recovery codes to write down.
- `routes.json`, `lang/fr.json` and `lang/fr/*.php`.

**Emails and administration**

- `TwoFactorChanged`: one queued email for five events, listed in an enum: turned on, app replaced, turned off, reset, blocked after wrong codes.
- `php artisan user:reset-two-factor {email}`. It also works on an account without two-factor authentication, to force a new password on an editor whose account is in doubt.

### Pull request 2: require it from editors

- `User::isEditor()`: the role, and two-factor authentication or an exemption. The exemption is true in demo mode and, outside production only, for the two sample accounts.
- `SetUserRole`: refuses an account without it.
- `DisableTwoFactor`: refuses an account with the editor role, whether or not its rights are suspended.
- `HandleInertiaRequests`: shares `is_editor`, the result of the rule. `Dashboard/Index.vue` and `Dashboard/Edit.vue` use it in place of the role, and the dashboard shows the message that leads to the setup.
- `UserFactory::editor()`: gives an editor who has it. `withoutTwoFactor()` gives the other one.
- README: how to appoint an editor, and what to do on the day of the release.

Each pull request updates the specifications and the API documentation that it changes.

## Tests

| What | Where |
| --- | --- |
| Setup, replacement, turning off, recovery codes, other sessions, emails | `tests/Feature/TwoFactorTest.php` |
| Sign-in, 10-minute limit, "remember me", confirmation and reset links | `tests/Feature/Auth/TwoFactorChallengeTest.php` |
| Code used twice, clock differences, 5 errors shared by the site and the API | `tests/Feature/VerifySecondFactorTest.php` |
| Token with and without a code | `tests/Feature/Api/TokenTest.php`, `tests/Contract/ApiContractTest.php` |
| Every editor action refused, then allowed | `tests/Feature/EditorTwoFactorTest.php` |
| No readable key or recovery code in the `users` and `sessions` tables | `tests/Feature/TwoFactorTest.php` |
| Commands and exemptions, including in production | `tests/Feature/SetUserRoleTest.php`, `ResetTwoFactorTest.php`, `DemoModeTest.php` |
| Account page and code page | `tests/js/integration` |
| Whole journey, keyboard and 390 px screen | `tests/browser/e2e/two-factor.spec.ts` |

The browser test computes its codes with the crypto module of Node. A code is refused the second time, so the sign-in that follows a setup uses the code of the next 30 seconds, which is accepted early.

## Release

1. Merge pull request 1. Nothing changes for anyone who does not turn it on.
2. Each editor chooses a new password, then turns it on. If an account is in doubt, run `user:reset-two-factor`.
3. Merge pull request 2. An editor who has not done it keeps the rights of a contributor until they do.

The public demo needs none of this: it is exempt, and shows none of it.

To go back, revert the code of pull request 2, then of pull request 1. **Rolling back the migration deletes the keys**, so everyone would have to set it up again.

## Risks

- **The application key is lost or changed**: the keys of the accounts can no longer be read, and only the recovery codes still let their owners in. Laravel's `APP_PREVIOUS_KEYS` covers a planned change. The README must say so.
- **A wrong server clock**: every code is refused. Recovery codes still work.
- **Someone who knows the password can block the codes for 15 minutes at a time**: the owner is told by email. A new password stops it.

## Constitution Check

Checked before the research and again after the design: no departure.

- **One rule, one place**: `VerifySecondFactor` for codes, `User::isEditor()` for rights. The site and the API share both.
- **Review before publication**: rights are still checked on the locked row, by the same policy.
- **Behaviour is tested**: see the table above.
- **Types all the way**: results and events are enums. The page receives typed data.
- **As simple as the need**: no new table, no Fortify. Two dependencies, for a need that Laravel does not cover.
- **Constraints**: the API only gains an optional field, and the migration only adds nullable columns.

## Project Structure

```text
specs/008-two-factor-authentication/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/api.md
└── checklists/requirements.md

app/
├── Actions/Accounts/        # new
├── Console/Commands/
├── Enums/
├── Http/Controllers/        # Auth/, Api/V1/ and the account page
├── Http/Middleware/
├── Notifications/
└── Support/

resources/js/
├── Components/TwoFactor.vue
└── Pages/Auth/TwoFactorChallenge.vue
```

**Structure Decision**: the existing structure. `Actions/Accounts` is new, next to `Actions/Stars`.
