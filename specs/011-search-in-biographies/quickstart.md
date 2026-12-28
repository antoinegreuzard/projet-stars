# Quickstart: Search in the biographies

## Prepare

```bash
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

`migrate:fresh` empties the local database. To keep it, use `php artisan migrate`: existing profiles can be found at once.

## Try

1. Search "humoriste" on the home page: Jonas Weber appears, with the passage and the word marked.
2. Switch to English: he is still there, and the passage is in French.
3. Search "weber comedian": he is found by his name and his biography.
4. Search "a", then "tv": only names are searched.
5. Search the name of a star whose word is also in other biographies: the star comes first.
6. Sign in as a contributor and search a word of a draft that belongs to someone else: nothing appears.
7. Call `/api/v1/stars?search=humoriste`: same profile, no `passages`.
8. Search "ferries", open a profile, change the language there, then go back: the passage is in the new language.
9. Search "du rab ?": Mei Tanaka-Roux appears despite the sign. Search "zzzz": the list is empty.

Do steps 1 and 3 again at 390 px, with the keyboard only.

## Speed

With 1,000 published profiles and two biographies of 5,000 characters each, in a separate database, load `/?search=` with a word that is in no biography. The page must answer in less than one second. Do it on MySQL too if one is available.

## Check

```bash
php artisan test --filter='Search|Catalogue|StarApi'
```
