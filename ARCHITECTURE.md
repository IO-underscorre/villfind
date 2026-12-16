# Architecture

How Villfind is built: where each part lives, how the backend and the front end fit together, and
why. How to install and run it is in [`SETUP.md`](SETUP.md), the scripts of every day in
[`DEV-TOOLS.md`](DEV-TOOLS.md), the tests in [`TESTING.md`](TESTING.md), the servers in
[`DEPLOYMENT.md`](DEPLOYMENT.md). The rules for changing any of it are in
[`CONTRIBUTING.md`](CONTRIBUTING.md). What a single class, function or component does is in its
comment, in the code: this file stays at the level of the whole.

## Overview

Two applications in one repository:

- **The backend** (`backend/`) is a Laravel 13 application on PHP 8.5 and MySQL. It serves only a
  JSON API under `/api`, sends the emails through a queue and records the payments. Blade renders
  only the emails; the backend's home page redirects to the front end.
- **The front end** (`frontend/`) is a Vue 3 single-page application built by Vite: the public
  showcase, the account pages, the dashboard where owners run their villain, and the admin area.
  Every page of the site is its own.

The root `package.json` makes `frontend/` an npm workspace and holds the scripts for the whole
project (see [`DEV-TOOLS.md`](DEV-TOOLS.md)); the backend's PHP dependencies are Composer's, in
`backend/`.

The two meet in one place: sign-in. The front end signs in with a Laravel session cookie, which the
browser sends only to its own site, so the session API is reached on the site's own origin, through
a proxy (see "Sign-in and the session").

## Code map

```text
backend/                Laravel: the JSON API, the emails, the queue
  routes/api.php          every route of the API
  app/Http/               controllers, form requests, resources (the JSON), middleware
  app/Actions/            one class per operation that does more than save a row
  app/Models/             the Eloquent models
  app/Media/              how images and CVs are stored
  lang/                   the Italian texts of the API and the emails
  database/               migrations, seeders and the sample data
  tests/                  the Pest tests
frontend/               Vue 3 + Vite: every page of the site
  src/router/             the routes and the guard that leads the way
  src/views/              the pages, by area
  src/components/         the pieces of the pages, by area
  src/api/                the fetch client and one module per area of the API
  src/stores/             the Pinia stores: auth, locale, theme
  src/i18n/               vue-i18n, the texts in English and Italian, the formatters
  src/assets/style/       the Sass, with the colours of both themes
  tests/                  the Vitest tests
scripts/                npm run dev and npm run check
tests/                  the test of the documents
.github/                CI, Dependabot, the pull request template
```

## Sign-in and the session

The front end signs in with a session cookie through Sanctum, never with a token:

- The `spa` middleware group (`backend/app/Http/Kernel.php`) answers only the front end. Sanctum
  starts a session for requests from its origin, the stateful domains, which are derived from
  `APP_URL` and `FRONTEND_URL` (`backend/config/sanctum.php`), and `RequireFrontendSession` refuses
  the others with a 403.
- Requests that change something carry the `XSRF-TOKEN` cookie that `/sanctum/csrf-cookie` hands
  out, against cross-site request forgery.
- Browsers send the session cookie only to the same site, and `localhost:5174` and `127.0.0.1:8000`
  are two sites. So the front end calls the session API on its own origin: in development the Vite
  server forwards `/api` and `/sanctum` to Laravel (`frontend/vite.config.js`), in production a
  reverse proxy does, or the API runs on a subdomain of the site (see
  [`DEPLOYMENT.md`](DEPLOYMENT.md)).

The public API is the exception: it answers any origin, with no session and no cookies, so the
showcase calls it on `VITE_BACKEND_URL` directly.

## The API

Every route is in `backend/routes/api.php`, grouped by who may call it:

- **Public**: `/api/villains`, `/api/villain/{slug}`, `/api/list-by-filters`, the lists of the
  filters and `/api/sent-message`, the contact form. Anyone may call them, from any origin, with no
  session and no cookies.
- **Stripe**: `/api/stripe/webhook`, authenticated by the signature of each event.
- **Session**: `/api/login`, `/api/register`, `/api/user…`, `/api/conversations` and
  `/api/villains/{villain}/review`, for the front end, with the session cookie (the `spa` group).
- **Dashboard**: `/api/dashboard/…`, for a verified account and its own villain.
- **Admin**: `/api/admin/…`, for verified administrators (the `admin` gate).

Every request to the API expects JSON, even without the `Accept` header (`ExpectJson`), and is
answered in the language of the page (`SetLocale`, from `Accept-Language`).

A controller validates the request (in a form request, or with `validate()`), calls an action or
queries the models, and answers with a resource. The resources decide what the API shows and hides:
nothing private reaches the public API.

