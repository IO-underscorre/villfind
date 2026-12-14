# Villfind

A platform to find and "hire" villains: a Vue site where clients browse the villains and
their owners manage them from a dashboard, on a Laravel API.

This monorepo merges two repositories and keeps the full history of both:

- `villfind-back-office` → [`backend/`](backend/)
- `villfind-showcase` → [`frontend/`](frontend/)

`git log -- backend` / `git log -- frontend` show the history of each project.

## Structure

```text
villfind/
├── backend/        Laravel 13 (PHP 8.5): the API (public, session, dashboard, payments) and emails
├── frontend/       Vue 3 + Vite: showcase, account pages and dashboard, on the API
├── docs/           guides: development setup, development tools, deployment
├── scripts/        npm run dev and npm run check (docs/DEV-TOOLS.md)
├── .github/        CI, Dependabot, pull request template
└── package.json    npm workspaces + scripts to run everything together
```

Rules for changing the code (commits, checks, conventions) are in
[`CONTRIBUTING.md`](CONTRIBUTING.md); AI agents also follow [`AGENTS.md`](AGENTS.md).

## Quick start

Requirements: Node 26, PHP 8.5, Composer, MySQL. Step-by-step guide for Windows:
**[docs/SETUP.md](docs/SETUP.md)**.

```powershell
npm install
cd backend; composer install; copy .env.example .env; php artisan key:generate; php artisan storage:link; cd ..
npm run dev        # MySQL too, unless it is already running
# the first time, from another terminal: cd backend; php artisan migrate --seed
```

