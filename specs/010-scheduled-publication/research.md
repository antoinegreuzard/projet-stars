# Research: Scheduled publication

Checked on 2026-12-28, on a development machine, with the versions of the project.

## What publishes at the right time

**Decision**: a command run every minute by the scheduler of Laravel, which looks for the dates that have come.

**Rationale**: the date in the database is the only truth. Moving or cancelling it is enough, and a publication missed during a stop is found at the next run (FR-008).

**Alternatives considered**:

- A delayed job in the queue: the demo uses the `sync` queue, whose `later()` ignores the delay and runs the job at once. The profile would be published immediately. Elsewhere, moving or cancelling would leave old jobs behind.
- Counting a profile as published once its date has passed, when pages are read: no scheduler needed, but no email and no history entry (FR-009), and every query would have to know the rule.

## Running the scheduler in the Docker image

**Decision**: a loop in `entrypoint.sh` that runs `schedule:run`, then waits 60 seconds. The page renderer already works this way.

**Rationale**: a run takes 0.2 s and 57 MB, then gives everything back. The command runs in that same process, through `call()`. With `command()`, Laravel starts a second one and sends its output to `/dev/null`: the cause of a failure would be missing from the logs of the container. The user of the image is not an administrator, so `cron` is not an option. The loop drifts by less than a second per minute: far from the 5 minutes of FR-007.

**Alternatives considered**: `schedule:work`, made for development, stays in memory with 54 MB, a tenth of the demo server.

## Publishing once

**Decision**: lock the row, then check again that the profile is in review and that its date has come. No `withoutOverlapping()`.

**Rationale**: two processes that publish the same row at the same time were run three times on SQLite: each time, the second waited, then found the work done. The project already opens its transactions in `IMMEDIATE` mode. MySQL locks the row; this was read, not run.

`withoutOverlapping()` keeps its lock for 24 hours by default if the process is killed, which would stop every publication for a day. It would add nothing to the lock of the row.

## A page that is out of date

**Decision**: the pages of the dashboard send the version that they showed, a hash of the content, the status and the dates. On the locked row, the action refuses a decision made on another version.

**Rationale**: without it, "Return to draft" clicked a moment after the planned time undoes the publication, since a published profile may go back to draft, and the author gets two emails. In the same way, "Change the date" could plan a text that the author has changed meanwhile. The page shows the new state, the fields of the form included, and a second click is enough if the decision still holds. The author, who may no longer change a published profile, gets the same answer rather than an error page.

**Alternatives considered**: sending the status only. It would miss a text changed, then sent for review again. Sending `updated_at`: it has a precision of one second, so a change in the same second would go unnoticed. A counter in the table: one more column, for the same result.

## Sharing the change of status

**Decision**: take the change itself out of `ChangeStarStatus`, into a class used by the button, the API and the command.

**Rationale**: `ChangeStarStatus` asks for a user and checks their rights. Giving it the planner would fail once they have lost their role, and skipping the check with an option would weaken the door that everyone uses.

The email follows the rule of today: the author gets one unless they made the decision themselves, here by choosing the date.

## The date and its time zone

**Decision**: a native `datetime-local` field. The browser turns it into UTC before sending it, and the server only accepts that form.

**Rationale**: the browser knows the rules of its zone for the chosen day. Checked with Paris: 9:00 gives 07:00 UTC in July and 08:00 UTC in January. A date without its zone, or a word such as "tomorrow", is refused by the server.

On 28 March 2027, 2:30 does not exist in Paris: the browser reads 3:30. The moment written under the field shows it before confirming.

`Intl` refuses `dateStyle` together with `timeZoneName`, so the parts of the date are listed one by one. With `shortOffset`, the zone reads "UTC+2" in French and "GMT+2" in English.

The entries of the history keep their times in UTC, written as such, like the rest of the site.

**Alternatives considered**: storing the zone of the editor. Only the instant matters once the date is chosen, unless a country changes its rules in the meantime.

## No fourth status

**Decision**: the date is a column, not a `StarStatus`.

**Rationale**: the documentation of the API lists three statuses (FR-016). Everything that hides a profile in review hides a scheduled one without a line of code (FR-006).

## Keeping the date out of the API

**Decision**: a resource and a request of their own for the dashboard, which extend the shared ones.

**Rationale**: `StarResource` and `ListStarsRequest` serve the API, the public pages and the dashboard alike. Adding the date there would change the answers of the API, and tell visitors of a published profile more than they need.
