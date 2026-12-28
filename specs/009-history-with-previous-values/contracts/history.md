# Contract: reading the history

Two addresses for the pages of the dashboard. They are not part of the public API, which does not change, and may evolve with the site.

Both ask for a signed-in person with a confirmed address, and check `StarPolicy::manage()`: the author of the profile, or an editor who can use the role.

| Situation | Answer |
| --- | --- |
| Not signed in | 401 |
| Address not confirmed, or neither the author nor an editor | 403 |
| Unknown profile, or entry of another profile | 404 |

## `GET /dashboard/stars/{slug}/history?before={id}`

Named `dashboard.stars.history.index`. The 20 entries that come before the entry `id`, the most recent first. `before` is a required whole number; anything else gets 422.

```json
{
    "data": [
        {
            "id": 12,
            "type": "updated",
            "details": { "fields": "category, description" },
            "has_values": true,
            "user": "Camille",
            "created_at": "2026-12-28T10:05:00.000000Z"
        }
    ],
    "has_older": false
}
```

`user` is `null` when the account was deleted. The page of a profile receives the same entries, and `hasOlderActivities` as a property of its own.

## `GET /dashboard/stars/{slug}/history/{id}`

Named `dashboard.stars.history.show`. The texts of one edit. An entry without texts gets 404.

```json
{
    "data": [
        { "field": "category", "before": "film", "after": "stage" },
        { "field": "description", "before": "Plays detectives.", "after": null }
    ]
}
```

Texts are sent as they were written. The page shows them as text, never as HTML.
