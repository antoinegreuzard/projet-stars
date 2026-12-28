# Feature Specification: Two-factor authentication

**Feature Branch**: `008-two-factor-authentication`

**Created**: 2026-12-28

**Status**: Draft

**Input**: User description: "Two-factor authentication for accounts, at least for editors, who can publish: a stolen password must no longer be enough to publish, on the site or with the API."

## User Scenarios & Testing

### User Story 1 - Protect one's account (Priority: P1)

A person turns on two-factor authentication on their account page, with an authenticator app on their phone. From then on, signing in takes their password and a code from the app.

**Why this priority**: Everything else depends on it. On its own, it already protects those who choose it.

**Independent Test**: Turn it on for an account, sign out, then check that the password alone no longer opens the dashboard and that the password and a code do.

**Acceptance Scenarios**:

1. **Given** an account without two-factor authentication, **When** the person enters their current password and starts the setup, **Then** they see a QR code to scan and the same key as text.
2. **Given** a started setup, **When** the person enters a correct code from the app, **Then** two-factor authentication is on and their recovery codes are shown, once.
3. **Given** a started setup, **When** the person enters a wrong code or leaves the page, **Then** nothing changes and they still sign in with their password alone.
4. **Given** two-factor authentication is on, **When** the person signs in with the correct password, **Then** they are asked for a code and are not signed in yet.
5. **Given** the code is asked, **When** they enter a correct one, **Then** they reach the page they wanted.
6. **Given** an account open in two browsers and with API tokens, **When** two-factor authentication is turned on, **Then** the other browser is signed out and the tokens stop working.
7. **Given** two-factor authentication is turned on, off or reset, or the app is replaced, **When** the change is saved, **Then** the person is told by email.

### User Story 2 - Require it to publish (Priority: P1)

An editor without two-factor authentication keeps their role but cannot use it: they have the rights of a contributor until they turn it on.

**Why this priority**: This is the purpose of the feature. An editor account protected by a password alone is what an attacker would look for.

**Independent Test**: With an editor who has not turned it on, try each editor action on the site and with the API, then again after turning it on.

**Acceptance Scenarios**:

1. **Given** an editor without two-factor authentication, **When** they open the dashboard, **Then** they are signed in, and a message explains what they cannot do yet and leads to the setup.
2. **Given** the same editor, **When** they try to publish, unpublish or change the profile of someone else, on the site or with the API, **Then** it is refused as for a contributor.
3. **Given** the same editor, **When** they turn it on, **Then** they have all the rights of an editor at once.
4. **Given** a contributor without two-factor authentication, **When** the administrator gives them the editor role, **Then** the command refuses, says why and changes nothing.
5. **Given** an editor, **When** they try to turn it off, **Then** it is refused. They can replace the app.

### User Story 3 - Use the API with a protected account (Priority: P1)

A developer asks for an API token with their password and a code.

**Why this priority**: Without it, the API would be a way around the code, or closed to editors.

**Independent Test**: Ask for a token for a protected account without a code, with a wrong code, then with a correct one.

**Acceptance Scenarios**:

1. **Given** a protected account, **When** a token is requested with the correct password and no code, **Then** no token is given and the answer says that a code is needed.
2. **Given** a protected account, **When** a token is requested with the password and a correct code, **Then** the token is created as today.
3. **Given** a token created this way, **When** it is used, **Then** no code is asked again until it expires or is revoked.
4. **Given** an account without two-factor authentication, **When** a token is requested, **Then** nothing changes from today.

### User Story 4 - Get back in without the phone (Priority: P2)

A person who lost their phone signs in with a recovery code. If they lost these too, the administrator helps them.

**Why this priority**: A lost phone would otherwise lock a person out for good, but it is rare.

**Independent Test**: Sign in with a recovery code, check that it does not work twice, then reset an account with the administration command.

**Acceptance Scenarios**:

1. **Given** a protected account, **When** the person enters an unused recovery code instead of a code from the app, **Then** they are signed in and told how many are left.
2. **Given** a recovery code already used, **When** it is entered again, **Then** it is refused.
3. **Given** a person who changes phones, **When** they enter their password and a code or a recovery code, **Then** they can set up another app. The old one works until the new one is confirmed.
4. **Given** a signed-in person, **When** they ask for new recovery codes with their password and a code, **Then** the old ones stop working.
5. **Given** a person who lost both, **When** the administrator resets their two-factor authentication, **Then** every session and API token of the account ends, and the person receives a link to choose a new password before they can sign in.

### User Story 5 - Turn it off (Priority: P3)

A contributor who no longer wants it turns it off.

**Why this priority**: It is optional for contributors, so they can leave it.

**Independent Test**: Turn it off on a contributor account, then sign in with the password alone.

**Acceptance Scenarios**:

1. **Given** a protected contributor, **When** they enter their password and a code or a recovery code, **Then** it is off and their recovery codes no longer exist.
2. **Given** an open session left unattended, **When** someone tries to turn it off without a code, **Then** it is refused.

### Edge Cases

