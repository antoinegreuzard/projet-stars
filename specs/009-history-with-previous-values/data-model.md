# Data Model: History with previous values

One migration adds a column to `star_activities`. Existing entries keep `null`.

| Column | Type | Content |
| --- | --- | --- |
| `field_changes` | JSON, nullable | The texts that an edit replaced and wrote. `null` when there are none |
| `field_changes_bytes` | Unsigned integer | The encoded size charged to history storage allowances; zero without texts |

It is a list with one item per field, in the order of the form:

| Key | Type | Content |
| --- | --- | --- |
| `field` | string | `first_name`, `name`, `category`, `description` or `description_fr` |
| `before` | string or `null` | The old value, whole. `null` when it was empty |
| `after` | string or `null` | The new value, whole. `null` when it is empty |

`before` and `after` always differ. A category is kept as its code, such as `film`, and named when it is shown.

## Details of an edit

`details` keeps its `fields` key, the names of the fields that changed. An edit can now have two more:

| Key | Value | When |
| --- | --- | --- |
| `portrait` | `added`, `replaced` or `removed` | The portrait changed |
| `values` | `deleted` | The texts were deleted, because 50 more recent edits exist |
| `values` | `limit` | The texts were not stored, because an account or service byte allowance was full |

## What an edit shows

The first line that matches applies.

| Condition | Shown |
| --- | --- |
| `field_changes` is not `null` | A button that opens the change |
| `details.values` is `deleted` | The values were deleted: only those of the last 50 edits are kept |
| `details.values` is `limit` | The values were not kept because history storage is full |
| `details.portrait` exists | Nothing more: only the portrait changed |
| Otherwise | The values were not kept at the time |

## Rules

- The entry and its texts are created by the same insert, in the transaction of the change.
- The last 50 edits of a profile count every edit, even those of the portrait alone. Creations and changes of status do not count.
- When an edit leaves the last 50, `field_changes` becomes `null` and `details.values` becomes `deleted`, in one update and in the transaction of the new edit. An edit that had no texts does not change.
- The encoded byte count is checked under the shared storage lock against per-account and service-wide allowances. Profiles whose author deleted their account share one allowance. An edit over either allowance is saved without texts and with `details.values` set to `limit`.
- Deleting a profile deletes its entries, as today. Deleting an account empties `user_id` and keeps the texts.
- Nothing else ever changes an entry.
