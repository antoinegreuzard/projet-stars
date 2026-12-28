# Quickstart: check two-factor authentication

To run once the feature is written, on a development installation with `DEMO_MODE=false`. The rules are in the [specification](spec.md), the answers of the API in the [contract](contracts/api.md).

## Prepare

```bash
composer install && npm install
php artisan migrate
npm run build
php artisan serve
```

An authenticator app is needed. Emails are written to `storage/logs/laravel.log`. Run `php artisan queue:work` to send those that wait.

## Check by hand

1. Create an account, confirm its address and turn on two-factor authentication on `/profile`. Expected: a QR code, then 8 recovery codes, and an email.
2. Reload the page. Expected: the codes are gone.
3. Sign out, then in. Expected: a code is asked after the password. The code used for the setup is refused, the next one works.
4. Sign in with a recovery code, twice. Expected: accepted, then refused.
5. Request an API token without a code, then with one. Expected: 422 with `errors.code`, then 201.
6. Enter 5 wrong codes. Expected: no code is accepted for 15 minutes, on the site or the API, and one email.
7. Run `php artisan user:role <address> editor` on an account without it, then on this one. Expected: refused, then accepted.
8. Run `php artisan user:reset-two-factor <address>`. Expected: signed out everywhere, and a link to choose a password.
9. Restart with `DEMO_MODE=true`. Expected: no trace of it on `/profile`, and the demo editor publishes.

## Check automatically

```bash
php artisan test
npm test
npm run test:e2e
```
