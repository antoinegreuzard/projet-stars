# Data model: Search in the biographies

## stars

| Column | Type | Content |
| --- | --- | --- |
| `search_text` | medium text, nullable | The words of the English then the French biography, without accents, capitals or punctuation, each between two spaces, and a line break between the two biographies. Null without a biography |

For "Le présentateur météo" alone: `" le presentateur meteo "`.

- Computed when `description` or `description_fr` changes, whatever saves the profile.
- Never sent: not to the pages, not by the API, not in the history.
- Medium text, because MySQL limits a text to 64 KB. Two biographies of 5,000 characters can take more once normalized: a Korean character becomes three, of three bytes each.
- No index: a search for text inside a column cannot use one.

`search_name` keeps its type. Its apostrophes all get the simple form `'`, for existing profiles too.

## Passage

Made for each search, never saved. A profile has at most two, one for each biography.

| Field | Type | Content |
| --- | --- | --- |
| `language` | `en` or `fr` | The biography it comes from |
| `parts` | list of `{ text, marked }` | Put together, they give the passage. At most 100 characters |
