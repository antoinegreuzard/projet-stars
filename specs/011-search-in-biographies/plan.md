# Implementation Plan: Search in the biographies

**Branch**: `011-search-in-biographies` | **Date**: 2026-12-28 | **Spec**: [spec.md](spec.md)

## Summary

Each profile keeps a second search text, `search_text`: the words of its two biographies, without accents, capitals or punctuation. The existing search looks for each word in the name or in that text, and puts the names first. The catalogue also receives, for a profile found by its biography, short passages cut by the server.

One pull request, no new dependency.

## Technical Context

**Language/Version**: PHP 8.4 or later, TypeScript

**Primary Dependencies**: Laravel 13, Inertia 3, Vue 3. Nothing new, see [research.md](research.md)

**Storage**: one new column on `stars`, and one recomputed, see [data-model.md](data-model.md). SQLite and MySQL

**Testing**: PHPUnit, Vitest, Playwright

**Target Platform**: the existing site. The API keeps its format

**Performance Goals**: less than one second for 1,000 profiles of the maximum length (SC-002). Measured with SQLite on the development machine: 50 ms for a rare word, 160 ms for 25 words. No additional query

**Constraints**: a 390 px screen and the keyboard; 512 MB of memory on the demo

**Scale/Scope**: one migration, three small classes, one component, two pages

## Constitution Check

| Principle | Check |
| --- | --- |
| I. One rule, one place | `SearchTerms` reads what was typed, for the query and for the passage. The catalogue, the dashboard and the API keep calling `StarBuilder::filter()` |
| II. Review before publication | Not affected: no status changes. The words are searched inside the existing limits on who sees what |
| III. Behaviour is tested | Each requirement has a test, see below |
| IV. Types all the way | Readonly objects in PHP, typed props in TypeScript |
| V. As simple as the need | A `like` on one column, as for the names. No search engine, no index to keep up to date |
| Constraints | The migration adds a column and can be rolled back. `/api/v1` keeps its format |

Checked again after the design: same result.

## Changes

### Words

- `SearchText::normalize()`: gives every apostrophe the same form, so that "O'Connor" and "O’Connor" are one name (FR-004).
- `SearchText::words()`, new: cuts a text into words made of letters and digits, and gives each in its normalized form with its place in the original. An accent written as a separate character belongs to its letter, otherwise "météo" would be cut in three. "œ", "æ" and "ß" become "oe", "ae" and "ss".
- `App\Support\SearchTerms`, new: what a visitor typed, cut at the spaces. Each term has the form compared with names, any part of them as today, and the form compared with biographies: "l'opera" becomes the two words "l opera", which must follow each other. A term given twice counts once.
- The rule of FR-003 is there and nowhere else:
  - A term is long if one of its words has three letters or digits. Without any long term, the biographies are not searched.
  - The last word of a term is compared as a beginning if it has three letters or digits, else as a whole word. "d'or" is short, and does not find "d'orchestre".

### Data

- Migration: add `search_text` to `stars`. Fill it for the existing profiles and compute `search_name` again, a few at a time, without touching `updated_at`.
- `Star`: computes it when a biography changes, next to `search_name`. It is not in `$fillable`, and no resource sends it.

### Finding and ordering

- `StarBuilder::search()`: each term matches the name or the biographies. The two conditions are always inside one pair of parentheses: without them, the "or" would let unpublished profiles through (FR-006).
- The profiles whose name matches every term come first, then the chosen order applies. When only the names are searched, nothing is added.
- A term made of signs only, as in "du rab ?" or "rock & roll", is ignored when the search has a long term, both to find and to order: a sign is not a word (FR-002, FR-008). In a search without any long term, it is compared with names, as today.
- The "Scheduled" tab of the dashboard keeps its own order, the nearest date first: the search only narrows it.

### Passages

- `App\Support\SearchPassage`, new: from a profile and the terms, gives a passage for each biography that explains the result, or nothing.
  - Nothing if the name matches every term.
  - It looks in both biographies for the long terms that the name does not match, and cuts around the first match. "Comedian of tv" thus does not show the first "of".
  - Only if neither has one, it looks for the short terms.
  - The page chooses the passage of its language, or else the other one, as `biography()` already does. The back button restores old page data without asking the server: a single passage would stay in the previous language.
  - At most 100 characters, well under the 160 allowed: a poster is 175 px wide on a phone. It is cut between words, with "…" where text is missing.