| Script | What it does |
| --- | --- |
| `npm run dev` | showcase Vite (:5174) + Laravel (:8000) + queue worker + MySQL (+ Stripe CLI, Mailpit), with a status row for each ([DEV-TOOLS.md](docs/DEV-TOOLS.md)) |
| `npm run dev:api` / `dev:web` / `dev:queue` | each of the three processes on its own, with all its output |
| `npm run check` | every check CI runs, at once, with a status row for each; `npm run check -- pint pest` runs only those named ([DEV-TOOLS.md](docs/DEV-TOOLS.md#npm-run-check)) |
| `npm run test:web` / `test:api` | the front-end tests (Vitest) or the backend tests (Pest) |
| `npm run build` | production build of the frontend |
| `npm run db:start` | runs MySQL in the foreground |
| `npm run db:fresh` | recreates the database and seeds it again |
| `npm run lint` | ESLint on the JavaScript and Vue files |
| `npm run format` / `format:check` | formats (or checks) PHP with Pint and the rest with Prettier |

Configuration:

- `backend/.env` (from `.env.example`): database, Stripe, mail, queue, `FRONTEND_URL` (where
  the backend home page redirects). Emails are queued: the `queue` process of `npm run dev`
  sends them (see [docs/SETUP.md](docs/SETUP.md#6-first-run), also for Mailpit). Buying a sponsorship
  from the dashboard needs Stripe test mode keys, otherwise the payment form does not load
  (see [docs/SETUP.md](docs/SETUP.md#pay-with-stripe-optional)).
- `frontend/.env.local` (from `.env.example`): `VITE_BACKEND_URL`, the backend URL, and
  `VITE_API_ORIGIN`, needed only when the API runs on a subdomain.
- Deploying on one domain or on subdomains: [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

Tests: `php artisan test` (from `backend/`) uses a separate `villfind_testing` database,
which must exist: `mysql -u root -e "CREATE DATABASE villfind_testing"`. The front-end tests
run with `npm run test:web` (Vitest, in `frontend/tests/`), or keep running on every change with
`npm run test:watch -w frontend`.

Test data: the seeders create one verified user per villain (`test1@test` / `test1`, …,
`test49@test` / `test49`). They sign in on <http://localhost:5174/account/login>.
`php backend/artisan villfind:admin test1@test` makes one of them an administrator. Villain
images live in `backend/database/data/images/` and
the seeder copies them to the public storage.

## Modernization roadmap

Target architecture: **API-only `backend/`** (Laravel + Sanctum) and **the whole front end
in `frontend/`** (public showcase, account pages and dashboard in Vue). The Blade back office
kept working until the dashboard replaced it; now Blade renders only the emails.

1. **Monorepo** ✅ merged histories, npm workspaces, Vite 8, configurable backend URL.
2. **Local environment** ✅ PHP 8.3, Composer, MySQL 9.7; migrations and seeders, showcase
   and admin checked in the browser.
3. **Up-to-date backend**:
   - ✅ Laravel 10 → 12, Sanctum 4, PHPUnit 11, `pacificdev/laravel_9_preset` removed.
     Laravel 11 was skipped: it is out of security support and Composer blocks every
     11.x release because of open advisories.
   - ✅ PHP 8.5 and Laravel 12 → 13: CSRF middleware renamed to `PreventRequestForgery`,
     no PHP object unserialization from cache, JSON session serialization, PHPUnit 12.
   - ✅ Braintree PHP SDK 6.40 (gateway bound in the container, keys read from
     `config/services.php`), Drop-in UI 1.48. Replaced by Stripe since (step 6).
   - ✅ Test suite green (28 tests): Breeze tests adapted to the custom registration,
     redirects and soft-deleted users; fixed the bugs they exposed (profile email could
     not be updated, verify-email page crashed, top bar crashed for users without a
     villain, debug `var_dump` in villain creation); checkout covered with a fake gateway.
   - ✅ Security pass (51 tests):
     - Sponsorships are recorded only after a successful payment, at the price stored in
       the database, with the transaction id. The unpaid purchase URL is gone and checkout
       requires login.
     - Users can edit or delete only their own villain and read or delete only their own
       messages. Messages and statistics now use the villain id instead of the user id.
     - Contact emails reach the villain's owner (they went to the user whose id matched
       the villain id).
     - The public API no longer exposes purchase prices or user fields other than the
       contact email. The message and review forms are limited to 5 per minute per IP.
     - Registration creates the user and the villain in one transaction from validated
       fields only. Admin routes are limited to the actions that exist, and the dead API
       routes are removed.
   - ✅ Privacy (57 tests):
     - Villains use soft deletes, so deleting one keeps its orders, messages and reviews.
       Deleting an account hides its villain, and restoring the account brings it back.
       Hidden villains disappear from the showcase and cannot receive messages or reviews.
     - The showcase shows an optional public `contact_email` set in the profile. The login
       email is never published: contact messages are still delivered to it.
     - Slugs are unique across hidden villains too.
4. **Single front end**:
   - ✅ SPA authentication (116 backend tests): the showcase signs in with a Laravel session
     cookie through Sanctum, never a token, and the Blade back office keeps working.
     - Session API under `/api`: login, logout, registration (user and villain, shared with
       the Blade form), current user, email verification and password reset. It answers
       only the SPA (the `spa` middleware group); the public API stays stateless.
     - Email verification is required for the admin area. Accounts that existed before were
       marked as verified.
     - Security: the same login rate limit as Blade, registration and reset links limited
       per IP, no way to find out which addresses are registered, one password policy
       (breached passwords refused in production), other sessions ended when the password
       changes, lockouts logged.
     - Emails have the Villfind look and are sent in the background by a queue worker, with
       encrypted jobs.
     - Account pages in Vue under `/account` (sign in, become a villain, forgot and reset
       password, email confirmation, account) with a Pinia store and route guards.
     - Development goes through the Vite proxy; production runs on one domain or on
       subdomains ([docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)).
   - ✅ Account settings (148 backend tests): `/account/settings` in the showcase, with the
     same actions behind the Blade profile.
     - Email change through a link sent to the new address: the old one keeps working
       until it is opened, and is told about the change afterwards. An address that
       already has an account gets a notice instead, with the same answer to the user.
     - Password change: other devices are signed out and the owner gets an email.
     - Account deletion with the password and the villain's name typed out: account and
       villain are soft deleted.
     - Every action that asks for the password is limited to six tries a minute.
   - ✅ Dashboard (191 backend tests): `/dashboard` in the showcase, on the dashboard API
     (`/api/dashboard`, verified accounts, the villain always taken from the session).
     - Overview, villain profile (create, edit, delete), messages, reviews with their
       summary, monthly statistics (own charts, with a table view) and sponsorships (paid
       through Stripe since step 6).
     - Images and CVs are stored as paths on a configurable disk (`MEDIA_DISK`); images are
       re-encoded as WebP, scaled down and stripped of their metadata.
   - ✅ Blade back office removed (137 backend tests): its pages, login forms, controllers
     and tests are gone, and every link, in the site and in the emails, leads to the SPA.
     The backend serves only the API (and redirects its home page to the site); API
     requests always get JSON, even without the `Accept` header.
   - ✅ Bootstrap, Popper, Bootstrap Icons and the back office's Vite build removed: the
     backend has no front-end assets left, so logos and styles live only in `frontend/`.
5. **Quality**:
   - ✅ Formatting and linting (Pint, Prettier, ESLint), checked in CI together with the
     backend tests and the build; Dependabot for Composer, npm and the actions.
   - ✅ Every component on `<script setup>` (Composition API): the public showcase (home,
     advanced research, villain page and its forms) was the last part on the Options API. It
     calls the public API through its own client (`src/api/showcase.js`) instead of the old
     global store, and the villain page loads again when its link changes.
   - ✅ Front-end tests with Vitest (38 tests), run in CI: the HTTP clients (CSRF retry, expired
     sessions), the auth store, the route guards, the villain card and the villain page.
   - ✅ Backend tests on Pest 5 (138 tests): written as `test()` closures with `expect()`;
     `tests/Pest.php` binds the feature tests to the application, the testing database and
     the shared helpers.
6. **Payments** ✅ Stripe instead of Braintree (148 backend tests, 49 front-end tests).
   - The dashboard embeds Stripe Checkout, opened by the API at the plan's price from the
     database. Stripe's form takes the card and runs 3D Secure, which European banks
     require (PSD2): no payment detail reaches Villfind. Stripe.js loads only at checkout.
   - A sponsorship is recorded once it is paid, by the webhook (`/api/stripe/webhook`,
     signed events) or when the customer comes back from paying, whichever comes first:
     both record a payment once, by its id. Payments that arrive later (bank debits) are
     recorded when the money does, and a payment whose plan or villain is gone is logged
     for a refund by hand. The order keeps the amount paid.
7. **User roles** ✅ capabilities rather than exclusive roles, checked by the backend (policies
   and middleware) and by the route guards:
   - visitors, not registered: browse the showcase and contact the villains through the
     anonymous form;
   - every account is a client: it hires villains, keeps its conversations with them and leaves
     reviews tied to the account;
   - an account that owns a villain also runs it from its dashboard, and can still hire others;
   - administrators moderate villains and reviews and follow sponsorships. The first one is
     made on the server (`php artisan villfind:admin <email>`), the others by an administrator
     from the admin area.

   Steps:
   - ✅ Client accounts (154 backend tests, 51 front-end tests): an account has a name, shown
     on its reviews and conversations and changed in the settings. `/account/register` creates
     a client account, `/account/register/villain` an account with its villain (named after
     it); a client creates its villain later from the dashboard. Existing accounts took their
     villain's name.
   - ✅ Reviews tied to accounts (166 backend tests, 60 front-end tests): a verified account
     reviews a villain once, under its current name, and changes or deletes the review from the
     villain's page; nobody reviews their own villain. Visitors can no longer review. Anonymous
     reviews already written stay, marked as such, and a deleted account's reviews stay without
     its name.
   - ✅ Conversations (187 backend tests, 67 front-end tests): a verified account writes to a
     villain from its page and follows the replies in `/account/conversations`; the villain
     answers from the dashboard. One conversation per client and villain, new messages counted
     on both sides, and an email to the other side for each message (10 a minute per account).
     Visitors keep the one-off contact form. A conversation stays readable when either side is
     gone, without a reply box.
   - ✅ Admin area (213 backend tests, 77 front-end tests): `/admin`, for verified
     administrators (`is_admin`, the `admin` gate and the `requiresAdmin` route guard).
     - Villains: every villain with its owner, hidden or restored by an administrator. The owner
       of a hidden villain keeps the account but can neither run it nor create another one; a
       villain its owner deleted is never brought back.
     - Reviews removed for good; sponsorship orders listed with what they earned (refunds stay
       in Stripe); accounts listed to grant or revoke the role, never one's own, each change
       logged.
     - The first administrator is made on the server with `php artisan villfind:admin <email>`
       ([docs/DEPLOYMENT.md](docs/DEPLOYMENT.md#administrators)).
8. **Themes** ✅ light, dark and automatic (follows the system's `prefers-color-scheme`), chosen
   from the navbar and remembered on the device. The colours are CSS custom properties with
   semantic names (`frontend/src/assets/style/generals/_theme.scss`), so the theme changes
   without reloading, and an inline script in `index.html` applies the choice before the first
   paint. The navbar shows the light logo on the dark theme.
9. **Languages** ✅ English and Italian (226 backend tests, 90 front-end tests).
   - The site, the dashboard and the admin area start in the browser's language and switch
     from the navbar; the choice is kept on the device. The texts are in
     `frontend/src/i18n/locales/` (vue-i18n), page titles included; dates, numbers and prices
     follow the language (`frontend/src/i18n/format.js`).
   - The API answers in the language of the page (`Accept-Language`, read by the `SetLocale`
     middleware): validation messages from `backend/lang/it/`, its own messages from
     `backend/lang/it.json`, with the English sentence as the key.
   - An account keeps its language (`users.locale`, saved from the navbar while signed in), and
     its emails are written in it, the contact form's and the conversations' included. The
     Stripe payment form opens in the language of the page.
   - What villains write about themselves, the skills, services and universes, and the
     sponsorship plans stay as they are stored.

Known issues (inherited from the original projects):

- Hidden villains and deleted accounts are kept indefinitely. A retention rule (for
  example, purge personal data after N months while keeping orders) is still to define.
- Reviews need a verified account, but one person can still open several accounts to review
  the same villain. The anonymous reviews written before accounts cannot be checked.
- The seeded passwords (`test1`, …) do not follow the password policy. They still work,
  since the policy applies only when a password is chosen.
- The account and dashboard pages have no component tests yet, apart from the sponsorship
  checkout: Vitest covers the clients, the auth store and the route guards they rely on.