### Accounts and roles

Roles are capabilities, not exclusive:

- **Every account is a client.** Once its email is verified, it keeps conversations with villains
  and reviews them.
- **An account with a villain** (`users` → `villains`, one each) also runs it from the dashboard.
  The dashboard API always works on the signed-in account's villain (`EnsureUserHasVillain`), so a
  request can never reach someone else's.
- **Administrators** (`users.is_admin`) moderate. The first one is made on the server with
  `php artisan villfind:admin <email>`, the others from the admin area.

The rate limits are named in `backend/app/Providers/RouteServiceProvider.php` (`register`,
`messages`, `payments`) or set on the routes themselves: sign-in, password reset, the contact form,
every action that asks for the password.

### Where the backend's code is

- `backend/app/Http/Controllers/Api/`: one controller per resource, with `Dashboard/` and `Admin/`
  for those areas.
- `backend/app/Http/Requests/`: the form requests, the validation of each form.
- `backend/app/Http/Resources/`: the JSON of each answer.
- `backend/app/Http/Middleware/`: the middleware above, and Laravel's own.
- `backend/app/Actions/`: one class per operation that does more than save a row: registering,
  saving a villain with its files, changing email or password, sending a conversation message,
  opening and recording a Stripe checkout.
- `backend/app/Models/`: the Eloquent models (see "The data").
- `backend/app/Policies/`: who may read a conversation or change a review.
- `backend/app/Media/VillainMedia.php`: how images and CVs are stored (see "Files").
- `backend/app/Notifications/` and `backend/app/Mail/`: the emails, whose Blade views are in
  `backend/resources/views/`.
- `backend/app/Support/FrontendUrl.php`: links to the front end's pages, for the emails.
- `backend/app/Console/Commands/`: `villfind:admin` and `villains:associate-cvs`.
- `backend/lang/`: the Italian texts (see "Languages").
- `backend/database/`: the migrations, the seeders, and `data/` with the sample data (CSV files and
  images).

## The data

- A **villain** belongs to its owner (`User`) and to a **universe**, and has **skills** and
  **services** (many to many). Villains and users are soft deleted: a deleted account hides its
  villain, which keeps its orders, messages and reviews. An administrator can hide a villain too
  (`hidden_by_admin_at`).
- **Messages** come from the public contact form, from visitors who have no account.
- A **conversation** joins a client account and a villain, one per pair; its **conversation
  messages** are written by either side.
- A **review** (table `rating_villain`) gives a villain from 1 to 5 stars (`ratings`) with an
  optional text: one per account and villain. Older reviews written without an account stay, marked
  as anonymous.
- A **view** is recorded the first time in a day that an IP opens a villain's page, for the
  statistics.
- A **sponsorship** is a plan (Premium Flash, Plus, Elite: hours on the home page and a price). The
  orders are in `sponsorship_villain`, with the Stripe payment id and the amount paid; they stay
  when the villain or the plan is gone.

## The pages

The routes are in `frontend/src/router/index.js`, in four areas:

- **Showcase**: `/`, `/advanced-research`, `/villain-details/:slug`, for everyone.
- **Account**: `/account/…`, for guests and signed-in accounts: sign in, register (as a client or
  with a villain), password reset, email confirmation, settings, conversations.
- **Dashboard**: `/dashboard/…`, for verified accounts: the villain, messages, conversations,
  reviews, statistics, sponsorships. Every page but the villain's needs one.
- **Admin**: `/admin/…`, for verified administrators: villains, reviews, sponsorships, accounts.

The `meta` of each route says who may open it (`requiresAuth`, `requiresVerified`,
`requiresVillain`, `requiresAdmin`, `guestOnly`), and one `beforeEach` guard at the bottom of the
file enforces it: a guest goes to the sign-in page and comes back afterwards. These guards only lead
the way; the API checks the same rules on every request.

### Talking to the API

All requests go through a small client on `fetch` (`frontend/src/api/http.js`), which sends JSON (or
`FormData` for files), asks for the page's language and turns any answer outside 2xx into an
`HttpError`. There is one module per area:

- `frontend/src/api/showcase.js`: the public API (villains, search, filters, the contact form), on
  `VITE_BACKEND_URL`, without cookies.
- `frontend/src/api/session.js`: sign-in, registration, the account, with the session cookie and the
  CSRF token.
- `frontend/src/api/reviews.js` and `frontend/src/api/conversations.js`: the account's reviews and
  conversations.
- `frontend/src/api/dashboard.js`: the dashboard of the account's villain.
- `frontend/src/api/admin.js`: the admin area.

