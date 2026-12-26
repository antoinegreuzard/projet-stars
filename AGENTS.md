# Projet Stars: guide for coding agents

A directory of fictional stars: a public catalogue, a dashboard where contributors write and editors publish, and a REST API. Laravel 13, Inertia 3, Vue 3, TypeScript, Tailwind CSS 4.

## Commands

| Task | Command |
| --- | --- |
| Install | `composer install && npm install` |
| Run | `php artisan serve` and `npm run dev` |
| Tests | `php artisan test`, or `php artisan test --filter=Name` for one |
| PHP style | `vendor/bin/pint` |
| Static analysis (level 9) | `vendor/bin/phpstan analyse --memory-limit=1G` |
| Front-end lint, test types and format | `npm run lint` and `npm run format` |
| Front-end tests, coverage 90 % at least | `npm test` |
| Browser tests | `npm run test:e2e`, `test:smoke`, `test:performance`, `test:load`, `test:visual` (needs Docker) |
| Type check and build | `npm run build` |
| API documentation | `php artisan l5-swagger:generate` |

Build the assets once before running the tests: the pages need the Vite manifest. Build them again before the browser tests: they run on the build.

Playwright starts its own sites, with their own database. Its version is pinned: change it together with the reference images (`npm run test:visual -- --update-snapshots`), and look at them before you commit them. A fixed bug gets a test in `tests/js/regression`, `tests/browser/regression` or, in PHP, with `#[Group('regression')]`.

## Architecture

- `app/Actions/Stars`: one class per use case. The site and the API call the same actions, so a rule never lives in a controller.
- `app/Data`: immutable typed objects passed to the actions. Form requests create them.
- `app/Enums`: `StarStatus::canBecome()` is the only definition of the publishing workflow.
- `app/Policies`: who may do what. Actions that change an existing star lock its row, then check the policy on it.
- `app/Builders`: catalogue queries.
- `resources/js`: typed Vue pages and components. Labels live in `labels.ts`, translations in `i18n.ts`, colours in `resources/css/app.css`.

## Rules

- A contributor edits only their own drafts and never publishes. Editors can do both.
- Write the history entry in the same transaction as the change it describes.
- `role` is not mass assignable. Change it with `php artisan user:role`.
- Slugs never change once created: public links depend on them.
- The API is public under `/api/v1`. Do not break its responses. After changing it, regenerate and commit the documentation.
- Demo mode (`DEMO_MODE=true`) shares its accounts between visitors: it must keep blocking sign-ups, account changes and uploads.
- No secret and no real person's data in the code, the seeds or the tests. The one exception is the author's own profile, which the author asked for: do not add details to it.

## Conventions

- Code and comments are in English. The README and pull requests are in French.
- The interface is in English and French. Write the English text in `t()` or `__()`, and its translation in `lang/fr.json`: the build fails on a missing one in Vue. The API answers in English only.
- Fix the cause of a PHPStan or ESLint error: no ignore comment, no baseline.
- A change in behaviour comes with a test. Do not skip or weaken a test to make it pass.
- A migration that has reached `main` is never edited: add a new one.
- Add a dependency only when the framework does not already cover the need.
- When a route changes, change it in `tests/js/support/routes.json` too: a contract test compares them.
- CI requires the checks `laravel-tests`, `phpcs` and `lint-format`. Keep these job names.

## Before you finish

Run Pint, PHPStan, the tests, and for front-end changes the lint, format, test and build commands. Report what you ran and what failed.

## New features

Larger features go through [Spec Kit](https://github.com/github/spec-kit): `/speckit-specify`, `/speckit-plan`, `/speckit-tasks`, then `/speckit-implement`. The project's principles are in `.specify/memory/constitution.md`. A small fix does not need a specification.

`specs/` describes how the application behaves today. Read the matching specification before changing a behaviour, and update it in the same pull request.
