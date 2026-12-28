# Feature Specification: Public catalogue

**Feature Branch**: `main` (written after the fact)

**Created**: 2026-12-26

**Status**: Implemented

**Input**: Describe the existing behaviour, as the base for the next changes.

## User Scenarios & Testing

### User Story 1 - Find a star (Priority: P1)

A visitor looks for someone by name, narrows the list by category and opens a profile, without an account.

**Why this priority**: It is what the public comes for. The rest of the site feeds it.

**Independent Test**: `tests/Feature/CatalogueTest.php`

**Acceptance Scenarios**:

1. **Given** published and unpublished profiles, **When** a visitor opens the home page, **Then** only the published ones are listed.
2. **Given** a star named "Mei Tanaka-Roux", **When** the visitor types "tanaka mei", **Then** the profile is found: every word must match the name or a biography, in any order, as described in [011](../011-search-in-biographies/spec.md).
3. **Given** a category, **When** the visitor selects it, **Then** only its stars remain, and the search still applies.
4. **Given** a search, **When** the visitor copies the address, **Then** it opens the same results elsewhere.
5. **Given** no result, **When** the list is empty, **Then** the page says so and offers to clear the search.

### User Story 2 - Read a profile (Priority: P1)

A visitor reads the description of a star and discovers others from the same category.

**Why this priority**: A search without a profile page has no result to give.

**Independent Test**: `tests/Feature/CatalogueTest.php`

**Acceptance Scenarios**:

1. **Given** a published profile, **When** the visitor opens its address, **Then** the name, category, portrait and description are shown, with up to four other published stars of the category.
2. **Given** a profile without a portrait, **When** it is displayed, **Then** a poster drawn from its initials and category colour takes its place.
3. **Given** an unknown address, **When** the visitor opens it, **Then** a "not found" page offers a way back.

### Edge Cases

- A visitor adds a status filter to the address: drafts stay hidden.
- A visitor opens a profile just after typing: the pending search does not bring them back to the list.
- Someone opens the address of a draft: its author and editors can see it; everyone else gets the same "not found" page as for an unknown address.
- Someone opens the address of a draft: only its author and editors can see it.
- Someone opens the portrait address of a draft: the same visibility rule applies.
- A portrait is still loading when the visitor saves a form: the message on the next page is still shown.

## Requirements

### Functional Requirements

- **FR-001**: The catalogue MUST list published profiles only, whatever the parameters in the address.
- **FR-002**: Visitors MUST be able to search by name and by the words of the biographies, up to 100 characters, as described in [011](../011-search-in-biographies/spec.md). Accents and capitals MUST NOT matter, and `%` and `_` MUST be plain characters.
- **FR-003**: Visitors MUST be able to filter by one category: film, music, sport, stage, television or other.
- **FR-004**: Visitors MUST be able to sort by name, the default, or by newest first, from the date of publication.
- **FR-005**: The list MUST show 12 profiles per page by default, and 50 at most.
- **FR-006**: The search, category, sort order and page MUST be in the address.
- **FR-007**: Results MUST update while typing, without reloading the page.
- **FR-008**: The address of a profile MUST never change once created.
- **FR-009**: A portrait MUST only be served to someone who can view its profile at that moment, even when the browser has kept a copy.
- **FR-010**: While results take more than 200 ms to arrive, placeholders MUST take the place of the profiles listed, if any, without moving the page.
- **FR-011**: On the first visit, placeholders MUST show until the scripts have drawn the catalogue, a profile or the dashboard, unless the server has drawn the page.
- **FR-012**: The catalogue and each profile MUST give search engines and link previews a title, a description and one permanent address, without the search or the sort order.
- **FR-013**: A page MUST ask for portraits close to the size at which it shows them. The main one MUST load first, the others when they come near the screen.
- **FR-014**: The site MUST give search engines a cached, rate-limited sitemap with the catalogue and every published profile, up to 50,000 addresses, and announce it in `robots.txt`. It MUST build profiles in bounded batches and refresh after a published profile changes. No other profile MUST appear in it.
- **FR-015**: A published profile MUST describe itself to search engines as a `Person` of schema.org, with the texts that the page shows.

### Key Entities

- **Star**: first name, last name, category, description, portrait, status, publication date and a readable, unique address.

## Success Criteria

### Measurable Outcomes

- **SC-001**: A visitor reaches a profile in two actions: a search, then a click.
- **SC-002**: No unpublished profile appears in the catalogue, in any combination of filters.
- **SC-003**: The catalogue can be used with a keyboard only and on a 390 px wide screen.

## Assumptions

- The search covers names and biographies, not categories. Names come first.
- The interface is in French and in English, as described in [007](../007-french-and-english/spec.md).