- `CatalogueStarResource`, which extends `StarResource` with `passages`. The API and the page of a profile keep `StarResource`.
- See [contracts/search.md](contracts/search.md).

### Interface

- `Components/SearchPassage.vue`: the passage, its `lang`, and each matching word in `<mark>`, underlined and in bold, so not marked by colour alone.
- `Stars/Index.vue`: the passage under the poster, outside the link, whose label stays the name of the star.
- As soon as one result shows a passage, all posters get the same size. The large first one takes two rows of the grid, and the passages beside it would leave a hole of 60 to 130 px under it, measured on the built page. Without a passage, the page looks as it does today.
- The placeholders follow the same rule and keep the text of the passages, transparent, so that the page does not move. This applies to `Stars/Index.vue` and to `resources/views/first-load.blade.php`, shown before the scripts. The `sizes` of the first portrait follow too.
- The fields are labelled "Search by name or biography" and show "Name or biography", in the catalogue and on the dashboard, where a longer text would be cut. `lang/fr.json`: the translations.

### Specifications and documentation

- `specs/001-public-catalogue/spec.md`: FR-002, scenario 2 and the assumption about names.
- `specs/004-rest-api/spec.md`: what the search covers.
- The documentation of the API: a description for `search`. Generated again.
- README: the line about the catalogue.

## Tests

| What | Requirements | Where |
| --- | --- | --- |
| A word of either biography, in both languages of the interface; a word in the name and another in a biography; one word in each biography | FR-001, FR-002 | `tests/Feature/SearchTest.php` |
| Beginning of a word, not its middle; short words alone, with a long one, as whole words only; "d'or" | FR-003 | `SearchTest.php` |
| Accents, also as separate characters; capitals; both apostrophes, in names and in biographies; "œ"; signs alone and next to words | FR-004 | `tests/Unit/SearchTextTest.php`, `SearchTest.php` |
| The existing tests on names, unchanged | FR-005 | `tests/Feature/CatalogueTest.php` |
| Draft and profile in review with the word: absent from the list, from the total and from the passages, with each filter and several words | FR-006, SC-004 | `SearchTest.php` |
| No match from the end of one biography to the start of the other | FR-002 | `SearchTest.php` |
| A corrected biography; the migration on existing profiles, forward and back, with a typographic apostrophe in a name | FR-007 | `SearchTest.php` |
| Names first, with both sort orders and from one page to the next; same order without a search | FR-008, FR-009, SC-003 | `SearchTest.php` |
| Passage: at the start, in the middle and at the end, a very long word, line breaks, HTML, length, first long term, short term only as a last resort, nothing for a name | FR-010, SC-005 | `tests/Unit/SearchPassageTest.php` |
| Language of the passage, also with the back button after a change of language | FR-011 | `SearchPassageTest.php`, `tests/js/integration/catalogue.test.ts`, `tests/browser/e2e/search.spec.ts` |
| Text of the fields, marks, HTML shown as text, label of the link | FR-010, FR-012 | `catalogue.test.ts` |
| Placeholders with the text of the passages, before and after the scripts; same size of posters with a passage, large first one without | FR-013 | `tests/js/regression/loading.test.ts`, `tests/Feature/SearchTest.php`, `search.spec.ts` |
| Dashboard: own profiles for a contributor, all for an editor, no passage; order of the "Scheduled" tab | FR-014 | `SearchTest.php` |
| API: same profiles and same order as the catalogue, same fields as before | FR-015 | `tests/Feature/Api/StarApiTest.php` |
| Number of queries | - | `tests/Performance/QueryCountTest.php` |
| Search, read the passage and open the profile with the keyboard at 390 px | SC-001, SC-006 | `tests/browser/e2e/search.spec.ts` |

The speed (SC-002) is measured once by hand, see [quickstart.md](quickstart.md): a duration depends on the machine, and has no place in the automatic tests.

Two existing browser tests search "nobody" to get an empty list. This word is in the biography of a demonstration profile, who would now be found. They search "zzzz" instead, and keep checking the empty list.

The reference images of the catalogue and of the dashboard change with the text of the field. They are taken again and looked at, with one more for results with passages. "no-result" must still show the empty list.

## Release

The migration fills the column in the same step: every profile can be found as soon as the site is back. Rolling it back removes the column. The names keep the simple apostrophe in `search_name`: with the previous code, a name written with the other form is then found with the simple one, until the profile is saved again.

An existing program that searches with the API may receive more profiles than before, in the same format. The pull request says so.

## Complexity Tracking

No departure.
