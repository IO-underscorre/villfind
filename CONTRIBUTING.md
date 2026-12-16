# Contributing

The rules for anyone who changes this repository, people and AI agents alike. What the project is
and where it comes from are in [`README.md`](README.md), how it works in the guides listed below; AI
agents also follow [`AGENTS.md`](AGENTS.md).

## Where things are written

Each kind of text has one home. Everywhere else, link to it instead of repeating it.

| What                                                                                                                                              | Where                                                              |
| ------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------ |
| What Villfind is and where it comes from, what changed in the rework, what it does, a quick start, the known issues, the map of the documentation | [`README.md`](README.md)                                           |
| Installing the tools on Windows, configuring the project, the first run and the sample data                                                       | [`SETUP.md`](SETUP.md)                                             |
| The scripts of every day; what `npm run dev` and `npm run check` show, and how to add a service or a check to them                                | [`DEV-TOOLS.md`](DEV-TOOLS.md)                                     |
| How the backend and the front end are built, part by part, and why                                                                                | [`ARCHITECTURE.md`](ARCHITECTURE.md)                               |
| The checks and the tests: what each catches, how to run, write and fix them                                                                       | [`TESTING.md`](TESTING.md)                                         |
| Putting it online: layouts, environment, queue, mail, payments, what goes wrong                                                                   | [`DEPLOYMENT.md`](DEPLOYMENT.md)                                   |
| Rules for changing the repository: commits, checks, conventions, dependency updates                                                               | this file                                                          |
| What AI agents must do on top of these rules                                                                                                      | [`AGENTS.md`](AGENTS.md), loaded for Claude Code by `CLAUDE.md`    |
| Reference for one folder: the glossary of the translations and how to add a language                                                              | a `README.md` in that folder (`frontend/src/i18n/`)                |
| What a workspace is, and the commands to run from it                                                                                              | a `README.md` in it (`backend/`, `frontend/`)                      |
| What a class, method or component is or does, and why                                                                                             | its comment, in the code                                           |
| The checklist of a pull request                                                                                                                   | `.github/pull_request_template.md`, repeating rules from this file |

The guides (`SETUP.md`, `DEV-TOOLS.md`, `ARCHITECTURE.md`, `TESTING.md`, `DEPLOYMENT.md`) describe
how things are and how they work, and why; this file says what every change must do. A guide or a
workspace README never restates a rule: it links to it here. A guide describes the whole; the
details of one declaration stay in its comment.

When something new comes up:

- **A new rule** goes in this file, in the section of its topic or in a new one, never in a file of
  its own.
- **Something only agents must do** goes in `AGENTS.md`.
- **How something works** goes in the guide of its topic, in the same commit: a new area, folder or
  flow (an API area, a page area, a store, a way of storing files…) in `ARCHITECTURE.md`, a new
  check or kind of test in `TESTING.md`, a new setting or service for production in `DEPLOYMENT.md`.
  A new guide at the root needs the owner's agreement, a row in this table and one in the map of
  `README.md`.
- **A known issue** goes in the "Known issues" of `README.md`, and leaves it in the commit that
  fixes it. **A new feature** updates "What it does" there, in the commit that completes it.
- **A record that changes over time** other than the known issues (a register, a status) goes in a
  root file named after its topic in capitals, linked from this table. Use GitHub's names where one
  fits, such as SECURITY.md or CHANGELOG.md.
- **Name things so they can be checked.** A path in backticks is a file or folder of the repository,
  written from its root (`backend/routes/api.php`), or the bare name of a file no other file shares
  (`ReviewsApiTest.php`); an address on the site starts with `/`, as `/api/villains`. A link may
  lead to a heading (`SETUP.md#6-first-run`). A section is cited by its heading's exact name, as
  "Commits" in `CONTRIBUTING.md` or `CONTRIBUTING.md` ("Commits"), and as (see "Commits") within its
  own document. Every guide and workspace README is linked from the map in `README.md` and named in
  the table above. `tests/docs.test.mjs` fails on a path, link, section or name that a document gets
  wrong, and on a document missing from either.
- **No `docs/` folder and no one-off reports in the repository.** An audit or a report belongs in
  the commit, pull request or issue it is about; what stays true from it moves to the homes above.
- A change that makes one of these texts wrong updates it in the same commit.
- Everything is in English (see "Code conventions").

## Commits