A request answered 401 while a protected page is open (the session expired, or ended in another tab)
sends the user to the sign-in page.

The backend's address comes from the environment, never from the code (`frontend/src/config.js`,
`frontend/.env.example`): `VITE_BACKEND_URL` is the Laravel backend, for the public API and the
proxy; `VITE_API_ORIGIN` stays empty unless the API runs on a subdomain.

### Where the front end's code is

- `frontend/src/views/`: the pages, with `account/`, `dashboard/` and `admin/` for those areas.
- `frontend/src/components/`: the pieces of the pages, in folders by area; `layouts/` has the
  navbar, the footer and the sidebar layout.
- `frontend/src/api/`: the client and the modules above.
- `frontend/src/stores/`: the Pinia stores: `auth` (who is signed in, and the account's actions),
  `locale` and `theme`.
- `frontend/src/i18n/`: vue-i18n, the texts in `locales/en.json` and `locales/it.json`, and
  `format.js` (see "Languages").
- `frontend/src/assets/style/`: the Sass. `generals/_theme.scss` holds the colours (see "Themes");
  `_variables.scss` and `_mixins.scss` are available in every component.

Every component uses `<script setup>` (the Composition API).

## Payments

Sponsorships are paid through Stripe Checkout, embedded in the dashboard:

1. `StartSponsorshipCheckout` opens a Checkout Session at the plan's price in the database. The card
   never reaches the server: Stripe's form, loaded by Stripe.js in the dashboard, takes it and runs
   3D Secure when the bank asks.
2. `FulfilSponsorshipCheckout` records the sponsorship once the session is paid. Two paths call it,
   whichever comes first: the webhook (`StripeWebhookController`) and the dashboard, when the
   customer comes back from paying. A payment is recorded once, by its id.

Payments that arrive later (bank debits) are recorded by the webhook when the money does. A paid
session whose plan or villain is gone is logged as critical, to be refunded by hand. Stripe's keys
go in `backend/.env` (see "Pay with Stripe (optional)" in [`SETUP.md`](SETUP.md), and "Payments" in
[`DEPLOYMENT.md`](DEPLOYMENT.md)).

## Files

Images and CVs are stored on the disk named by `MEDIA_DISK` (`public` by default), and the database
keeps only their path. The models build the absolute URLs that the API returns (`image_url`,
`cv_url`). Images are never stored as uploaded: `VillainMedia` decodes them, turns them upright,
scales them down and encodes them again as WebP, which drops their metadata. That needs the `gd` and
`exif` PHP extensions.

## Emails

Emails are queued (`QUEUE_CONNECTION=database`) and sent by a worker: `npm run dev` starts one
locally, production keeps one running (see "Emails" in [`DEPLOYMENT.md`](DEPLOYMENT.md)). Their jobs
are encrypted, since they carry addresses and links. Each account keeps its language
(`users.locale`), and its emails are written in it.

## Languages

The site speaks English and Italian, the API and the emails included.

- **The front end** starts in the browser's language (`detectLocale()` in
  `frontend/src/i18n/index.js`). A choice made from the navbar is kept on the device and, for a
  signed-in account, saved to it, so its emails follow. The texts are in
  `frontend/src/i18n/locales/en.json` and `it.json`, page titles included; dates, numbers and prices
  go through the helpers of `frontend/src/i18n/format.js`, which write them as the language of the
  page does.
- **The backend** writes its texts in English and passes them through `__()`, with the English
  sentence as the key; the Italian goes in `backend/lang/it.json`. Laravel's own messages
  (validation, passwords) are translated in `backend/lang/it/`. The languages it speaks are
  `supported_locales` in `backend/config/app.php`.
- What villains write about themselves, and the names of skills, services, universes and plans, stay
  as they are stored.

The words each language uses, and how to add a language, are in
[`frontend/src/i18n/README.md`](frontend/src/i18n/README.md).

## Themes

Light, dark, or automatic (following the system's `prefers-color-scheme`), chosen from the navbar
and kept on the device. The colours are CSS custom properties in
`frontend/src/assets/style/generals/_theme.scss`, so the theme changes without a reload:

- the **semantic colours** (`--clr-bg`, `--clr-surface`, `--clr-text`, `--clr-heading`,
  `--clr-accent`, …) change with the theme;
- the **brand palette** (`--clr-brand-primary`, `--clr-brand-secondary`, `--clr-brand-tertiary`, the
  golds, the gradients) is the same in both, for fills.

`<html data-theme="light|dark">` forces a theme; without it the system decides. The `theme` store
(`frontend/src/stores/theme.js`) sets the attribute, and an inline script in `frontend/index.html`
applies the choice before the first paint, so a dark page never flashes white.
