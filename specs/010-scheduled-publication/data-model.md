# Data model: Scheduled publication

## Star

Two new columns:

| Column | Type | Rule |
| --- | --- | --- |
| `scheduled_for` | timestamp, nullable, indexed | In UTC. Set only while the profile is in review. When chosen: in the future, one year ahead at most |
| `scheduled_by` | reference to `users`, nullable | The last person who chose the date. Emptied when their account is deleted: the date stays |

Neither can be filled in from a request: only the actions write them.

`StarStatus` and `canBecome()` do not change.

### What happens to the date

| Event | Status | Date |
| --- | --- | --- |
| Schedule a draft | becomes in review | set |
| Schedule a profile in review | in review | set or moved |
| Cancel | stays in review | cleared |
| Edit the profile | in review | kept |
| Return to draft, on the site or with the API | draft | cleared |
| Publish at once, on the site or with the API | published | cleared |
| The date comes | published | cleared |
| Delete the profile | - | deleted with it |

`published_at` receives the time of the actual publication, not the planned one.

## StarActivity

No new column. Three new types, and two new keys in `details`:

| Type | Details | Person |
| --- | --- | --- |
| `scheduled` | `planned_for` | who chose the date |
| `rescheduled` | `planned_for` | who moved it |
| `schedule_cancelled` | `planned_for`, the date given up | who cancelled it |
| `status_changed`, existing | `planned_for` and `plan`: `done` when the planned publication took place, `cancelled` when this change put an end to it | who planned it for `done`, who made the change otherwise |

Scheduling a draft writes two entries: the change to "in review", then `scheduled`. Any other action writes one.

## Rollback

The migration deletes the entries of the three new types, then the two columns. The previous code reads the type as an enum and would fail on a value that it does not know. The two new keys are ignored by it.
