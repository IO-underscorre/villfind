# Contributing

The rules for anyone who changes this repository, people and AI agents alike. What the project
is and where it comes from are in [`README.md`](README.md), which also maps the rest of the
documentation; AI agents also follow [`AGENTS.md`](AGENTS.md).

## Where things are written

Each kind of text has one home. Everywhere else, link to it instead of repeating it.

| What | Where |
|---|---|
| What Villfind is and where it comes from; what changed in the rework; what it does; a quick start; the known issues | [`README.md`](README.md) |
| How the backend is organized: its API, accounts, data, payments, files, emails and tests | [`backend/README.md`](backend/README.md) |
| How the front end is organized: its pages, API clients, languages, themes and tests | [`frontend/README.md`](frontend/README.md) |
| How to install the development tools on Windows (Scoop, PHP, Composer, MySQL, Node), configure the project and run it the first time, with its sample data | [`docs/SETUP.md`](docs/SETUP.md) |
| The npm scripts; what `npm run dev` and `npm run check` show, and how to add a service or a check to them | [`docs/DEV-TOOLS.md`](docs/DEV-TOOLS.md) |
| How to deploy: same domain or subdomains, environment, queue worker, mail | [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) |
| Rules for changing the code: commits, checks, conventions | this file |
| What AI agents must do on top of these rules | [`AGENTS.md`](AGENTS.md), loaded for Claude Code by `CLAUDE.md` |
| What a class, method or component is or does, and why | its comment, in the code |
| The checklist of a pull request | `.github/pull_request_template.md`, repeating rules from this file |

When something new comes up:

- **A new rule** goes in this file, in the section of its topic or in a new one, never in a file of
  its own.
- **Something only agents must do** goes in `AGENTS.md`.
- **A known issue** goes in the "Known issues" of `README.md`, and leaves it in the commit that
  fixes it. **A new feature** updates "What it does" there, in the commit that completes it.
- **A new area, folder or flow of a workspace** (an API area, a page area, a store, a way of
  storing files…) is described in the README of its workspace, in the same commit.
- **A guide to the environment** goes in `docs/`. An audit or a report belongs in the commit,
  pull request or issue it is about; what stays true from it moves to the homes above.
- A change that makes one of these texts wrong updates it in the same commit.
- Everything is in English (see "Code conventions").

## Commits

- Use [Conventional Commits](https://www.conventionalcommits.org/): `type(scope): summary`
  - types: `feat`, `fix`, `refactor`, `perf`, `style`, `test`, `docs`, `build`, `chore`
  - scope: the workspace it changes (`backend`, `frontend`), or a narrower area (`api`, `dashboard`,
    `payments`, `auth`, `deps`); omit it when the change is global
  - summary in English, lower case, no trailing period, on one line, in the imperative mood, as
    in "if applied, this commit will …":
    `fix(backend): void the charge when a sponsorship cannot be recorded`
  - a body after a blank line, in plain paragraphs or short lists: what changes for the people
    who use the site or the dashboard, and why
- One logical change per commit; unrelated changes go in separate commits. A change and the
  documentation it makes true go in the same commit. Upgrades (Laravel, PHP, a major package) go
  in small commits of their own.
- Before committing, these must pass (CI runs the same ones on every push and pull request);
  `npm run check` runs them all at once, `npm run check -- eslint vitest` only the ones named:
  - `eslint`, `prettier` and `pint`, always;
  - `pest` (`php artisan test`) when the change touches the backend. It needs MySQL running
    (`npm run dev -- db`), and creates its `villfind_testing` database at the first run (see
    [`docs/SETUP.md`](docs/SETUP.md#the-databases));
  - `vitest` and `build` when the change touches the frontend.
- A commit that only reformats code is listed in `.git-blame-ignore-revs`, so `git blame` skips
  it.

## Code conventions

- The project's language is English: code, comments, test names, interface texts, flash and
  validation messages, commit messages and the Markdown files. Italian text found in touched code
  is translated in the same change.
- The site speaks English and Italian, and Italian lives only in the translation files. A text
  the user reads is never written in a component: it gets a key in both
  `frontend/src/i18n/locales/en.json` and `it.json`, and dates, numbers and prices go through
  `frontend/src/i18n/format.js`. In the backend, messages and emails go through `__()` with the
  English sentence as the key, and the Italian one goes in `backend/lang/it.json` (a test fails
  when one is missing). What villains write stays as written.
- Formatting is the tools' job, not yours: Pint formats PHP (`backend/pint.json`, Laravel
  preset), Prettier formats JavaScript, Vue, styles, JSON, YAML and HTML (`.prettierrc.json`;
  `.prettierignore` lists what it skips). Run `npm run format`, or let VS Code format on save
  with the recommended extensions, and don't hand-format against them. Indentation comes from
  [`.editorconfig`](.editorconfig): four spaces in the backend, two in the frontend, in JSON and
  in YAML; line endings are LF (also enforced by
  `.gitattributes`). Blade views and Markdown have no formatter: follow the style of the file
  you are changing.
- ESLint (`eslint.config.mjs`) checks correctness only (JavaScript recommended, Vue essential).
  Don't turn a rule off to get past an error: fix the code, or explain the exception in a
  comment next to an inline `eslint-disable-next-line`.
- Backend: it serves only the API, in `routes/api.php` and its controllers; every page is the
  front end's, and Blade renders only the emails. Input is
  validated in form requests or `validate()`, never mass-assigned from the raw request.
  Ownership checks (a user acts only on their own villain, messages and orders) are covered by
  tests.
- Frontend: the backend URL comes from `VITE_BACKEND_URL`, never written in the code.
- Colours come from the custom properties of `frontend/src/assets/style/generals/_theme.scss`,
  never written in a component: use the semantic ones (`--clr-bg`, `--clr-surface`,
  `--clr-text`, `--clr-heading`, …), which change with the theme, and the brand palette for
  fills. A colour that the dark theme needs different gets a new semantic property there.
  For a see-through colour use `translucent(var(--clr-…), 0.1)`: `rgba()` cannot take a
  custom property.
- Uploaded files are stored on the media disk (`MEDIA_DISK`) and the database keeps only their
  path on it; the models build the URLs (`image_url`, `cv_url`), which the API returns absolute.
- A new setting goes in `.env.example` with a placeholder value, and is read through `config/`
  in the backend, never with `env()` outside the config files.
- Comments say what a thing is or does and why, not what the code already says. Use `/** … */`
  above classes and methods (PHP and JavaScript), `//` next to statements. A comment that explains
  a security choice, a browser quirk or a library's behaviour is never removed while the choice
  stays.
- Dependency updates come from Dependabot (`.github/dependabot.yml`): merge one only when the
  checks pass.
