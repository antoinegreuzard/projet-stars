# Contract: API tokens

Only `POST /api/v1/tokens` changes. It gains one optional field.

| Field | Required | Content |
| --- | --- | --- |
| `email`, `password`, `device_name` | Yes | As today |
| `code` | For an account with two-factor authentication | A code from the app, or a recovery code |

## Answers

| Case | Status | Body |
| --- | --- | --- |
| Correct, or `code` sent for an account that does not need it | 201 | `token` and `expires_at`, as today |
| Wrong email or password, with or without `code` | 422 | `errors.email`, as today |
| Correct password, `code` missing | 422 | `errors.code`: "A two-factor code is required." |
| Correct password, wrong or already used `code` | 422 | `errors.code`: "This code is not correct." |
| 25 active tokens | 422 | `errors.device_name`: revoke an existing token before creating another |
| 5 wrong codes in 15 minutes | 429 | `Retry-After` gives the seconds to wait |

A request refused for another reason than the code does not use it up, even when several arrive together: the same code still works afterwards.

A program knows that a code is needed when `errors` contains `code`. The word never appears unless the password is correct: the answer does not tell anyone else that the account exists or is protected.

## Unchanged

- An existing token works without a code, until it expires or is revoked. Turning two-factor authentication on revokes the tokens of the account.
- An editor without two-factor authentication receives the same 403 and 404 answers as a contributor.
