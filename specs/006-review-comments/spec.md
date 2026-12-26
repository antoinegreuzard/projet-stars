# Feature Specification: Review comments

**Feature Branch**: `006-review-comments`

**Created**: 2026-12-26

**Status**: Implemented

**Input**: An editor explains why a profile goes back to draft. Its author reads it on the site and by email.

## User Scenarios & Testing

### User Story 1 - Explain what to change (Priority: P1)

An editor returns a profile to its author and writes what is missing. The author finds the explanation when opening the profile.

**Why this priority**: Today a profile comes back without a reason, and the author has to ask outside the site.

**Independent Test**: `tests/Feature/Dashboard/ReviewCommentsTest.php`

**Acceptance Scenarios**:

1. **Given** a profile in review, **When** the editor chooses "Return to draft", **Then** a window offers to write a comment before confirming.
2. **Given** a comment, **When** the editor confirms, **Then** the profile is a draft, and the comment is in its history with the editor's name.
3. **Given** a returned draft, **When** the author opens it, **Then** the comment is shown above the form.
4. **Given** a published profile, **When** the editor unpublishes it, **Then** they can explain why in the same way.

### User Story 2 - Be told by email (Priority: P2)

The author learns that their profile came back without having to check the site.

**Why this priority**: It saves waiting, but the comment is already on the site.

**Independent Test**: `tests/Feature/Dashboard/ReviewCommentsTest.php`

**Acceptance Scenarios**:

1. **Given** a profile returned by an editor, **When** the change is saved, **Then** its author receives an email with the comment and a link to the draft.
2. **Given** an author who takes back their own profile, **When** the change is saved, **Then** no email is sent.

### Edge Cases

- The editor writes nothing: the profile is still returned, and the email says so without a comment.
- The author sends the profile for review again: the comment leaves the top of the page and stays in the history.
- A comment comes with a publication or a submission: it is refused, because nobody would see it.
- The author's account was deleted: the comment is saved and no email is sent.
- The comment contains HTML: it is shown as text.

## Requirements

### Functional Requirements

- **FR-001**: Whoever returns a profile to draft MUST be able to add a comment of 2,000 characters at most.
- **FR-002**: The comment MUST be optional, so that existing API calls keep working.
- **FR-003**: The comment MUST be saved in the history entry of the change, in the same transaction.
- **FR-004**: The comment of the last return MUST be shown above the form while the profile is a draft.
- **FR-005**: Only the author of the profile and editors MUST be able to read comments.
- **FR-006**: The author MUST receive an email when someone else returns their profile to draft, with the comment if there is one.
- **FR-007**: The site and the API MUST accept and refuse the same comments.

### Key Entities

- **Activity**: the existing history entry. A return to draft can now carry a comment.

## Success Criteria

### Measurable Outcomes

- **SC-001**: An editor returns a profile with a comment in two clicks and one text field.
- **SC-002**: The author reads the comment on the first page they open, without scrolling, on a computer and on a phone.
- **SC-003**: Existing API calls get the same answers as before.

## Assumptions

- A comment cannot be edited or deleted. It follows the profile, and disappears with it.
- Authors do not reply on the site. They edit the profile and send it for review again.
- The API accepts comments but does not return them. The history is not in the API today.