- The password is correct but the code is never entered: the person is not signed in, and has to start again after 10 minutes.
- The password is changed or reset from a link: two-factor authentication stays on, and the next sign-in asks for a code.
- "Remember me" is ticked: it only takes effect once the code is accepted.
- The same code is entered twice, even within its validity: the second time is refused.
- The clock of the phone is slightly off: the code just before or just after the current one is accepted.
- Five wrong codes for one account: no code is checked for 15 minutes, on the site or the API, and the person is told by email that someone knows their password.
- A protected account signs in from a confirmation link: the code is asked too.
- The account is deleted: its key and its recovery codes are deleted with it.
- An editor becomes a contributor again: two-factor authentication stays on, and they may now turn it off.
- Editors who exist on the day of the release: they lose their editor rights until they turn it on.
- The demo: its accounts are shared, so the setup is hidden and refused, and its editor can publish without a code.

## Requirements

### Functional Requirements

**Setting up**

- **FR-001**: Any person MUST be able to turn on two-factor authentication with a standard authenticator app. Starting the setup MUST require the current password, and finishing it MUST require a correct code.
- **FR-002**: Turning it on MUST give 8 recovery codes, shown once, each usable once.
- **FR-003**: Turning it on MUST sign out every other session and revoke every API token of the account. Replacing the app MUST sign out every other session and give new recovery codes.
- **FR-004**: Replacing the app, asking for new recovery codes and turning it off MUST each require the current password and a code. A recovery code MUST be accepted in its place, except to ask for new recovery codes.
- **FR-005**: The account page MUST say whether it is on, and how many recovery codes are left.
- **FR-006**: The person MUST be told by email when it is turned on, turned off or reset, and when the app is replaced. The email MUST NOT contain a code or a key.

**Signing in**

- **FR-007**: The site and the API MUST NOT give access to a protected account with the password alone, whatever the way in: sign-in form, reset link, confirmation link or token request.
- **FR-008**: A code MUST only be asked once the password is correct, so that nobody else learns that the account exists or is protected.
- **FR-009**: A code from the app MUST be refused if it was already used, or if it is not the current one, the one before or the one after.
- **FR-010**: After 5 wrong codes for an account in 15 minutes, none MUST be checked until these 15 minutes have passed. The site, the API and the account page MUST share this count, recovery codes included, and the person MUST be told by email once per block.
- **FR-011**: The answer to a token request without a code MUST let a program know that a code is needed. Nothing else in the API MUST change.

**Editors**

- **FR-012**: An editor without two-factor authentication MUST have exactly the rights of a contributor, on the site and with the API, and MUST be told why.
- **FR-013**: The administration command MUST refuse to give the editor role to an account without two-factor authentication.
- **FR-014**: An editor MUST NOT be able to turn it off.

**Recovery and protection**

- **FR-015**: The administrator MUST be able to reset the two-factor authentication of an account with a command, never through a form or the API. The reset MUST end its sessions and tokens, make its password unusable and send a link to choose a new one.
- **FR-016**: Someone who reads a copy of the database MUST NOT be able to produce a valid code or read a recovery code from it.
- **FR-017**: Demo mode MUST hide and refuse the setup, and MUST NOT require it. The sample accounts of a development installation MUST be exempt too, and this exemption MUST NOT be possible in production outside demo mode.

### Rights

| Action | Contributor | Editor without it | Editor with it |
| --- | --- | --- | --- |
| Sign in and edit their own drafts | Yes | Yes | Yes |
| See or edit the unpublished profiles of others | No | No | Yes |
| Publish or unpublish | No | No | Yes |
| Turn it on | Yes | Yes | Already on |
| Turn it off | Yes | Not applicable | No |

### Key Entities

- **Second factor**: belongs to one user. A secret key shared with the authenticator app, and the date it was confirmed. Without that date, the setup is not finished and has no effect.
- **Recovery code**: belongs to a second factor, and is used at most once.

## Success Criteria

### Measurable Outcomes

- **SC-001**: With only the password of a protected account, no way into the site or the API gives access to it.
- **SC-002**: No request from an editor without two-factor authentication can publish, unpublish or change the profile of someone else.
- **SC-003**: A person who already has an authenticator app turns it on in less than two minutes.
- **SC-004**: Signing in takes one more step and one more field, no more.
- **SC-005**: Someone who knows the password and tries codes at the highest rate allowed has less than one chance in 500 of finding one in a day.
- **SC-006**: A visitor of the demo still reaches the dashboard in one click from the sign-in page, and can publish.
- **SC-007**: API programs that use an account without two-factor authentication keep working without a change.

## Assumptions

- Editors have a phone or a computer with an authenticator app.
- Codes by SMS or email are out of scope: SMS costs money, and an email code protects less, since the mailbox already resets the password.
- Passkeys and security keys are out of scope. They could be added later.
- Trusting a device for some time is out of scope: "Remember me" already avoids signing in each time.
- The administrator checks who is asking before a reset. The site cannot do it.
- Until an existing editor turns it on, a thief who has their password could turn it on in their place. The email tells the editor, and the administrator can reset the account. To close this gap, existing editors choose a new password and turn it on right after the release.
- Emails are delivered on a real site. Accounts already depend on them to confirm their address.

## Effect on other specifications

To update in the pull request that implements the feature:

- **002, Accounts and roles**: sign-in, the conditions to become an editor and the rights table.
- **004, REST API**: the token request.
- **005, Public demo**: the exemption.

The README also explains how to appoint an editor and how to get a token.
