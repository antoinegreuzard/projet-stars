# Feature Specification: Publishing workflow

**Feature Branch**: `main` (written after the fact)

**Created**: 2026-12-26

**Status**: Implemented

**Input**: Describe the existing behaviour, as the base for the next changes.

## User Scenarios & Testing

### User Story 1 - Write and submit a profile (Priority: P1)

A contributor writes a draft, comes back to it, then submits it for review.

**Why this priority**: It is how content enters the directory.

**Independent Test**: `tests/Feature/Dashboard/ManageStarsTest.php`

**Acceptance Scenarios**:

1. **Given** a contributor, **When** they save a new profile, **Then** it is a draft that only they and editors can see.
2. **Given** their draft, **When** they submit it, **Then** it is in review and they can no longer edit it.
3. **Given** their profile in review, **When** they take it back, **Then** it is a draft they can edit again.
4. **Given** someone else's draft, **When** they try to open or change it, **Then** it is refused.

### User Story 2 - Review and publish (Priority: P1)

An editor sees what is waiting for review, corrects it if needed, then publishes it or sends it back.

**Why this priority**: Nothing becomes public without this step.

**Independent Test**: `tests/Feature/Dashboard/PublishStarsTest.php`

**Acceptance Scenarios**:

1. **Given** profiles from several authors, **When** an editor opens the dashboard, **Then** they see all of them, with a count for each status and a filter.
2. **Given** a profile in review, **When** the editor publishes it, **Then** it joins the catalogue and its author receives an email.
3. **Given** a published profile, **When** the editor unpublishes it, **Then** it leaves the catalogue and becomes a draft.

### User Story 3 - Know who changed what (Priority: P2)

An author or an editor reads the history of a profile.

**Why this priority**: It helps when several people work on the same profile. Publishing works without it.

**Independent Test**: `tests/Feature/Dashboard/ManageStarsTest.php`

**Acceptance Scenarios**:

1. **Given** a profile, **When** someone changes its category, **Then** the history shows who, when and which field.
2. **Given** a form saved without any change, **When** the page reloads, **Then** the history has no new entry.
3. **Given** a biography of several paragraphs, **When** its author only adds a portrait, **Then** the new entry mentions the portrait alone.

### Edge Cases

- Two people act on a profile at the same time: the rules are checked again on its current state, and the second action is refused if it no longer applies.
- Two profiles have the same name: the second address gets a random ending, even when both are created at the same moment.
- Concurrent creations cannot reserve more profile or portrait storage than the configured limits.
- A profile would get an address that the dashboard uses, such as `create`: its address gets a random ending.
- An editor publishes their own profile: they do not receive an email.
- A profile or its author is deleted before the email leaves: no email is sent.
- A portrait is replaced or its profile deleted: the old file and its smaller copies are deleted.

## Requirements

### Functional Requirements

- **FR-001**: A profile MUST have one status: draft, in review or published.
- **FR-002**: The only possible changes MUST be: draft to in review or published, in review to draft or published, and published to draft.
- **FR-003**: Only editors MUST be able to publish and unpublish.
- **FR-004**: Contributors MUST only edit and delete their own drafts.
- **FR-005**: Every creation, edit and status change MUST leave a history entry, saved together with the change.
- **FR-006**: The first name, last name and category MUST be filled in. The description is limited to 5,000 characters.
- **FR-007**: A portrait MUST be a JPEG, PNG, WebP, GIF or BMP image of 2 MB at most, no more than 4,096 px per side or 12 megapixels, and MAY be removed.
- **FR-008**: The author MUST be told by email when someone else publishes their profile.
- **FR-009**: Unpublishing MUST clear the publication date.
- **FR-010**: Deleting a profile MUST ask for confirmation.
- **FR-011**: Profile counts and portrait bytes MUST stay within the configured per-author and service-wide limits. Smaller copies are not counted: each weighs less than its portrait, and there are three at most.
- **FR-012**: Site and API mutations MUST be rate limited by both account and IP address.
- **FR-013**: While the dashboard list takes more than 200 ms to arrive, placeholders MUST take the place of the profiles listed, if any, without moving the page.
- **FR-014**: The place, date and device recorded in a portrait MUST be removed before it is stored. Only its orientation, its colour profile and the mention of an AI-made image are kept. Smaller copies are turned upright and keep the other two.

### Key Entities

- **Star**: a profile, with its author and status.
- **Activity**: a history entry with its author, date, type and details. It disappears with the profile.

## Success Criteria

### Measurable Outcomes

- **SC-001**: No profile is published without the action of an editor.
- **SC-002**: Every change made to a profile that still exists can be traced to a person and a date, as long as their account exists.
- **SC-003**: The same rules apply on the site and in the API.

## Assumptions

- Explaining a return to draft is described in [Review comments](../006-review-comments/spec.md).
- Reading the values that a change replaced is described in [History with previous values](../009-history-with-previous-values/spec.md).
- An editor can choose the date of a publication in advance, see [Scheduled publication](../010-scheduled-publication/spec.md).
- Rights by role are in [Accounts and roles](../002-accounts-and-roles/spec.md).
