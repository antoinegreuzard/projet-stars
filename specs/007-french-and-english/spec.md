# Feature Specification: French and English

**Feature Branch**: `007-french-and-english`

**Created**: 2026-12-26

**Status**: Implemented

**Input**: The site is available in French and in English, for recruiters in Lyon as well as for other visitors.

## User Scenarios & Testing

### User Story 1 - Read the site in one's language (Priority: P1)

A visitor opens the site and finds it in the language of their browser. They can change it on any page.

**Why this priority**: It is the whole point. The other stories complete it.

**Independent Test**: `tests/Feature/LanguageTest.php`

**Acceptance Scenarios**:

1. **Given** a browser set to French, **When** the visitor opens the site for the first time, **Then** it is in French.
2. **Given** a browser set to neither French nor English, **When** the visitor opens the site, **Then** it is in English.
3. **Given** any page, **When** the visitor chooses the other language in the header, **Then** the same page is shown in it, and the choice is kept for the next visits.
4. **Given** a form being filled in, **When** the language changes, **Then** what was typed is still there.
5. **Given** a page in French, **When** a form is refused, **Then** the error messages are in French.

### User Story 2 - Read a biography in one's language (Priority: P1)

A contributor writes a biography in English, in French or in both. Visitors read the one in their language.

**Why this priority**: A French page around an English biography is only half translated.

**Independent Test**: `tests/Feature/Dashboard/ManageStarsTest.php` and `tests/Feature/Api/StarApiTest.php`

**Acceptance Scenarios**:

1. **Given** a profile with both biographies, **When** the visitor reads in French, **Then** the French one is shown.
2. **Given** a profile with a single biography, **When** the visitor reads in the other language, **Then** the existing one is shown, and marked with its language for screen readers.
3. **Given** an API client that does not know about the French biography, **When** it updates a profile, **Then** the French biography is kept.

### User Story 3 - Receive emails in one's language (Priority: P2)

An author receives emails in the language they chose, even when the editor who triggers them uses the other one.

**Why this priority**: The site works without it, but a mix of languages looks careless.

**Independent Test**: `tests/Feature/LanguageTest.php`

**Acceptance Scenarios**:

1. **Given** an author who chose French, **When** an editor working in English returns their profile, **Then** the email is in French.

### Edge Cases

- The back button returns to a page opened before the change: it is shown in the current language.
- Someone logs in on a new browser: the language saved in their account applies, until they choose another one there.
- The demo accounts are shared: the choice stays in the browser and is not saved in the account.
- The page does not exist or cannot be opened: the error page is translated too.
- A language other than French or English is requested: it is refused.

## Requirements

### Functional Requirements

- **FR-001**: The interface, its messages and its emails MUST exist in French and in English.
- **FR-002**: The language MUST be, in this order: the one chosen in this browser, the one saved in the account, the one of the browser, then English.
- **FR-003**: Visitors MUST be able to change the language on every page, without an account.
- **FR-004**: Addresses MUST be the same in both languages, so that existing links keep working.
- **FR-005**: A profile MUST accept an English and a French biography of 5,000 characters each. Both are optional.
- **FR-006**: The API MUST keep its messages in English. The French biography is a new field, `description_fr`.
- **FR-007**: A missing French translation of the interface MUST stop the build.

### Key Entities

- **Star**: gains a French biography. The existing one is the English one.
- **User**: gains a preferred language, empty until they choose one or sign up.

## Success Criteria

### Measurable Outcomes

- **SC-001**: Changing the language takes one click, from any page.
- **SC-002**: No English text remains on the French pages, apart from what users wrote in English.
- **SC-003**: Existing API calls get the same answers as before, plus the new field.

## Assumptions

- Review comments are shown as their author wrote them.
- The API documentation stays in English.
- Search engines are not a goal: a page has one address, not one per language.
