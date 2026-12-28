# Feature Specification: Search in the biographies

**Feature Branch**: `011-search-in-biographies`

**Created**: 2026-12-28

**Status**: Implemented

**Input**: User description: "Search in the biographies: today the catalogue search only looks at names. A visitor must be able to find a profile from a word of its biography, in English or in French."

## User Scenarios & Testing

### User Story 1 - Find a star from what they do (Priority: P1)

A visitor remembers something about a star, but not their name. They type a word of the biography in the same search field, and find the profile.

**Why this priority**: This is the purpose of the feature. Today, someone who does not know a name can only browse the categories.

**Independent Test**: Search for a word that is in one biography and in no name, and find that profile alone.

**Acceptance Scenarios**:

1. **Given** a published profile whose English biography contains "comedian", **When** a visitor types "comedian", **Then** the profile is listed.
2. **Given** a profile whose French biography contains "humoriste", **When** a visitor types "humoriste", **Then** the profile is listed, whether they read the site in French or in English.
3. **Given** Jonas Weber, whose biography contains "comedian", **When** a visitor types "weber comedian", **Then** he is listed: each word may match the name or a biography.
4. **Given** a biography that contains "météo", **When** a visitor types "METEO", **Then** the profile is listed.
5. **Given** a search by biography, **When** the visitor selects a category, **Then** only the matching stars of that category remain.

---

### User Story 2 - Names still come first (Priority: P1)

A visitor who knows the name finds the star as fast as before, even if that name is also a common word in the biographies.

**Why this priority**: Searching by name is the main use today. More results must not bury the right one.

**Independent Test**: Search for a word that is the name of one star and in the biography of several others, and find the first one at the top.

**Acceptance Scenarios**:

1. **Given** a star named "Rose Martin", and three others whose biographies contain "rose", **When** a visitor types "rose", **Then** Rose Martin comes first, and the three others follow.
2. **Given** the same search sorted by newest first, **When** the results are shown, **Then** the names still come first, and each group is sorted by date.
3. **Given** a visitor who types "art", **When** a biography contains "partner" but no word that begins with "art", **Then** that profile is not listed.

---

### User Story 3 - Understand why a profile is listed (Priority: P2)

The visitor sees, under a star found by its biography, the passage that contains the word.

**Why this priority**: Without it, the page shows names that have nothing to do with what was typed. The search is still useful without this story, since the profile can be opened.

**Independent Test**: Search for a word of a biography, and read it in the passage under the star.

**Acceptance Scenarios**:

1. **Given** a star found by its biography, **When** the results are shown, **Then** a short passage appears under it, with the matching words marked.
2. **Given** a star whose name alone matches every word, **When** the results are shown, **Then** no passage appears.
3. **Given** a word found in both biographies, **When** the visitor reads the site in French, **Then** the passage comes from the French one.
4. **Given** a word found only in the English biography, **When** the visitor reads the site in French, **Then** the passage is in English, and marked with its language for screen readers.

### Edge Cases

- The visitor has only typed one or two letters: the search looks at names alone, as today. "a" is a word of almost every biography, and would list everyone.
- A short word goes with a longer one, as in "comedian of tv": the short ones match whole words of a biography.
- The word follows an apostrophe or is between punctuation marks: "opera" finds "l’opéra", and "l'opera" finds it with either form of apostrophe.
- The search only contains signs such as `%` or `_`: they are plain characters and match no biography.
- The words are far apart in a long biography: the passage shows the first match. The others may be missing from it. A word of fewer than three letters is only chosen when no longer word can explain the result.
- One word is only in the English biography, the other only in the French one: the profile is listed.
- A biography contains HTML: the passage shows it as text, like the page of the profile.
- A profile has no biography: it can still be found by its name.
- A biography is corrected: the next search uses the new text, and no longer finds the old one. The previous versions in the history are never searched.
- A draft or a profile in review contains the word: visitors see neither the profile nor the passage, and the number of results does not count it.

## Requirements

### Functional Requirements

**Finding**

- **FR-001**: The search MUST look at the first name, the last name and both biographies, whatever the language of the interface.
- **FR-002**: Every word typed MUST match the name or one of the biographies, in any order.
- **FR-003**: In a biography, a word of three letters or more MUST match the beginning of a word, and a shorter one a whole word. A search without any word of three letters or more MUST only look at names. In a name, a word MUST match any part, as today.
- **FR-004**: Accents, capitals and the form of apostrophes MUST NOT matter. `%` and `_` MUST be plain characters.
- **FR-005**: Every search that finds a profile by its name today MUST still find it.
- **FR-006**: Visitors MUST only find published profiles. Neither the results, their number nor a passage may reveal another one.
- **FR-007**: A change to a biography MUST count from the next search. Profiles that exist before this feature MUST be found without being saved again.

**Ordering**

- **FR-008**: Profiles whose name matches every word MUST come before the others, on all pages of results. The chosen sort order MUST apply within each group.
- **FR-009**: Without a search, the order MUST NOT change.

**Showing**

- **FR-010**: In the catalogue, a profile found by its biography MUST show one passage of at most 160 characters around the first match, with the matching words marked by more than a colour.
- **FR-011**: The passage MUST come from the biography that the visitor would read, or from the other one if the first contains no match.
- **FR-012**: The search field MUST say that it covers names and biographies, in both languages.
- **FR-013**: Passages MUST NOT move the page while results load, nor hide the name or the portrait.

**Elsewhere**

- **FR-014**: The search of the dashboard MUST find the same way, among the profiles that the person can manage. It does not show passages. The tab of scheduled profiles keeps the nearest date first.
- **FR-015**: The search of the API MUST give the same results in the same order as the catalogue. The format of its answers MUST NOT change, and it does not include passages.

### Key Entities

- **Star**: nothing new for the people who write it. Its two biographies can now be searched.
- **Passage**: a short part of a biography, with the words that matched and its language. It is made for each search and never saved.

## Success Criteria

### Measurable Outcomes

- **SC-001**: A visitor who only knows one word of a biography reaches the profile in two actions: a search, then a click.
- **SC-002**: With 1,000 published profiles whose two biographies are of the maximum length, results appear in less than one second.
- **SC-003**: In every search, no star found by its biography comes before a star found by its name, except in the tab of scheduled profiles.
- **SC-004**: No unpublished profile can be detected through the search, in any combination of filters.
- **SC-005**: Every star found by its biography shows the reason why it is listed.
- **SC-006**: The results can be read and opened with the keyboard and on a 390 px screen, in French and in English.

## Assumptions

- **Both biographies are searched, whatever the language of the visitor.** A word remembered in one language is enough. The passage explains a match in the other one.
- **The dashboard and the API follow the catalogue.** The specification of the API says that its results match those of the catalogue. Existing programs may therefore receive more profiles for the same search, in the same format.
- **There is one search field, without an option to search names only.** Names come first, so whoever looks for a name loses nothing.
- Different forms of a word are not linked: "comedians" does not find "comedian", but "comedi" finds both. Spelling mistakes and synonyms are out of scope too, and "tv" alone does not search the biographies.
- The category is not searched as text: it has its own filter.
- The search is limited to 100 characters, as today, and stays in the address of the page.
- Search engines keep a single address for the catalogue, whatever the search, as today.
- This changes an assumption of [Public catalogue](../001-public-catalogue/spec.md), which limits the search to names. The two biographies are described in [French and English](../007-french-and-english/spec.md), and the search of the API in [REST API](../004-rest-api/spec.md).
