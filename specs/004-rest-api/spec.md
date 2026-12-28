# Feature Specification: REST API

**Feature Branch**: `main` (written after the fact)

**Created**: 2026-12-26

**Status**: Implemented

**Input**: Describe the existing behaviour, as the base for the next changes.

## User Scenarios & Testing

### User Story 1 - Read the directory (Priority: P1)

A developer shows stars in another application, without an account.

**Why this priority**: It is useful alone and needs no setup.

**Independent Test**: `tests/Feature/Api/StarApiTest.php`

**Acceptance Scenarios**:

1. **Given** published profiles, **When** the developer calls `GET /api/v1/stars`, **Then** they receive a page of results and links to the others.
2. **Given** a category or a search, **When** it is added to the call, **Then** the results and their order match those of the catalogue, biographies included. The passages that the catalogue shows are not in the answer.
3. **Given** an unknown category, **When** it is sent, **Then** the answer is an error 422 that names the field.

### User Story 2 - Write from another tool (Priority: P2)

A contributor or an editor manages profiles from a script, with the same rights as on the site.

**Why this priority**: The site already covers this need for people.

**Independent Test**: `tests/Feature/Api/TokenTest.php` and `tests/Feature/Api/StarApiTest.php`

**Acceptance Scenarios**:

1. **Given** valid credentials, **When** they are sent to `POST /api/v1/tokens`, **Then** the answer contains a token, shown once.
2. **Given** a token, **When** its owner creates, edits, submits, publishes or deletes a profile, **Then** the rules of the site apply.
3. **Given** a token, **When** its owner revokes it, with the API or on the account page, **Then** it stops working.
4. **Given** one or more tokens, **When** their owner changes or resets the account password, **Then** all of them stop working.

### User Story 3 - Discover the API (Priority: P3)

A developer reads the documentation and tries a call from the browser.

**Why this priority**: It saves time, but the API works without it.

**Independent Test**: Open `/api/documentation`.

**Acceptance Scenarios**:

1. **Given** the documentation page, **When** the developer opens a route, **Then** its parameters and answers are described.

### Edge Cases

- No token on a write: error 401.
- An unknown profile or an unpublished profile the caller cannot see: error 404 in either case.
- A right is missing on a write: error 403.
- A status change outside the workflow: error 409.
- Six token requests within a minute: the next one receives an error 429.
- An account with 25 active tokens receives an error 422 until one expires or is revoked. On the demo, the oldest one is replaced.
- Too many failed sign-ins within a minute, on the site or the API: a token request receives an error 429. The limits are 5 for one account from one IP address, 10 for one account and 20 for one IP address.
- An address written with invisible characters, which some databases ignore: the same answer as a wrong password, on the site and the API. Otherwise each spelling would give new attempts on the same account.
- Repeated profile mutations from one account or IP address receive an error 429.

## Requirements

### Functional Requirements

- **FR-001**: Reading published profiles MUST NOT require a token.
- **FR-002**: Writing MUST require a token and a confirmed email address. Revoking a token MUST only require this token.
- **FR-003**: A token MUST give its owner access to the profiles they can see on the site.
- **FR-004**: Writes MUST go through the same rules as the site.
- **FR-005**: Errors MUST be in JSON, with a standard HTTP status.
- **FR-006**: Token requests MUST be limited to 6 per minute.
- **FR-007**: Answers under `/api/v1` MUST stay compatible. A breaking change needs a new version.
- **FR-008**: The documentation MUST be regenerated with every change to the API.
- **FR-009**: Reading a hidden unpublished profile MUST return the same 404 response as an unknown profile.
- **FR-010**: Profile mutations MUST share the site's account and IP rate limits.
- **FR-011**: A new token MUST stop working after one year. Its answer gives the date.
- **FR-012**: An account with two-factor authentication MUST give a code to get a token, as described in [its contract](../008-two-factor-authentication/contracts/api.md).
- **FR-013**: An account MUST NOT have more than 25 active API tokens. Issuance MUST serialize the quota check with token creation.

### Key Entities

- **Token**: belongs to a user, has the name of a device, and is revoked individually or when the owner changes or resets their password or deletes their account.

### Routes

| Method | Address | Purpose |
| --- | --- | --- |
| `GET` | `/api/v1/stars` | List and search |
| `GET` | `/api/v1/stars/{slug}` | Read a profile |
| `POST` | `/api/v1/stars` | Create a draft |
| `PUT` | `/api/v1/stars/{slug}` | Replace the content |
| `PATCH` | `/api/v1/stars/{slug}/status` | Submit, publish or unpublish |
| `DELETE` | `/api/v1/stars/{slug}` | Delete |
| `POST` | `/api/v1/tokens` | Get a token |
| `DELETE` | `/api/v1/tokens/current` | Revoke the current token |

## Success Criteria

### Measurable Outcomes

- **SC-001**: A developer gets a first result with a single call and no account.
- **SC-002**: Every route is in the documentation.

## Assumptions

- A profile in review or in draft is not in the list, even with a token. Its owner reads it by its address.
- A token has the same rights as its owner. There are no restricted tokens.
