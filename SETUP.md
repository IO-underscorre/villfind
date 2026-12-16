# Development environment setup (Windows)

How to install everything Villfind needs on Windows 11, configure it and run it the first time.
Everything installs **without administrator rights**, inside the user folder. Once it runs, the
commands of every day are in [DEV-TOOLS.md](DEV-TOOLS.md).

| Tool     | Version                       | How                       | Notes                                                       |
| -------- | ----------------------------- | ------------------------- | ----------------------------------------------------------- |
| Git      | 2.5x                          | already installed         |                                                             |
| Node.js  | 26 LTS                        | **nvm**                   | see `.nvmrc`                                                |
| Scoop    | latest                        | official script           | command-line package manager, similar to Homebrew           |
| PHP      | **8.5** (+ 8.3 as a fallback) | Scoop, `versions` bucket  | switch versions with `scoop reset`                          |
| Composer | 2.x                           | Scoop                     |                                                             |
| MySQL    | 9.7 LTS                       | Scoop (`mysql-lts`)       | MySQL 8.4 is not available on Scoop; 9.7 is the current LTS |
| HeidiSQL | optional                      | Scoop (`extras/heidisql`) | database GUI                                                |
| Mailpit  | optional                      | Scoop (`mailpit`)         | catches the emails the app sends, with a web inbox          |

> **Why two PHP versions?** The backend runs on PHP 8.5 (Laravel 13 supports 8.3–8.5). Keeping 8.3
> installed is optional: it makes it easy to check whether a problem comes from the PHP version. The
> test tools (Pest 5) need PHP 8.4, so on 8.3 only `composer install --no-dev` works and the tests
> do not run. Skip `php83` in the commands below if you don't need it.

---

## 1. Scoop

In a **regular PowerShell terminal** (not as administrator):

```powershell
Set-ExecutionPolicy -ExecutionPolicy RemoteSigned -Scope CurrentUser
Invoke-RestMethod -Uri https://get.scoop.sh | Invoke-Expression

# extra buckets: specific versions (php83, php85...) and extra apps
scoop bucket add versions
scoop bucket add extras

# Visual C++ runtime, required by the Windows builds of PHP and MySQL
scoop install extras/vcredist2022
```

## 2. PHP (with version switching, like nvm)

```powershell
scoop install versions/php83 versions/php85
scoop reset php85     # make 8.5 the active version
php -v
```

### Enable the extensions Laravel needs

Windows PHP builds ship with almost every extension disabled. GD and EXIF re-encode the uploaded
images (resize, WebP, upright orientation). This script creates a `laravel.ini` file in the `conf.d`
folder of **each** installed version (Scoop reads it automatically):

```powershell
foreach ($v in 'php83', 'php85') {
    $confd = Join-Path (scoop prefix $v) 'cli\conf.d'
    @'
extension=curl
extension=exif
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=sodium
extension=zip

memory_limit = 512M
upload_max_filesize = 20M
post_max_size = 25M
'@ | Set-Content -Encoding ascii (Join-Path $confd 'laravel.ini')
}

php -m   # must list curl, exif, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, sodium, zip
```

If you install another version later (e.g. `php86`), run the script for it as well.

### Cheat sheet: nvm ⇄ Scoop

| Task               | Node (nvm)         | PHP (Scoop)                    |
| ------------------ | ------------------ | ------------------------------ |
| Install a version  | `nvm install 26`   | `scoop install versions/php85` |
| Use a version      | `nvm use 26`       | `scoop reset php85`            |
| Installed versions | `nvm list`         | `scoop list php`               |
| Active version     | `node -v`          | `php -v`                       |
| Update patches     | `nvm install 26`   | `scoop update php83 php85`     |
| Uninstall          | `nvm uninstall 24` | `scoop uninstall php83`        |

Keep in mind:

- `scoop reset` switches the version **globally**; there is no `.nvmrc` equivalent that switches
  automatically when you enter a folder.
