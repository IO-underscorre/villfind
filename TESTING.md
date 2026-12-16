# Testing

The checks that guard Villfind: what each one catches, how to run them, how the tests are built, how
to add one and what to do when one fails. Which checks must pass before a commit is in "Commits" in
[`CONTRIBUTING.md`](CONTRIBUTING.md); how `npm run check` shows them on its board is in
[`DEV-TOOLS.md`](DEV-TOOLS.md).

## The checks

Each check is a script of `package.json`, and `npm run check` runs them all at once
(`npm run check -- pint pest` only those named):

- **`eslint`** (`npm run lint`): JavaScript and Vue correctness, with ESLint's recommended and Vue
  essential rules (`eslint.config.mjs`); no style rules.
- **`prettier`** (`npm run format:js:check`): JavaScript, Vue, styles, JSON, YAML, HTML and Markdown
  not formatted by Prettier.
- **`pint`** (`npm run format:php:check`): PHP not formatted by Pint (`backend/pint.json`).
  `npm run format` fixes both.
- **`docs`** (`npm run test:docs`): a document that names a file, a heading or a name that doesn't
  exist, or is missing from the maps (see "The documents test").
- **`vitest`** (`npm run test:web`): the front-end tests (see "The front-end tests").
- **`build`** (`npm run build`): anything Vite cannot compile in the front end.
- **`pest`** (`npm run test:api`): the backend tests (see "The backend tests"). They need MySQL.

CI (`.github/workflows/ci.yml`) runs the same checks on every push to `main`, on every pull request
and when started by hand, in two jobs: "Backend tests" sets up PHP 8.5 and a MySQL 9.7 service and
runs Pint and Pest; "Lint, test and build" sets up the Node of `.nvmrc` and runs ESLint, Prettier,
the documents test, Vitest and the build. A newer push to a pull request cancels the run still going
for it; runs on `main` always finish.

## The backend tests

They are written in [Pest](https://pestphp.com), in `backend/tests/Feature/`:

- `backend/tests/Feature/Api/`: one file per area of the API, with `Dashboard/` and `Admin/` for
  those areas.
- `backend/tests/Feature/Auth/`: the session's security: sessions that end when the password
  changes, sign-in lockouts.
- `backend/tests/Feature/Mail/`: the emails: what they say, that they are queued without exposing
  addresses or tokens, and their language.
- The files at the top of `backend/tests/Feature/` cover what is not an endpoint: the
  `villfind:admin` command, the settings of the two deployments (`DeploymentConfigTest.php`), the
  villains hidden by an administrator, how images are stored.

`backend/tests/Pest.php` binds every feature test to the application, to `RefreshDatabase` and to
the helpers of `backend/tests/CreatesVillains.php`; the dashboard tests also get those of
`DashboardRequests.php`, and send their requests as the front end does, for Sanctum.

- **The database.** The tests run on their own, `villfind_testing` (`backend/phpunit.xml`), never on
  the development one. They create it at their first run; `RefreshDatabase` migrates it once and
  rolls back what each test wrote. MySQL must be running: `npm run dev -- db` starts it alone.
- **Nothing leaves the machine.** Mail goes to an array, the queue runs at once, the session and the
  cache stay in memory (`backend/phpunit.xml`). Stripe is never called: its Checkout Sessions
  service is bound in the container (`AppServiceProvider`), the tests replace it with a mock, and
  they sign the webhook's events with a test secret.

```powershell
npm run test:api                         # every backend test, from the root
cd backend
php artisan test --filter=Conversations  # only the tests whose name matches
php artisan test tests/Feature/Api/ReviewsApiTest.php
```

## The front-end tests

They run in Vitest, in a simulated browser (jsdom), with the configuration in the `test` block of
`frontend/vite.config.js`. `frontend/tests/` has the same folders as `frontend/src/`: the HTTP
clients (`api/`), the stores, the route guards (`router/`), the formatting helpers and the language
files against the English one (`i18n/`), some components (villain card, review form, conversation
thread, sponsorship checkout, statistics chart), the villain page and the admin pages (`views/`).

- `frontend/tests/setup.js` installs vue-i18n in English for every mounted component, so the tests
  read the English texts.
- `frontend/tests/fetch.js` replaces `fetch` with a mock that answers in order (`mockFetch`, with
  `jsonResponse`), so no test calls the backend.

```powershell
npm run test:web                          # every front-end test, from the root
npm run test:watch -w frontend            # again at every change
cd frontend
npx vitest run tests/stores/auth.test.js  # one file
npx vitest run -t "CSRF cookie"           # the tests whose name contains this
```

## The documents test

`tests/docs.test.mjs` checks that the Markdown files still match the repository, with Node's own
test runner (`node --test`), which needs no dependency and no build, and takes well under a second:

- every link leads to a file that exists, and to one of its headings when it names one
  (`SETUP.md#6-first-run`);
- every path in backticks is a file or folder of the repository, unless Git ignores it, as it does
  the files made on each machine or at run time (`backend/.env`, `frontend/dist/`);
- every name placed in a file ("`supported_locales` in `backend/config/app.php`") is in it;
- every section cited by name, in a document or in a code comment, is a heading of that document;
- every guide and workspace README is in the map of `README.md` and in the table of
  `CONTRIBUTING.md`.

How to name things so it can check them is in "Where things are written" in
[`CONTRIBUTING.md`](CONTRIBUTING.md).

## Writing a test

**A backend test** goes in the folder of its area in `backend/tests/Feature/Api/`, in the file of
the endpoint it calls (`ReviewsApiTest.php`), or a new one named after it. Write it in Pest's
syntax, named as a sentence of what must hold (`test('nobody reviews their own villain', …)`), and
build its data with the helpers of `CreatesVillains` and the factories. An endpoint that acts on
what belongs to an account gets a test where another account tries and is refused (see "Code
conventions" in [`CONTRIBUTING.md`](CONTRIBUTING.md)), as `ReviewsApiTest.php` does.

**A front-end test** goes in the folder of `frontend/tests/` that matches its file in
`frontend/src/`, named after it (`frontend/src/stores/auth.js` →
`frontend/tests/stores/auth.test.js`).

- Answer its requests with `mockFetch` and `jsonResponse`, never with the real API.
- Give each test the answers it needs, rather than resetting or clearing a `vi.mock` between tests:
  with Vitest 5, a mock reset between tests made rejections that the code handles fail the test.
- Mounted components speak English: a test that looks for a text breaks when that text changes in
  `en.json`, and is updated in the same commit.

## When a test fails

- **`pest` fails at once with `MySQL is not running`**, in `npm run check`: start it with
  `npm run dev -- db`, or with the whole stack. Run directly, `php artisan test` fails instead with
  a connection error.
- **A backend test** prints the assertion that failed; for an unexpected status, Laravel adds the
  exception or the validation errors of the answer. Run it alone with `--filter` while fixing it.
- **"every message the api and its emails translate has its italian line"**
  (`backend/tests/Feature/Api/LocaleApiTest.php`) lists the sentences passed to `__()` that have no
  Italian line: add them to `backend/lang/it.json`.
- **A front-end test** prints the difference between what was expected and what came.
- **The language files** (`frontend/tests/i18n/locales.test.js`) list the keys that are missing or
  extra, empty, without a placeholder of the English text, or with a character vue-i18n reads as
  syntax: fix the translation, not the test.
- **The documents test** lists every wrong entry: the document, and the path, link, name or section
  it gets wrong. Fix the document, or the code comment, not the test.
- **`prettier` or `pint`** lists the files to format: `npm run format` fixes them.
- **In CI** the output of every step is in the run's log, on GitHub's Actions tab.
