# Contract: scheduling a publication

## Addresses of the dashboard

Not part of the public API. Both ask for a signed-in person with a confirmed address who may publish the profile, and share the limit on changes (`star-mutations`).

### `PUT /dashboard/stars/{slug}/schedule`

Named `dashboard.stars.schedule.update`. Sets or moves the date.

```json
{ "scheduled_for": "2027-07-14T07:00:00.000Z", "seen": "9f86d081884c7d65..." }
```

The date is in UTC, in the form that `Date.toISOString()` gives.

`seen` is the `version` of the profile that the page showed: a hash of its content, its status and its dates. The decision is refused if the profile has changed since: the editor may not have read the new text. `PATCH /dashboard/stars/{slug}/status` takes it too. It is optional, and the public API ignores it.

### `DELETE /dashboard/stars/{slug}/schedule`

Named `dashboard.stars.schedule.destroy`. Cancels the date.

### Answers

| Situation | Answer |
| --- | --- |
| Done | Back to the page of the profile, with a message |
| Date missing, badly written, past or more than a year ahead | Error on `scheduled_for` |
| Profile already published, or no date left to cancel | Error on `status`, and the page shows the current state |
| Profile changed since the page was opened | Error on `status`, and the page shows the current state |
| Not allowed | 403 |
| Unknown profile | 404 |

### `GET /dashboard?scheduled=1`

The profiles that have a date, the nearest first. Combines with `search`. A contributor only gets their own.

## Command

`php artisan stars:publish-scheduled`, run every minute by the scheduler. It can be run by hand, and twice without harm.

| Situation | Exit code |
| --- | --- |
| Nothing due, or everything published | 0 |
| At least one profile failed: reported in the log, the others are published, and it is tried again a minute later | 1 |
| Published, but the email could not be sent or queued: reported in the log. It is not sent again | 0 |

On a server without the Docker image:

```text
* * * * * cd /path/to/projet-stars && php artisan schedule:run >> /dev/null 2>&1
```

## Public API

No new address, field or parameter. A scheduled profile is `in_review`. `PATCH /api/v1/stars/{slug}/status` cancels its date, with the same answer as today.
