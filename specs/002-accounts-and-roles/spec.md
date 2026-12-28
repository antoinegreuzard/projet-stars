# Feature Specification: Accounts and roles

**Feature Branch**: `main` (written after the fact)

**Created**: 2026-12-26

**Status**: Implemented

**Input**: Describe the existing behaviour, as the base for the next changes.

## User Scenarios & Testing

### User Story 1 - Join as a contributor (Priority: P1)

A person signs up, confirms their email address, signs in and reaches the dashboard.

**Why this priority**: Nobody writes without an account.

**Independent Test**: `tests/Feature/Auth`

**Acceptance Scenarios**:

1. **Given** a new email address, **When** the person signs up, **Then** they receive a generic continuation, become a contributor and receive a confirmation link.
2. **Given** an unconfirmed address, **When** the person opens the dashboard, **Then** they are asked to confirm it first.
3. **Given** a forgotten password, **When** the person asks for a new one, **Then** they receive a link to choose it.
4. **Given** a confirmation link was just sent to an address, **When** another account requests one for the same address, **Then** no additional link is sent for one hour.
5. **Given** an existing or unused address, **When** a visitor submits registration or password recovery, **Then** the public response does not reveal whether an account exists.
6. **Given** a confirmation link opened by a visitor, **When** they log in with the password of the account, **Then** the address is confirmed. A new password chosen from a reset link confirms it too.

### User Story 2 - Appoint an editor (Priority: P2)

The person who runs the site gives the editor role to someone they trust.

**Why this priority**: Without an editor, nothing gets published. One is enough to start.

**Independent Test**: `tests/Feature/SetUserRoleTest.php`

**Acceptance Scenarios**:

1. **Given** a contributor with two-factor authentication, **When** the administrator runs `php artisan user:role address@example.com editor`, **Then** the person can publish.
2. **Given** an unknown role or address, **When** the command runs, **Then** it fails, says why and changes nothing.
3. **Given** a contributor without two-factor authentication, **When** the administrator gives them the editor role, **Then** the command fails, says why and changes nothing.

### User Story 3 - Manage one's account (Priority: P3)

A person changes their name, email address or password, or deletes their account.

**Why this priority**: Expected of any account, but the directory works without it.

**Independent Test**: `tests/Feature/ProfileTest.php`

**Acceptance Scenarios**:

1. **Given** a new email address, **When** the person saves it, **Then** they have to confirm it.
2. **Given** the correct password, **When** the person deletes their account, **Then** it disappears. The profiles they wrote stay, without an author.
3. **Given** existing API tokens, **When** the person changes or resets their password, **Then** every API token is revoked.
4. **Given** the account open in two browsers, **When** the password is changed in one, or reset, **Then** the other is signed out at its next request.
5. **Given** an open session, **When** someone saves another email address without the current password, **Then** it is refused.
6. **Given** a lost device, **When** the person revokes its API token on the account page, **Then** this token stops working at once and the others keep working.
7. **Given** an account with two-factor authentication, **When** the person signs in with their password, **Then** a code is asked too. See [the specification](../008-two-factor-authentication/spec.md).

### Edge Cases

- Someone sends a role in a sign-up or account form: it is ignored.
- Someone tries many passwords: the sign-in is blocked for a while after five failures.
- Someone tries many accounts from one IP address, or one account from many: the sign-in is blocked for a while after 20 failures from the IP address, or 10 on the account. On the demo, whose passwords are public, failures on an account do not block the other visitors.
- Someone repeatedly signs up from one address: registration is blocked for a while after five attempts.
- Someone repeatedly submits registration or password recovery: attempts are limited by IP address and submitted email.
- Someone with 25 active API tokens must revoke one before creating another. Expired tokens do not count.
- Repeated token revocations are limited per account and IP address, including attempts for unknown identifiers.

## Requirements

### Functional Requirements

- **FR-001**: A new account MUST be a contributor.
- **FR-002**: The role MUST only change through the administration command, never through a form or the API.
- **FR-003**: The dashboard and API writes MUST require a confirmed email address.
- **FR-004**: Changing the email address or the password and deleting the account MUST require the current password. After five errors in a minute, it MUST NOT be checked for a while.
- **FR-005**: Repeated sign-in failures MUST be slowed down per account and IP address together, per account and per IP address. The site and the API MUST share the counts.
- **FR-006**: Deleting an account MUST keep its profiles and their history, and delete its API tokens.
- **FR-007**: Password-reset and confirmation links MUST use the configured application origin, never request host headers.
- **FR-008**: Changing or resetting a password MUST revoke every API token belonging to the account, and sign out every other session.
- **FR-009**: Confirmation links MUST be limited per normalized email address independently of account deletion.
- **FR-010**: Registration, password recovery, sign-in and token requests MUST NOT reveal whether an email address already belongs to an account, by their answer or by the time it takes.
- **FR-011**: A new account MUST confirm its email address before web sign-in or API token creation. An account that changes its address later can still sign in.
- **FR-012**: Opening a confirmation link MUST NOT be enough to activate an account: the person also signs in with its password, or chooses a new one from a reset link.
- **FR-013**: The account page MUST list at most the 25 active API tokens of the person, with their name and their dates of creation, last use and expiry, never the token itself. The person MUST be able to revoke each of them without their password, and MUST NOT reach those of someone else. Revocation MUST use a bounded ownership query.
- **FR-014**: Any person MUST be able to protect their account with two-factor authentication, as described in [specification 008](../008-two-factor-authentication/spec.md).
- **FR-015**: An editor without two-factor authentication MUST have the rights of a contributor until they turn it on, and MUST NOT be able to turn it off afterwards.

### Rights

| Action | Visitor | Contributor | Editor |
| --- | --- | --- | --- |
| See a published profile | Yes | Yes | Yes |
| See an unpublished profile | No | Their own | Yes |
| Create a profile | No | Yes | Yes |
| Edit or delete a profile | No | Their own drafts | Yes |
| Submit for review, or take back | No | Their own | Yes |
| Publish or unpublish | No | No | Yes |

The last column needs two-factor authentication: without it, an editor has the rights of a contributor.

### Key Entities

- **User**: name, email address, password and role, contributor or editor.

## Success Criteria

### Measurable Outcomes

- **SC-001**: Each line of the rights table gives the same answer on the site and in the API.
- **SC-002**: No request from a contributor can give them the editor role.

## Assumptions

- The administrator has access to the server. There is no screen to manage users.
- Two roles are enough.
