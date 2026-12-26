# Implementation Plan: French and English

**Spec**: [spec.md](spec.md) | **Date**: 2026-12-26

## Summary

Laravel translates with its own files. The interface uses the same `lang/fr.json`, whose keys are the English texts, so there is one list of translations and no new dependency.

## Changes

- `Language`: the two languages. `SetLanguage`: chooses the one of the request, on the site only.
- `LanguageController`: keeps the choice in a cookie, and in the account outside the demo.
- Migration: `stars.description_fr` and `users.locale`, both nullable.
- `lang/fr.json` for the interface and emails, `lang/fr/*.php` for Laravel's own messages.
- `resources/js/i18n.ts`: `t()` only accepts the keys of `lang/fr.json`, so `npm run build` fails on a missing one. ESLint refuses text written directly in a template.
- Pages, labels, notifications, API documentation and demo content.

## Decisions

- The browser keeps the current language apart from the page data. Inertia restores old page data with the back button, and the page would otherwise return to the previous language.
- Shared data is now added before the route looks for the profile. "Not found" pages did not receive it and stayed blank.

## Constitution Check

- **One rule, one place**: the biography goes through the same request and actions for the site and the API.
- **Behaviour is tested**: `LanguageTest`, `ManageStarsTest` and `StarApiTest`.
- **Types all the way**: translation keys are typed.
- **As simple as the need**: one more column rather than a translation table, which would only help from the third language.
