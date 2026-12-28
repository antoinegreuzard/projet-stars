# Feature Specification: Scheduled publication

**Feature Branch**: `010-scheduled-publication`

**Created**: 2026-12-28

**Status**: Implemented

**Input**: User description: "Scheduled publication: an editor chooses the day and time when a reviewed profile becomes public, without having to be there."

## User Scenarios & Testing

### User Story 1 - Choose when a profile goes public (Priority: P1)

An editor finishes reviewing a profile, and gives it a date and time. The profile becomes public by itself at that moment.

**Why this priority**: This is the purpose of the feature. Today, an editor has to be at the site at the very moment when a profile must appear.

**Independent Test**: Schedule a profile in review, let the time pass without touching the site, then find the profile in the catalogue.

**Acceptance Scenarios**:

1. **Given** a profile in review, **When** an editor schedules it for tomorrow at 9:00, **Then** its page says when it will be published, and visitors still cannot see it.
2. **Given** a scheduled profile, **When** its time comes, **Then** it joins the catalogue without anyone acting, and its author receives the usual email.
3. **Given** a draft, **When** an editor schedules it, **Then** it goes to review in the same step, so that its author can no longer change it unseen.
4. **Given** a date in the past or more than a year ahead, **When** the editor confirms, **Then** it is refused with the reason.
5. **Given** a contributor, **When** they try to schedule a profile, even their own, **Then** it is refused.

### User Story 2 - Change one's mind (Priority: P1)

An editor moves or cancels a planned publication. The author can still take their profile back.

**Why this priority**: Without it, a mistake in the date or in the text could only be corrected once public.

**Independent Test**: Schedule a profile, move its date, cancel it, and check that nothing is published when either time passes.

**Acceptance Scenarios**:

1. **Given** a scheduled profile, **When** an editor chooses another date, **Then** only the new one counts.
2. **Given** a scheduled profile, **When** an editor cancels the date, **Then** the profile stays in review and is not published.
3. **Given** a scheduled profile, **When** an editor publishes it at once, **Then** it is public immediately, and nothing more happens at the planned time.
4. **Given** a scheduled profile, **When** its author or an editor returns it to draft, **Then** the date is cancelled, and the site says so before they confirm.
5. **Given** a scheduled profile, **When** an editor corrects its text, **Then** the date stays, and the corrected text is the one published.

### User Story 3 - See what is coming (Priority: P2)

Editors see the planned publications together, and each author sees those of their own profiles.

**Why this priority**: The date is already on the page of each profile. A list helps once several are planned.

**Independent Test**: Schedule three profiles on different days, then filter the dashboard. They are listed with their dates, the nearest first.

**Acceptance Scenarios**:

1. **Given** several scheduled profiles, **When** an editor filters the dashboard on them, **Then** they see them all with their dates, the nearest first.
2. **Given** a contributor with a scheduled profile, **When** they open their dashboard, **Then** they see its date, and nothing about the profiles of others.
3. **Given** the history of a profile, **When** its author or an editor reads it, **Then** it says who scheduled, moved or cancelled the publication, for when, and that the publication was a planned one.

### Edge Cases

- The site was stopped or asleep at the planned time: the profile is published as soon as the site is back, with the date of the actual publication.
- Someone publishes, cancels or returns the profile at the very moment planned: only one of the two actions wins, and the author never receives two emails.
- The profile is deleted before its date: nothing is published and no email is sent.
- The author deletes their account before the date: the profile is still published, without an email.
- The editor who scheduled it loses their role, or deletes their account: the publication stays planned, and any other editor can cancel it.
- The editor has not turned on two-factor authentication: they cannot schedule, as they cannot publish.
- The clocks change between the choice and the date: the profile is published at the time that was shown when choosing.
- The editor and the author live in different time zones: each reads a time whose zone is written.
- Several profiles are planned for the same moment: all are published, and one that fails does not hold back the others.

## Requirements

### Functional Requirements

**Planning**

- **FR-001**: Anyone who may publish a profile MUST be able to schedule its publication, and nobody else.
- **FR-002**: The date and time MUST be in the future, and at most one year ahead.
- **FR-003**: Scheduling a draft MUST send it to review in the same step. A published profile cannot be scheduled.
- **FR-004**: A profile MUST have at most one planned date. An editor MUST be able to change it or cancel it.
- **FR-005**: Returning a profile to draft, publishing it at once or deleting it MUST cancel its planned date.
- **FR-006**: Until its date, a scheduled profile MUST stay as hidden as any profile in review: catalogue, page, portrait, API, sitemap.

**Publishing**

- **FR-007**: A profile MUST become public within 5 minutes of its planned time while the site is running, and never before.
- **FR-008**: A publication missed while the site was stopped MUST take place once it is running again.
- **FR-009**: A planned publication MUST have the same effects as one done by hand: status, publication date, history and email to the author.
- **FR-010**: Each planned publication MUST take place once at most.

**Showing**

- **FR-011**: The page of a scheduled profile and the dashboard MUST show its date to the author and to editors.
- **FR-012**: The date MUST be chosen in the time of the person's device. Every time shown MUST say its zone.
- **FR-013**: The dashboard MUST offer a filter for scheduled profiles, the nearest date first.
- **FR-014**: Scheduling, moving and cancelling MUST each leave a history entry, saved together with the change. The history entry of the publication MUST name the person who planned it, as long as their account exists.

- **FR-015**: On the demo, the page MUST say that a planned publication only takes place if the demo stays awake until then.

**Compatibility**

- **FR-016**: The answers of the API MUST NOT change. A scheduled profile is in review there. Publishing it or returning it to draft with the API MUST cancel its date as on the site.

### Key Entities

- **Star**: a profile in review can now carry a planned date, and the person who chose it. The three statuses stay the same.
- **Activity**: the existing history entry, with new events for scheduling, moving and cancelling.

## Success Criteria

### Measurable Outcomes

- **SC-001**: An editor schedules a profile in less than 30 seconds from its page.
- **SC-002**: While the site is running, every planned publication takes place within 5 minutes of its time, without anyone acting.
- **SC-003**: No profile is ever published before its date, after a cancellation, or twice.
- **SC-004**: No text that an editor could not read before its publication becomes public.
- **SC-005**: Everything can be done with the keyboard and on a 390 px screen, in French and in English.
- **SC-006**: Existing API calls get the same answers as before.

## Assumptions

- **"Scheduled" is not a fourth status.** It is a date on a profile in review. The API announces three statuses, and a fourth would break the programs that read them.
- **The decision holds even if the editor leaves.** It was made with the right to publish, and stopping everything would surprise the others. When an account is in doubt, another editor cancels its planned publications, which the history and the filter let them find.
- **The API cannot schedule yet.** It keeps publishing at once. A new field can come later without breaking anything.
- The author receives no email when their profile is scheduled, only when it is published. The date is on their dashboard.
- Withdrawing a profile at a planned date is out of scope.
- The public demo sleeps when nobody visits it, and starts afresh each time it wakes up. A publication planned there only takes place if the demo stays awake until then.
- Statuses and who changes them are in [Publishing workflow](../003-publishing-workflow/spec.md), and the history in [History with previous values](../009-history-with-previous-values/spec.md).
