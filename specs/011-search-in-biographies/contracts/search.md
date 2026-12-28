# Contract: Search

## Addresses

They do not change: `search` is still a parameter of `/`, `/dashboard` and `/api/v1/stars`, limited to 100 characters.

| Typed | Compared with names | Compared with biographies |
| --- | --- | --- |
| `val` | any part | a word that begins with "val" |
| `tv` | any part | not searched |
| `comedian of tv` | any part, for each term | "comedian" as a beginning, "of" and "tv" as whole words |
| `l'opera` | "l'opera", any part | "l" followed by a word that begins with "opera" |
| `d'or` | "d'or", any part | not searched |
| `%` | the sign itself | not searched |
| `du rab ?` | any part, for each term | "du" as a whole word, "rab" as a beginning. The sign is ignored |

Each term must match the name or one of the two biographies. Short terms are searched in the biographies only next to a term that has a word of three letters or digits.

## Order

1. Profiles whose name matches every term.
2. The others.

In each group, the order asked with `sort`. The "Scheduled" tab of the dashboard is still sorted by date only.

## Catalogue

Each profile of `stars.data` gets one more field: an empty list without a search or when the name matches every term, else one passage for each biography that explains the result: it matches a term that the name does not. Terms without a word of three letters or digits only count when no longer one explains the result in either biography.

```json
{
  "passages": [
    {
      "language": "fr",
      "parts": [
        { "text": "Le présentateur météo devenu ", "marked": false },
        { "text": "humoriste", "marked": true },
        { "text": " après avoir annoncé pendant une semaine le temps d’un autre", "marked": false },
        { "text": "…", "marked": false }
      ]
    }
  ]
}
```

The page shows the passage in the language of the visitor, or else the other one. The parts are plain text.

## API

`GET /api/v1/stars?search=` gives the same profiles in the same order as the catalogue. Each one has the same fields as before, without `passages`.
