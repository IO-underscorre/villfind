## What and why

<!-- What changes for the people who use the site, the dashboard or the admin area, and why. -->

## Checks

See "Commits" in `CONTRIBUTING.md`. Tick what applies; explain any box left empty.

- [ ] `npm run check` passes: `php artisan test` when the backend changes, `npm run test:web` and
      `npm run build` when the front end does.
- [ ] New behaviour is covered by a test, authorization and payments above all.
- [ ] New settings are in the matching `.env.example`, with a placeholder value.
- [ ] Everything written into the repository is in English.
- [ ] New texts the user reads are in every language, with the glossary's terms
      (`frontend/src/i18n/README.md`): `en.json` and `it.json` in the front end,
      `backend/lang/it.json` in the API.

## Documents

- [ ] `ARCHITECTURE.md`, `TESTING.md`, `DEPLOYMENT.md`, `SETUP.md` and `DEV-TOOLS.md` still describe
      the project as this change leaves it; `README.md` still says what the site does and its known
      issues; any new text is in its home (see "Where things are written" in `CONTRIBUTING.md`).