- After a `scoop reset`, **open a new terminal**: terminals that were already open keep pointing to
  the previous version's configuration folder.
- Composer always uses the active PHP: run `composer install` again after switching to another PHP
  major.
- Alternative: [pvm](https://github.com/hjbdev/pvm) is a direct nvm clone for PHP
  (`pvm install 8.5`, `pvm use 8.5`), but it is younger and less maintained; Scoop also manages
  Composer and MySQL with the same command.

## 3. Composer

```powershell
scoop install composer
composer --version
```

## 4. MySQL 9.7 LTS

```powershell
scoop install mysql-lts
```

Scoop initializes the database on first install: user `root`, **empty password** (fine for local
development only).

### Listen on localhost only

By default MySQL listens on every network interface, so anyone on the same network could log in as
`root` without a password. Restrict it to `localhost`:

```powershell
$ini = Join-Path (scoop prefix mysql-lts) 'my.ini'
(Get-Content $ini) -replace '^\[mysqld\]$', "[mysqld]`nbind-address=127.0.0.1`nmysqlx-bind-address=127.0.0.1" | Set-Content -Encoding ascii $ini
Get-Content $ini   # bind-address=127.0.0.1 must appear under [mysqld]
```

Scoop keeps `my.ini` across updates, so this is a one-time step.

### Start the server

`npm run dev` starts it together with the rest of the project (see [First run](#6-first-run)). To
run it alone, for the first run or for the backend tests, use a dedicated terminal (Ctrl+C to stop
it):

```powershell
npm run dev -- db     # from the project root: only MySQL, of the services of npm run dev
```

The server is up when its row gets a green dot and the heading says `ready`.

### The databases

There is nothing to create by hand. `villfind` holds the site's data: at the
[first run](#6-first-run) `php artisan migrate` finds it missing and asks to create it, and `yes` is
the answer. `villfind_testing` is for the backend tests, which create it at their first run and
rebuild it at every run (see `backend/phpunit.xml`), so they never touch the other one. Every table
gets the `utf8mb4_unicode_ci` collation of `config/database.php`, whatever the default of its
database.

Optional GUI: `scoop install extras/heidisql` (MySQL, host `127.0.0.1`, user `root`, empty
password), or DBeaver: `scoop install extras/dbeaver`.

> To keep MySQL always running as a Windows service, from an **administrator** terminal:
> `mysqld --install MySQL --defaults-file="$(scoop prefix mysql-lts)\my.ini"` then
> `net start MySQL`. To remove it: `sc stop MySQL` and `sc delete MySQL`.

## 5. Node.js

The project requires Node 26 (LTS):

```powershell
nvm install 26
nvm use 26
```

## 6. First run

From the root of the repository:

```powershell
npm install                     # installs the JS dependencies of the frontend and the root tools

cd backend
composer install
copy .env.example .env
php artisan key:generate
php artisan storage:link        # exposes uploaded files (images, CVs)
php artisan migrate --seed      # with MySQL running: the database (answer yes), tables, sample data
cd ..

copy frontend\.env.example frontend\.env.local   # optional, only to change the backend URL

npm run dev
```

`npm run dev` starts the showcase on <http://localhost:5174>, Laravel on <http://127.0.0.1:8000>,
the queue worker and MySQL (unless it is already running), with a status row for each at the bottom
of the terminal. What the rows say, where the full output goes and how it stops:
[DEV-TOOLS.md](DEV-TOOLS.md).

The showcase logs in with a Laravel session cookie, which browsers send only to the same site, and
`localhost:5174` and `127.0.0.1:8000` are two sites. So its Vite server forwards `/api` and
`/sanctum` to Laravel: for the browser the API comes from `localhost:5174`, as it does in production
behind the reverse proxy ([DEPLOYMENT.md](DEPLOYMENT.md)). Open the showcase from
<http://localhost:5174>, not from `127.0.0.1:5174`, which is another site again.

With `QUEUE_CONNECTION=database` (the default in `.env.example`) emails wait in the `jobs` table
until the `queue` process sends them. Jobs that fail three times end up in `failed_jobs`:
`php artisan queue:failed` lists them, `php artisan queue:retry all` sends them again.

### Sample data

The seeders fill the database from `backend/database/data/`: 15 universes, the skills and services,
the sponsorship plans, and 49 villains with their images, reviews, messages, page views and
sponsorships. Each villain has a verified account that owns it: `test1@test` with the password
`test1`, `test2@test` / `test2`, and so on up to `test49`. Sign in from
<http://localhost:5174/account/login>.

To open the admin area, make one of them an administrator:

```powershell
php backend/artisan villfind:admin test1@test
```

`npm run db:fresh` drops every table and seeds them again: it wipes whatever was added since.

### Configuration

The defaults of the two `.env.example` files work for development as they are.

- `backend/.env`: the URLs of the API (`APP_URL`) and of the site (`FRONTEND_URL`, where the
  backend's home page redirects), the database, the disk of the uploads (`MEDIA_DISK`), the queue,
  the mail and the Stripe keys. The session and CORS settings matter only when deploying
  ([DEPLOYMENT.md](DEPLOYMENT.md)).
- `frontend/.env.local`, optional, copied from `frontend/.env.example`: the backend's URL
  (`VITE_BACKEND_URL`) and `VITE_API_ORIGIN`, needed only when the API runs on a subdomain.

Emails and payments need a little more, in the next two sections.

### See the emails (optional)

With `MAIL_MAILER=log` emails are written to `backend/storage/logs/laravel.log`, where the
verification and reset links can be copied from. To read them as they would arrive, with the layout
and the buttons, install Mailpit, a local mail server with a web inbox:

```powershell
scoop install mailpit
```

Then set in `backend/.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

and restart `npm run dev`: it starts Mailpit too, listening on this computer only (SMTP on port
1025, inbox on <http://127.0.0.1:8025>). Nothing leaves the computer: Mailpit keeps every email.

### Pay with Stripe (optional)

Sponsorships are paid through Stripe. Its test mode charges nobody: create a free account on
<https://dashboard.stripe.com/register> (no business details needed for test mode), copy the two
keys from <https://dashboard.stripe.com/test/apikeys> and set in `backend/.env`:

```dotenv
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
```

In the checkout use the card `4242 4242 4242 4242`, any future date and any CVC; the card
`4000 0027 6000 3184` asks for 3D Secure, like most European cards do. Stripe's
[test cards](https://docs.stripe.com/testing) list more, declined ones included.

This is enough to buy a sponsorship: when the payment completes, the dashboard asks the API, which
records it. To receive Stripe's events too, as production does (they record payments whose page was
closed, and those that arrive days later), forward them with the Stripe CLI:

```powershell
scoop bucket add stripe https://github.com/stripe/scoop-stripe-cli.git
scoop install stripe
stripe login
stripe listen --forward-to http://127.0.0.1:8000/api/stripe/webhook
```

`stripe listen` prints a signing secret (`whsec_...`), the same at every start: set it as
`STRIPE_WEBHOOK_SECRET` in `backend/.env` and stop it with Ctrl+C. From then on `npm run dev` starts
it, as the `stripe` row.

## 7. Keeping everything up to date

```powershell
scoop update               # updates Scoop and the package lists
scoop status               # shows what can be updated
scoop update *             # updates everything (PHP patches, Composer, MySQL...)
nvm install 26             # latest Node 26 patch
```

## Recommended VS Code extensions

Listed in `.vscode/extensions.json`; VS Code suggests them when you open the folder: Vue (Volar),
Laravel (official), PHP Intelephense, EditorConfig, ESLint, Prettier and Laravel Pint. With them, VS
Code formats on save with the project settings in `.vscode/settings.json` (Prettier for JavaScript,
Vue, styles, JSON, YAML and HTML; Pint for PHP).
