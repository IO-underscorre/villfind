# Translations

The texts of the site and how they are written in each language. How the languages load and switch
is in "Languages" in [`ARCHITECTURE.md`](../../../ARCHITECTURE.md); the rules every translation
follows are in "Translations" in [`CONTRIBUTING.md`](../../../CONTRIBUTING.md).

- `locales/en.json` holds the English texts, the source of every other language; `locales/it.json`
  the Italian ones, with exactly the same keys.
- `index.js` sets vue-i18n up, with the languages of the site (`LOCALES`) and their names.
- `format.js` writes dates, numbers and prices as each language does.

## Glossary

The words of the site, the same in the front end and in the emails and messages of the API
(`backend/lang/it.json`). Add a term when you settle a new one.

| English           | Italian               | Notes                                                    |
| ----------------- | --------------------- | -------------------------------------------------------- |
| villain           | villain               | masculine, the same in the plural: il villain, i villain |
| universe          | universo              |                                                          |
| skill             | abilità               |                                                          |
| service           | servizio              |                                                          |
| hire              | ingaggiare            |                                                          |
| client            | cliente               | the account that hires a villain                         |
| owner             | proprietario          | the account that runs a villain                          |
| account           | account               |                                                          |
| administrator     | amministratore        | "Admin" in page titles                                   |
| showcase          | vetrina               | the public pages, where villains are shown               |
| dashboard         | dashboard             |                                                          |
| advanced search   | ricerca avanzata      |                                                          |
| conversation      | conversazione         |                                                          |
| message           | messaggio             |                                                          |
| contact form      | modulo di contatto    |                                                          |
| review, to review | recensione, recensire |                                                          |
| rating            | valutazione           |                                                          |
| star              | stella                |                                                          |
| sponsorship       | sponsorizzazione      | sponsored: sponsorizzato                                 |
| plan              | piano                 | a sponsorship plan                                       |
| sign in, sign out | accedi, esci          | the page: accesso                                        |
| hide, hidden      | nascondere, nascosto  | what an administrator does to a villain                  |
| delete            | eliminare             |                                                          |
| restore           | ripristinare          |                                                          |
| email             | email                 | feminine                                                 |

## Adding a language

A language is added to both workspaces in the same change:

1. `locales/<code>.json`, with every key of `en.json` translated; in `index.js`, its code in
   `LOCALES`, its name, written in that language, in `LOCALE_NAMES`, and its messages in
   `createI18n`; in `format.js`, its regional tag in `INTL_TAGS`.
2. In the backend, its code in `supported_locales` in `backend/config/app.php`, its translations of
   the API's sentences in `backend/lang/<code>.json` and of Laravel's own messages in
   `backend/lang/<code>/`, as `it.json` and `it/` do.
3. A column in the glossary above.

`frontend/tests/i18n/locales.test.js` then checks the new file against `en.json`. The test of the
API's sentences reads `backend/lang/it.json` only: it needs the new file too.
