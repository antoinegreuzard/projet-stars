# Research: Search in the biographies

## How to search the texts

**Decision**: a column with the words of both biographies in a normalized form, and `like`, as the search by name does today.

**Rationale**: the same code works on SQLite and MySQL. A search has to read all the texts, and it is fast enough. Measured with SQLite on the development machine, for the two queries of a page, with two biographies of 5,000 characters for each profile:

| Search | 1,000 profiles | 10,000 profiles, the limit of the site |
| --- | --- | --- |
| A rare word | 50 ms | 590 ms |
| A common word | 16 ms | 160 ms |
| 25 words, the most that fits in 100 characters | 160 ms | 1.7 s |

The demo has about 20 profiles, with much shorter texts. MySQL was not measured.

**Alternatives considered**:

- The full-text index of each database: 0.2 ms, but SQLite and MySQL have a different syntax, different rules for short words and accents, and a second table to keep up to date on SQLite. Two versions of one rule, for a gain that nobody would see at this size. It stays possible later: only `StarBuilder::search()` would change.
- Searching the biographies as they are: SQLite does not ignore accents, nor capitals outside of English.
- A search service: one more program to run, and the demo has 512 MB.

## Matching the beginning of a word

**Decision**: in `search_text`, words are separated by one space, with a space at both ends. `'% opera%'` then finds a word that begins with "opera", and `'% de %'` a whole word.

**Rationale**: no regular expression, which SQLite does not have by default. Apostrophes, hyphens and line breaks all become a space, so "l’opéra" is found with "opera" and with "l'opera".

The two biographies are separated by a line break, which no pattern contains. Otherwise, "voice-kids" would find a biography that ends with "voice" when the other starts with "kids".

**Limit**: languages written without spaces between words are only matched from the start of a sentence. The site is in French and in English.

## Where the column goes

**Decision**: in `stars`.

**Rationale**: the row and its search text are saved together, so they cannot disagree. Measured on 1,000 profiles, the list without a search goes from 0.2 to 0.4 ms.

**Alternative considered**: a table of its own. A join and a second write, to save 0.2 ms.

## Who cuts the passage

**Decision**: the server.

**Rationale**: it already knows what matches. The browser has the texts too, but would need a second version of the rules on accents, apostrophes and short words. Cutting 24 texts of the maximum length into words, the most for a page of 12, takes 8 ms.

The server sends the passage of each biography that has one, and the page chooses the language. The back button restores the page without asking the server, sometimes after a change of language.

**Alternatives considered**:

- Marking the words in the browser. The passage could then disagree with the results.
- A single passage in the language of the request. It would stay in the previous language with the back button.

## What is marked

**Decision**: whole words. For "comed", the word "comedian" is marked.

**Rationale**: the normalized form may be longer than the original, as with "œ". Marking only the typed letters needs a table of positions, for a detail that does not help to understand the result.

## Apostrophes in names

**Decision**: the same form in `search_name` and in what is typed. The migration computes the column again.

**Rationale**: FR-004 covers names too, and phones often insert the typographic form. Today, "O’Connor" is not found with "o'connor". Every search that works today still works.
