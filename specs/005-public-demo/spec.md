# Feature Specification: Public demo

**Feature Branch**: `main` (written after the fact)

**Created**: 2026-12-26

**Status**: Implemented

**Input**: Describe the existing behaviour, as the base for the next changes.

## User Scenarios & Testing

### User Story 1 - Try the site in one click (Priority: P1)

A recruiter or a developer explores the dashboard without signing up.

**Why this priority**: It is the reason the demo exists.

**Independent Test**: `tests/Feature/DemoModeTest.php`

**Acceptance Scenarios**:

1. **Given** the sign-in page, **When** the visitor picks the editor or the contributor account, **Then** they reach the dashboard in one click.
2. **Given** a signed-in visitor, **When** they create, edit or publish a profile, **Then** it works as on a real site.
3. **Given** changes from earlier visitors, **When** the server restarts, **Then** the original content is back.

### User Story 2 - Leave the demo usable for the next visitor (Priority: P1)

Visitors share two accounts. None of them can lock the others out or put pictures online.

**Why this priority**: A single visitor could otherwise break the demo.

**Independent Test**: `tests/Feature/DemoModeTest.php`

**Acceptance Scenarios**:

1. **Given** the demo, **When** a visitor tries to sign up, or to change or delete an account, **Then** it is refused.
2. **Given** the demo, **When** a visitor sends an image from the site or the API, **Then** it is refused.

### Edge Cases

- The server sleeps after 15 minutes without a visit: the next page takes about a minute.
- The demo content is loaded on a real production site by mistake: it is refused, because its password is public.

## Requirements

### Functional Requirements

- **FR-001**: Demo mode MUST be off by default and turned on with one setting.
- **FR-002**: The demo MUST offer one editor and one contributor account.
- **FR-003**: The demo MUST refuse sign-ups, account changes and image uploads.
- **FR-004**: The demo MUST start from the same content each time, without an outside database.
- **FR-005**: The demo MUST send no email.
- **FR-006**: The stars MUST be fictional and their portraits marked as AI-generated. The author of the project is the only exception.
- **FR-007**: A change on `main` MUST be deployed once its checks have passed. Each pull request MUST have its own temporary demo.
- **FR-008**: A dependency update MUST wait three days before it is merged automatically, unless it fixes a security flaw.
- **FR-009**: The server MUST draw the catalogue and the profiles. If that stops, the browser MUST draw them instead.
- **FR-010**: The account page of the demo MUST NOT show or revoke API tokens: its accounts are shared. Once an account has 25 active tokens, a new one MUST replace the oldest, so that a visitor cannot lock out the others.
- **FR-011**: The demo MUST hide and refuse two-factor authentication, for the same reason. Its editor MUST be able to publish without it.

## Success Criteria

### Measurable Outcomes

- **SC-001**: The demo costs nothing and runs with 512 MB of memory.
- **SC-002**: A visitor reaches the dashboard in two clicks from the home page.
- **SC-003**: No action of a visitor lasts beyond the next restart.

## Assumptions

- Losing the changes made by visitors is acceptable.
- A publication scheduled on the demo only takes place if the demo stays awake until then, see [Scheduled publication](../010-scheduled-publication/spec.md).
- A slow first page after a pause is acceptable for a free service.
