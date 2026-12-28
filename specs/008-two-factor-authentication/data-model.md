# Data Model: Two-factor authentication

One migration adds four nullable columns to `users`. Existing accounts keep `null` everywhere: it is off.

| Column | Type | Content |
| --- | --- | --- |
| `two_factor_secret` | text | The key shared with the app, encrypted with the application key |
| `two_factor_confirmed_at` | timestamp | When this app was confirmed. Also identifies the current second factor for the sessions |
| `two_factor_last_step` | unsigned big integer | The 30-second step of the last accepted code. A code from this step or an older one is refused |
| `two_factor_recovery_codes` | JSON | The SHA-256 hashes of the unused recovery codes |

None of them is mass assignable, and all are hidden when the user is turned into JSON.

## Rules

- The four columns are filled together and emptied together.
- An account has two-factor authentication when `two_factor_confirmed_at` is not `null`.
- A used recovery code is removed from the list, so the number left is its length.
- Deleting the account deletes everything with its row.

## Changes of state

| From | To | Condition | Effects |
| --- | --- | --- | --- |
| Off | On | Password, then a code from the new app | 8 recovery codes, other sessions and API tokens end, email |
| On | On, other app | Password and a code or recovery code, then a code from the new app | 8 new recovery codes, other sessions end, email |
| On | On, new recovery codes | Password and a code from the app | The old recovery codes stop working |
| On | Off | Password and a code or recovery code, and not the editor role | Email |
| Any | Off | `user:reset-two-factor` | Unusable password, sessions and API tokens end, email and link to choose a password |

## Kept in the session

| Value | Lifetime | Content |
| --- | --- | --- |
| Sign-in waiting for a code | 10 minutes | Account, fingerprint of the password hash and of the date the app was confirmed, "remember me", time |
| Setup in progress | 10 minutes | The new key, encrypted, and the time |
| New recovery codes | One page | The 8 codes, encrypted |
| Second factor passed | The session | The `two_factor_confirmed_at` of the factor |
