# Quickstart: Scheduled publication

## Automatic checks

```bash
php artisan test --filter=Schedule
npm test
npm run build && npm run test:e2e
```

## By hand, on a development site

1. Run `php artisan migrate`, `php artisan serve` and `php artisan schedule:work`.
2. Sign in as `editor@example.com` and open a profile in review.
3. Choose "Schedule", two minutes ahead. The page shows the date with its zone, and the profile is not in the catalogue.
4. Wait without touching the site. Within a minute of the date, the profile is in the catalogue, and its history names the editor.
5. Schedule another profile and stop `schedule:work` before its date. Start it again after: the profile is published at once.
6. Schedule a third one, then sign in as its author. The date is on the dashboard, and returning it to draft warns that the date is cancelled.

## In the Docker image

```bash
docker build -t projet-stars .
docker run --rm -p 8080:8080 -e APP_ENV=production -e DEMO_MODE=true -e DB_CONNECTION=sqlite projet-stars
```

Do steps 2 to 4 on <http://localhost:8080>, without `schedule:work`. The window says that the demo has to stay awake.
