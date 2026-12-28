# Research: Two-factor authentication

Versions and licences were read from Packagist and GitHub on 2026-12-28.

## Checking the codes

**Decision**: `pragmarx/google2fa` 9 (MIT).

**Rationale**: Laravel has nothing for this in its framework. The library is small, maintained, and the one that Laravel's own Fortify uses. `verifyKeyNewer()` refuses a code already used. Two details matter:

- It returns the time step of the code only if the previous one is not `null`. Pass 0 the first time.
- It reads the clock of the server itself. Pass the time from `now()`, so that tests can move it.

**Alternatives considered**:

- Laravel Fortify: it depends on the same two libraries, and on passkeys. It brings its own sign-in, while ours has rules of its own: shared limits, unconfirmed accounts, same answer in every case. It does not cover the API tokens.
- Writing it: about 30 lines, but a security mistake would be ours to find.

## Drawing the QR code

**Decision**: `bacon/bacon-qr-code` 3 (BSD 2-Clause), as SVG on the server, shown as a `data:` image.

**Rationale**: the content security policy already allows `data:` images, and nothing is added to the pages of visitors. The key must never go to an outside service that draws QR codes.

**Alternatives considered**: a JavaScript library, which adds weight to the page for the same result. The key as text alone, which is long to type on a phone.

## An unfinished setup

**Decision**: the new key waits in the session, encrypted, for 10 minutes. The account only changes when a correct code arrives.

**Rationale**: leaving the page leaves nothing behind, and the old app works until the new one is confirmed. Sessions are stored in the database without encryption, so the key is encrypted on its own.

**Alternatives considered**: a second column for the waiting key, which would need cleaning up.

## Recovery codes

**Decision**: random codes of 16 letters and digits, stored as SHA-256 hashes. Setting up an app always creates 8 new ones. They travel to the page once, encrypted in the session, and the page is kept out of the readable browser history with Inertia's `encryptHistory()`.

**Rationale**: a slow hash protects passwords that people choose. These codes are random and too long to guess, so a fast one is enough, and checking 8 of them stays quick.

**Alternatives considered**: encrypted codes that can be shown again. Someone with an open session could then read them.

## Ending the other sessions

**Decision**: a session records which second factor it passed, by its confirmation date. `EnsureSecondFactor` compares it with the account on each request. Turning it on, or replacing the app, also renews the "remember me" token, and turning it on deletes the API tokens.

**Rationale**: it works with every session driver, and protects any future way to sign in. A session opened by a "remember me" cookie is accepted: the cookie can only have been given after a code, since older ones no longer work.

**Alternatives considered**:

- `logoutOtherDevices()`: it needs the password in clear at the last step of the setup, when only the code is asked.
- Deleting rows of the `sessions` table: it only works with the database driver.

The middleware must call `logoutCurrentDevice()`. `logout()` would renew the "remember me" token and sign out the legitimate browsers too.

## Between the password and the code

**Decision**: `attemptWhen()` stays. Its condition notices a protected account and stops the sign-in, and `LoginRequest` then asks for the code rather than reporting an error.

**Rationale**: the timing protection and the shared limits stay as they are. A correct password is not counted as a failure.

**Alternatives considered**: signing in first, then restricting the session until the code. Every route would have to remember to check it.

## Counting wrong codes

**Decision**: Laravel's `RateLimiter`, 5 errors in 15 minutes per account. A success does not reset the count.

**Rationale**: if it did, each sign-in of the owner would give 5 more tries to someone else. The check and the count both happen while the row of the user is locked, so that requests sent together cannot go over the limit.

The count is stored in the database by default. The transaction must therefore end normally on a wrong code: an exception would undo the count.

## Suspending the rights of an editor

**Decision**: `User::isEditor()` includes the condition.

**Rationale**: `StarPolicy` and `StarBuilder` are the only places in the application that use it, for the site and the API. The refusals of the API stay the same as for a contributor.

**Alternatives considered**: a middleware on the editor routes. Contributors use the same routes, and the API would need its own.
