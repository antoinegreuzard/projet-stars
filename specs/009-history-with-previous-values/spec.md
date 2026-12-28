# Feature Specification: History with previous values

**Feature Branch**: `009-history-with-previous-values`

**Created**: 2026-12-28

**Status**: Implemented

**Input**: User description: "Today the history of a profile says which fields changed, not what they contained. An editor or the author must be able to compare the old and new values of a change, and find a text that was replaced or erased."

## User Scenarios & Testing

### User Story 1 - See what a change replaced (Priority: P1)

An author or an editor opens a change in the history of a profile and reads each field before and after it.

**Why this priority**: This is the purpose of the feature. Today the history says "changed the English biography", and nobody can tell what was corrected, or read an erased text again.

**Independent Test**: Change the category and erase a biography, then open the change in the history. Both old values can be read, and the erased text can be selected and copied.

**Acceptance Scenarios**:

1. **Given** a profile whose last name and category were changed together, **When** its author opens this change, **Then** they see the old and new value of both fields, and no other field.
2. **Given** a biography that was erased, **When** an editor opens this change, **Then** they can read and copy the whole old text, and the new value is said to be empty.
3. **Given** a biography corrected by an editor, **When** the author of the profile opens this change, **Then** they see both texts, even if they can no longer edit the profile.
4. **Given** the history of a profile, **When** the page opens, **Then** the entries are as short as today, and the values appear only for the change that the person opens.
5. **Given** someone who can neither edit nor review a profile, **When** they look for its old values on the site or with the API, **Then** they get nothing.

### User Story 2 - Spot the difference in a long text (Priority: P2)

An editor sees at once which words changed in a biography of several paragraphs.

**Why this priority**: With the first story, the two texts can already be compared by eye. This one saves time on long texts.

**Independent Test**: Change one word in a biography of 5,000 characters and open the change. The word is marked in both versions.

**Acceptance Scenarios**:

1. **Given** a long biography with one word replaced, **When** someone opens the change, **Then** the old word is marked as removed and the new one as added, and the rest is not marked.
2. **Given** the same change, **When** it is read without colours or with a screen reader, **Then** what was removed and what was added can still be told apart.

### User Story 3 - Go back beyond the last changes (Priority: P2)

An author looks for a text replaced long ago, further than the 20 entries that the page shows today.

**Why this priority**: A text can only be found if its entry can be reached. Most searches concern a recent change, which the first story covers.

**Independent Test**: Make 25 changes to a profile, then reach the first one from its page and read its old values.

**Acceptance Scenarios**:

1. **Given** a profile with more than 20 entries, **When** someone asks for the older ones, **Then** they can reach every entry, down to the creation of the profile.
2. **Given** a profile with 20 entries or fewer, **When** its page opens, **Then** nothing offers older entries.

### Edge Cases

- The change was made before this feature: its entry stays as it is today, and says that its values were not kept.
- The portrait was changed: the entry says whether it was added, replaced or removed. The old image cannot be seen, because its file is deleted.
- A field was empty and is filled in: the old value is said to be empty.
- Only spaces or line breaks changed: both texts are shown, and the entry says that only the spacing differs.
- The value contains HTML: it is shown as text.
- The person who made the change deleted their account: the values stay, under "A deleted account".
- Two people save the same profile one after the other: each entry shows the values that its own change replaced.
- The editor who opens the history has not turned on two-factor authentication: they see only what a contributor would see.
- A profile is changed very often: beyond the last 50 edits, the entries stay but their values are deleted.
- An account or the service fills its history storage allowance: the edit succeeds, its entry stays, and says that its values were not kept because storage is full.

## Requirements

### Functional Requirements

**What is kept**

- **FR-001**: Subject to the storage allowances in FR-005, each edit of a profile MUST keep, for every field it changed, the value before and the value after: first name, last name, category, English biography and French biography.
- **FR-002**: When retained, these values MUST be saved together with the change: neither can exist without the other.
- **FR-003**: Edits made on the site and with the API MUST keep the same things.
- **FR-004**: For a portrait, the entry MUST only say whether it was added, replaced or removed. The old file MUST still be deleted.
- **FR-005**: Up to the last 50 edits of each profile MUST keep their values while the account and service history storage allowances have capacity. Older values MUST be deleted. An over-limit edit MUST still succeed and its entry MUST state why its values were not kept.
- **FR-006**: Deleting a profile MUST delete its history and the values in it.
- **FR-007**: Existing entries MUST be kept and stay readable. No value is made up for them.

**What is shown**

- **FR-008**: The author of a profile and editors MUST be able to open a change and read, for each field, its name, the old value and the new one. Values MUST be complete, never cut short.
- **FR-009**: Nobody else MUST be able to read these values, even when the profile is published.
- **FR-010**: An empty value, a value that was not kept and a value that was deleted MUST be told apart in words.
- **FR-011**: In a biography, removed and added words MUST be marked, and not by colour alone.
- **FR-012**: Every entry MUST be reachable from the page of the profile, the most recent first.
- **FR-013**: Names of fields and categories MUST be in the language of the reader. Texts MUST be shown as they were written.
- **FR-014**: The answers of the API MUST NOT change. The history stays out of it.

### Key Entities

- **Activity**: the existing history entry. An edit can now carry the values it replaced and those it wrote. A creation and a change of status carry nothing new.

## Success Criteria

### Measurable Outcomes

- **SC-001**: While history storage has capacity, the old value of a recent change can be read in one click, and copied without leaving the page.
- **SC-002**: While history storage has capacity, a text erased by mistake among the last 50 edits can be found in full, by the author and by an editor.
- **SC-003**: The page of a profile with a long history opens as fast as today: what it receives at opening does not grow with the length of the texts in the history.
- **SC-004**: One profile keeps at most 50 edits with values, however often it is changed.
- **SC-005**: Everything can be done with the keyboard and on a 390 px screen, without scrolling sideways.
- **SC-006**: Existing API calls get the same answers as before.

## Assumptions

- **No button to restore a value.** The person copies the old text into the form and saves it, which follows the usual rules and leaves its own entry. A button can come later if copying proves to be a burden.
- **50 edits** is far beyond the usual life of a profile. Per-account and service-wide byte allowances also bound what many profiles and accounts can store; without both controls, repeated long edits would fill the disk.
- Old portraits are not kept: they would count in the storage limits, and replacing one is also how a person removes an image that they should not have sent.
- An old value cannot be removed on its own from the history. To make one disappear, delete the profile. This matters if someone typed something private by mistake: the author and editors can still read it.
- Visitors of the demo share its accounts, so they can read the old values that others wrote there. This is already true of the profiles and comments, and the content of the demo starts afresh each time.
- Who may open a profile in the dashboard is in [Accounts and roles](../002-accounts-and-roles/spec.md). This feature replaces the assumption of [Publishing workflow](../003-publishing-workflow/spec.md) that the history does not show previous values.
