# Quickstart: check the history with previous values

To run once the feature is written, on a development installation with `DEMO_MODE=false`. The rules are in the [specification](spec.md), what an entry can show in the [data model](data-model.md).

## Prepare

```bash
php artisan migrate
npm run build
php artisan serve
```

Sign in as the author of a draft that already has an edit in its history.

## Check by hand

1. Look at the existing edit. Expected: it says that its values were not kept.
2. Change the last name and the category together, then open the change. Expected: both fields, old and new, and no other.
3. Write a biography of several paragraphs, save, change one word, save, and open the change. Expected: this word alone is marked in both versions.
4. Erase the biography, save, and open the change. Expected: the whole old text can be selected and copied, without the words "removed" or "added", and the new value is said to be empty.
5. Write several paragraphs again, save, then add a portrait. Expected: the entry says that the portrait was added, and does not mention the biography.
6. Replace the portrait, then remove it. Expected: one entry for each, and nothing to open.
7. Save more than 20 changes. Expected: "Show older changes" leads down to the creation of the profile, then disappears.
8. Type something in the form without saving, then open and close a change. Expected: what was typed is still there.
9. Do steps 2 to 4 with the keyboard only, then on a screen of 390 px. Expected: everything can be reached, without scrolling sideways.
10. Open `/dashboard/stars/<slug>/history/<id>` as another contributor, then signed out. Expected: refused, then sent to the sign-in page.

## Check automatically

```bash
php artisan test
npm test
npm run test:e2e
```
