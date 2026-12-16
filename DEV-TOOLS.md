# Development tools: the scripts, `npm run dev` and `npm run check`

The commands of every day, run from the root of the repository. How to install the tools they start
is in [`SETUP.md`](SETUP.md); what each check catches, in [`TESTING.md`](TESTING.md).

## The scripts

- `npm run dev` starts the whole stack and keeps it running, on [the board](#the-board);
  `npm run dev -- db` starts [only the services named](#only-some-services).
- `npm run db:fresh` drops every table and seeds the database again: it wipes the data.
- `npm run check` runs every check CI runs, on the board; `npm run check -- eslint pest` only those
  named.
- `npm run lint`: ESLint on the JavaScript and Vue files.
- `npm run format` formats PHP with Pint and the rest with Prettier; `format:js` and `format:php` do
  one of them. To check without changing anything: `npm run check -- prettier pint`.
- `npm run test:api`: the backend tests (Pest), on the `villfind_testing` database.
- `npm run test:docs`: the test of the documents, against the files they name.
- `npm run test:web`: the front-end tests (Vitest); `npm run test:watch -w frontend` runs them again
  on every change.
- `npm run build`: the production build of the front end, in `frontend/dist/`.

`npm run dev` and `npm run check` run several processes at once and show them on the same board, at
the bottom of the terminal: the rest of this guide is about them.

## The board

```text
10:42:03 laravel error QueryException: SQLSTATE[42S02]… · backend/app/Http/Controllers/Api/VillainController.php:42
── villfind ───────────────────────────── ready in 1.8 s ──
 ● web      http://localhost:5174   0.3 s · 4 updates
 ● api      http://127.0.0.1:8000   0.5 s · 12 requests · 1 error
 ● queue    database queue          0.3 s · 2 jobs done
 ● db       mysql://127.0.0.1:3306  1.5 s
 Ctrl+C stops everything · full output in .dev-logs/
```

- The **heading** sums everything up: `starting…`, `ready in 1.8 s`, `1 down`, `stopped`.
- Each **row** is a process: its symbol, its name, where it answers, then how long it took and what
  it has done.
- The **last line** says how to stop it, and where the rest of the output is.
- **Above the board** scroll the lines worth reading: errors and warnings, nothing else.

The symbol at the start of a row:

| Symbol         | Meaning                                              |
| -------------- | ---------------------------------------------------- |
| spinner (cyan) | the process is at work: starting, or running a check |
| ● green        | it runs (or passed) and reported nothing             |
| ● yellow       | it runs, and reported a warning                      |
| ● red          | it reported an error, crashed, or failed             |
| ○ empty        | there is no process: not started yet, or stopped     |

Without a terminal (output piped to a file, CI) there is no board: each change is written as a line
instead.

## `npm run dev`

### What it starts

| Row      | What                                                                   | Where                                                                     |
| -------- | ---------------------------------------------------------------------- | ------------------------------------------------------------------------- |
| `web`    | showcase Vite (Vue)                                                    | <http://localhost:5174>, also `/api` and `/sanctum`, forwarded to Laravel |
| `api`    | Laravel (`php artisan serve`)                                          | <http://127.0.0.1:8000>, the API under `/api`                             |
| `queue`  | queue worker (`php artisan queue:listen`)                              | sends the emails in the background                                        |
| `stripe` | Stripe CLI (`stripe listen`), only when `STRIPE_WEBHOOK_SECRET` is set | forwards Stripe's events to the API                                       |
| `mail`   | Mailpit, only when `backend/.env` sends the emails to port 1025        | <http://127.0.0.1:8025>                                                   |
| `db`     | MySQL (`mysqld --console`)                                             | `DB_HOST`:`DB_PORT` of `backend/.env`                                     |

The `stripe` and `mail` rows appear only when `backend/.env` uses them: see
[Pay with Stripe](SETUP.md#pay-with-stripe-optional) and
[See the emails](SETUP.md#see-the-emails-optional) in SETUP.md. Mailpit is started listening on this
computer only.

MySQL and Mailpit are started only when nothing answers on their port yet. A server already running,
started by `npm run dev -- db` in another terminal or as a Windows service, is used as it is
(`already running`) and stays up after Ctrl+C. The queue worker waits for MySQL (`waiting for db`),
since it reads its jobs from the database.

A fresh clone that lacks something gets a red row that says what to do instead of a crash:
`backend/.env missing`, `run composer install in backend/`, `run npm install`. A port taken by
another program gives `port 8000 already in use`.

### Only some services

Name the rows to start only them:

```powershell
npm run dev -- db          # MySQL alone: for the backend tests, npm run db:fresh, the mysql client
npm run dev -- api queue   # the API and the queue worker, with MySQL, which the worker waits for
```

A service comes with the one it waits for. The board is the same, with fewer rows; Laravel's log is
read when `api` or `queue` runs. A name that is not a row stops at once with exit code 2, and so do
`stripe` and `mail` when `backend/.env` does not use them: the message says what to set.

### What the rows count

After the start time each row counts what its process has done, a quick sign that it is alive:

- `web`: hot updates and page reloads of the showcase;
- `api`: requests to Laravel;
- `queue`: jobs done;
- `stripe`: events forwarded.

Then come the errors and warnings it reported since it started. The colour of the dot follows them,
and stays until the next start.

### What scrolls above

Only errors and warnings, recognized by the words the tools use (`error`, `failed`, `warning`,
`deprecated`…), from two sources:

- **The processes' output.** MySQL shows only its `[ERROR]` lines: it prints the same warnings at
  every start. A webhook that the API answers with 4xx or 5xx is an error of `stripe`.
- **Laravel's log** (`backend/storage/logs/*.log`), as `laravel`. `artisan serve` does not show the
  exceptions of the requests: the log does. They count in the `api` row. An exception is shown in
  one line, with its class and the first file of the app it went through, which VS Code opens on
  click; the framework's files are skipped, since the mistake is rarely there.

The same line repeated right after itself is counted on it, `(×3)`, instead of filling the screen.
When a process crashes, its last lines are shown too, since the reason is often in lines that did
not look like errors.

### The full output

Each process writes everything it prints to `.dev-logs/<row>.log` (ignored by Git), emptied at every
start. To follow one while it runs:

```powershell
Get-Content -Wait .dev-logs\api.log
```

To read a process's output in the terminal as it comes, without the board, run its command from
[What it starts](#what-it-starts) in a terminal of its own: `mysqld --console`, `php artisan serve`
in `backend/`, `npm run dev -w frontend`…

### Stopping

Ctrl+C stops everything. The rows stay on screen with empty dots and their start times, as a summary
of the session. Pressed twice, Ctrl+C kills what is still stopping.

On Windows npm gives the prompt back as soon as Ctrl+C arrives, while the processes may still be
closing. So the board is drawn one last time at once and nothing is written after it. MySQL takes a
few seconds to write its data to disk (the last line says so): it receives the same Ctrl+C and stops
cleanly. If it is still up after 30 seconds it is killed, and it recovers its tables at the next
start.

## `npm run check`

```text
── villfind check ──────────────────── passed in 19.1 s ──
 ● eslint    npm run lint              1.9 s
 ● prettier  npm run format:js:check   2.4 s
 ● pint      npm run format:php:check  0.8 s
 ● docs      npm run test:docs         0.3 s · 5 passed
 ● vitest    npm run test:web          2.7 s · 91 passed
 ● build     npm run build             2.2 s
 ● pest      npm run test:api          19.0 s · 231 passed
 All checks passed
```

It runs at once the checks that "Commits" in [`CONTRIBUTING.md`](CONTRIBUTING.md) asks for before a
commit, which CI runs on every push. Each one is a script of `package.json`, shown after its name on
the board; what each catches is in "The checks" in [`TESTING.md`](TESTING.md).

A check that fails turns red with a short result (`3 problems`, `2 files to format`,
`1 failed, 230 passed`), and its whole output is written above the board, in its colours.

To run only some checks, name them:

```powershell
npm run check -- eslint vitest
```

`pest` needs MySQL running: when nothing answers on the port of `backend/.env` it fails at once with
`MySQL is not running`, without waiting for the tests to time out. Start it with
`npm run dev -- db`, or with the whole stack.

The exit code is 0 when everything passed, 1 when a check failed, 2 for a check name that does not
exist, 130 when stopped with Ctrl+C.

## Changing them

| File                                                     | What                                                                       |
| -------------------------------------------------------- | -------------------------------------------------------------------------- |
| [`scripts/dev.mjs`](scripts/dev.mjs)                     | the services of `npm run dev` and how each is started, checked and stopped |
| [`scripts/check.mjs`](scripts/check.mjs)                 | the checks of `npm run check` and how their result is read                 |
| [`scripts/lib/board.mjs`](scripts/lib/board.mjs)         | the board: rows, symbols, the lines above                                  |
| [`scripts/lib/processes.mjs`](scripts/lib/processes.mjs) | starting a process, reading its output, killing it with its children       |

They use Node only, with no packages. The fields of a service and of a check are described in the
comment above their list.

- **A new service** for `npm run dev`: an entry in the list of services at the top of `dev.mjs`,
  with its command and how to tell it is ready: a `port` that answers, or a `readyLine` in its
  output. An optional one gets `unused` too: what to set in `backend/.env` to use it.
- **A new check** for `npm run check`: a script in `package.json`, then an entry naming it in the
  list of checks at the top of `check.mjs`, with a `result` that reads the short result from its
  output.

Three choices to keep:

- **The commands of the services are written only in `dev.mjs`**, not as scripts of `package.json`.
  Through npm each would run under a process of npm, and its row would follow that process (its
  start, its end, the kill) instead of the service's. The checks are the opposite: commands that
  end, run as the scripts they are.
- **No keyboard shortcuts.** Reading single keys turns off, on Windows, the Ctrl+C that the console
  sends to every process, and MySQL needs it to stop cleanly.
- **A process is killed with its children** (`taskkill /T` on Windows): `artisan serve` and
  `queue:listen` run PHP in children of their own, npm runs scripts in a shell, and Scoop starts
  each program through a shim.