- Use [Conventional Commits](https://www.conventionalcommits.org/): `type(scope): summary`
  - types: `feat`, `fix`, `refactor`, `perf`, `style`, `test`, `docs`, `build`, `chore`
  - scope: the workspace it changes (`backend`, `frontend`), or a narrower area (`api`, `dashboard`,
    `payments`, `auth`, `deps`); omit it when the change is global
  - summary in English, lower case, no trailing period, on one line of at most 72 characters, in the
    imperative mood, as in "if applied, this commit will …":
    `fix(backend): void the charge when a sponsorship cannot be recorded`
  - a body after a blank line, in every commit, in plain paragraphs or short lists wrapped at 72
    columns: what changes for the people who use the site, the dashboard or the admin area, and why
- One logical change per commit; unrelated changes go in separate commits. A change and the
  documentation it makes true go in the same commit. Upgrades (Laravel, PHP, a major package) go in
  small commits of their own.
- Before committing, these must pass (CI runs the same ones on every push and pull request; what
  each catches and how to run it is in [`TESTING.md`](TESTING.md)). `npm run check` runs them all at
  once, `npm run check -- eslint vitest` only the ones named:
  - `eslint`, `prettier`, `pint` and `docs`, always;
  - `pest` (`php artisan test`) when the change touches the backend. It needs MySQL running
    (`npm run dev -- db`), and creates its `villfind_testing` database at the first run (see "The
    databases" in [`SETUP.md`](SETUP.md));
  - `vitest` and `build` when the change touches the frontend.
- A commit that only reformats code is listed in `.git-blame-ignore-revs`, so `git blame` skips it.

## Code conventions

- The project's language is English: code, comments, test names, interface texts, flash and
  validation messages, commit messages and the Markdown files. Italian text found in touched code is
  translated in the same change.
- A text the user reads is never written in a component or a controller: it goes through the
  translation files, in every language (see "Translations").
- Formatting is the tools' job, not yours: Pint formats PHP (`backend/pint.json`, Laravel preset),
  Prettier formats JavaScript, Vue, styles, JSON, YAML, HTML and Markdown, whose prose it wraps at
  100 columns (`.prettierrc.json`; `.prettierignore` lists what it skips). Run `npm run format`, or
  let VS Code format on save with the recommended extensions, and don't hand-format against them.
  Indentation comes from [`.editorconfig`](.editorconfig): four spaces in the backend, two in the
  frontend, in JSON, YAML and Markdown; line endings are LF (also enforced by `.gitattributes`).
  Blade views have no formatter: follow the style of the file you are changing.
- Prettier pads every row of a Markdown table to its longest cell, so a long cell makes the whole
  table hard to read as text, and changing it rewrites every row. Keep tables for short cells and
  for grids that compare, like the then and now of `README.md`; write sentences as a list.
- ESLint (`eslint.config.mjs`) checks correctness only (JavaScript recommended, Vue essential).
  Don't turn a rule off to get past an error: fix the code, or explain the exception in a comment
  next to an inline `eslint-disable-next-line`.
- Backend: it serves only the API, in `routes/api.php` and its controllers; every page is the front
  end's, and Blade renders only the emails. Input is validated in form requests or `validate()`,
  never mass-assigned from the raw request. Ownership checks (a user acts only on their own villain,
  messages and orders) are covered by tests.
- Frontend: the backend URL comes from `VITE_BACKEND_URL`, never written in the code.
- Colours come from the custom properties of `frontend/src/assets/style/generals/_theme.scss`, never
  written in a component: use the semantic ones (`--clr-bg`, `--clr-surface`, `--clr-text`,
  `--clr-heading`, …), which change with the theme, and the brand palette for fills. A colour that
  the dark theme needs different gets a new semantic property there. For a see-through colour use
  `translucent(var(--clr-…), 0.1)`: `rgba()` cannot take a custom property.
- Uploaded files are stored on the media disk (`MEDIA_DISK`) and the database keeps only their path
  on it; the models build the URLs (`image_url`, `cv_url`), which the API returns absolute.
- A new setting goes in `.env.example` with a placeholder value, and is read through `config/` in
  the backend, never with `env()` outside the config files.
- Comments say what a thing is or does and why, not what the code already says. Use `/** … */` above
  classes and methods (PHP and JavaScript), `//` next to statements. A comment that explains a
  security choice, a browser quirk or a library's behaviour is never removed while the choice stays.

## Translations

The site speaks English and Italian, the API and its emails included (see "Languages" in
[`ARCHITECTURE.md`](ARCHITECTURE.md)). English is the source: every text is written in English
first, and Italian lives only in the translation files. The readers are clients looking for a
villain to hire and owners running one, on a tongue-in-cheek marketplace of fictional villains: a
translation keeps the tone of the English, plain and playful, and reads as if it had been written in
Italian in the first place. A literal or merely correct translation is not done.

- **Where texts go.** A text the user reads gets a key in `frontend/src/i18n/locales/en.json` and in
  every other language file, page titles and names read only by screen readers included; dates,
  numbers and prices go through `frontend/src/i18n/format.js`. In the backend, messages and emails
  go through `__()` with the English sentence as the key, and the translation goes in
  `backend/lang/it.json`.
- **Know the context first.** Find where the text is shown (a button, a title, an error, an email)
  and write what an Italian speaker would write there.
- **Use the site's words.** The glossary in
  [`frontend/src/i18n/README.md`](frontend/src/i18n/README.md) has the terms of the site: use them,
  always the same, in the front end and in the API alike, and add one there when you settle a new
  term.
- **Never translate names**: Villfind, the villains' names, the names of the sponsorship plans, and
  whatever villains and their owners write about themselves, skills, services and universes
  included, which stay as they are stored.
- **Placeholders and plurals.** Keep every placeholder: `{name}` in the front end, `:name` in the
  API. Plural forms are separated by `|` (`{n} recensione | {n} recensioni`), as many as the
  language needs: Italian agrees with a number where English may not. A character vue-i18n reads as
  syntax (`@`, `$`, braces) is written as a literal, `{'@'}`, when it is meant as text.
- **Address and typography.** Address the user with tu, as the files already do. Use … for ellipses.
- **Every language in the same change.** A new or changed English text is translated in the same
  commit. `frontend/tests/i18n/locales.test.js` fails on a missing or extra key, an empty text, a
  lost placeholder or a character vue-i18n reads as syntax; `LocaleApiTest.php` fails on a sentence
  of the API or the emails without its Italian line. When you are not sure how to say something, ask
  the owner rather than guess, and say so in the pull request.

## Dependency updates

Dependabot (`.github/dependabot.yml`) opens pull requests that update the Composer and npm packages
every week, and the actions of the workflows every month. It proposes a package's version only a
week after its release, so a broken or compromised one is likely to be withdrawn first. The minor
and patch updates of Composer come together in one pull request, and so do those of npm, while each
major update comes on its own; the actions all come in one. Nothing is merged by itself.

- Merge an update only when CI passes on it.
- Before merging a major update, read its release notes and try the site with `npm run dev`.
