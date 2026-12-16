# Villfind

**Hire a villain from your favourite universe to do your dirty work.**

Villfind is a marketplace of villains from fictional universes. Frieza, Lord Voldemort, Albert
Wesker, Darth Vader and 45 more, from 15 universes, offer their skills (dark magic, mind control,
regeneration…) and their services (revenge on commission, monsters made to order, espionage, dirty
work). Clients search them by universe, skill, service, rating and number of reviews, write to them
to arrange the job, and review them afterwards. Each villain's owner runs the profile from a
dashboard and pays to have it featured on the home page.

This repository is a heavy rework of a project built in a team at a coding bootcamp. The
[story](#where-it-comes-from) and [what changed since](#what-changed) come first; to run it, jump to
[Getting started](#getting-started).

## Where it comes from

Villfind was the final project of the Full Stack Web Development course at
[Boolean](https://boolean.careers), an Italian online coding school whose bootcamp takes six months,
full time, from HTML and JavaScript to Vue, PHP and Laravel. It ends with a project built in a team.
Boolean gave the brief and the features to build: profiles with their specialities, an advanced
search, messages, reviews, statistics and paid sponsorships. The team chose the theme: villains for
hire.

The team built it in three weeks, from 14 October to 3 November 2024, in two repositories: a Laravel
back office where the villains' owners ran their profile, and a Vue showcase where clients found
them.

The team:

- Enxhi Hoxhaj, [@EnxhiHoxhaj](https://github.com/EnxhiHoxhaj)
- Francesco Sommella, [@Francescosommellaa](https://github.com/Francescosommellaa)
- Jacopo Scorretti, [@IO-underscorre](https://github.com/IO-underscorre)
- Riccardo Macchi, [@RiccardoMacchi](https://github.com/RiccardoMacchi)
- Simona Martinucci, [@SimonaMartinucci](https://github.com/SimonaMartinucci)

In December 2026 Jacopo brought the two repositories together and started reworking the project. The
history of both is kept: `git log -- backend` and `git log -- frontend` go back to the first commits
of the team.

## What changed

The idea is the same; almost everything around it has been rebuilt.

|                      | The bootcamp project (2024)                                                          | Today                                                                                                                                                   |
| -------------------- | ------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Repositories         | two: the back office and the showcase                                                | one, with both histories                                                                                                                                |
| Backend              | Laravel 10 on PHP 8.1, with a Blade back office on Bootstrap                         | Laravel 13 on PHP 8.5, serving only a JSON API                                                                                                          |
| Front end            | the public showcase in Vue 3 (Options API, axios, Vite 5)                            | the whole site in Vue 3: showcase, account, dashboard and admin area (Composition API, Pinia, a small fetch client, Vite 8)                             |
| Accounts             | villains' owners only, signed in to the back office                                  | clients, villains' owners and administrators, signed in to the SPA with a session cookie (Sanctum); email verification, email change, a password policy |
| Talking to a villain | an anonymous contact form                                                            | conversations between an account and a villain, with an email for each message; visitors still have the contact form                                    |
| Reviews              | written by anyone, with no account and no limit                                      | one per verified account and villain, which its author can change                                                                                       |
| Payments             | Braintree's Drop-in                                                                  | Stripe Checkout embedded in the dashboard, with 3D Secure and a webhook                                                                                 |
| Moderation           | none                                                                                 | an admin area: hide villains, remove reviews, follow the sponsorships, appoint administrators                                                           |
| Uploads              | images stored as uploaded                                                            | images re-encoded as WebP without their metadata, on a configurable disk                                                                                |
| Languages and themes | one language, texts written in the components                                        | English and Italian, for the site and the emails; light, dark and automatic themes                                                                      |
| Security             | sponsorships could be recorded without paying; any owner could edit others' villains | payments recorded only once Stripe confirms them, ownership checked and tested, rate limits, nothing private in the public API                          |
| Quality              | no tests of its own, no CI                                                           | tests for the API (Pest) and the front end (Vitest), formatting and linting, CI on every push, Dependabot                                               |

The rework went in this order, each step in small commits:

1. **One repository**: both histories merged, npm workspaces, the backend URL configurable.
2. **Up to date**: Laravel 10 → 12 → 13 and PHP 8.5 (Laravel 11 skipped: out of security support),
   Vite 8, the broken scaffold tests repaired.
3. **Secure**: payments, ownership and privacy fixed, each with its tests.
4. **Checked**: Pint, Prettier and ESLint, CI on every push, Dependabot.
5. **One front end**: SPA sign-in, account pages and dashboard in Vue; then the Blade back office
   and Bootstrap removed, leaving the backend an API.
6. **Tested**: the whole front end on `<script setup>`, front-end tests in Vitest, the backend tests
   moved to Pest.
7. **Themes**: light, dark and automatic.
8. **Stripe** instead of Braintree.
9. **Roles**: client accounts, reviews tied to accounts, conversations, the admin area.
10. **Languages**: English and Italian, emails included.
11. **Tooling**: `npm run dev` and `npm run check`, which start the stack and run every check with
    one command.

`git log` tells each step in detail.

## What it does

**Visitors** browse the home page, with the sponsored villains first, and the advanced search
(universe, skill, service, minimum rating, number of reviews). Each villain has a page with its
universe, skills, services, CV and reviews. A visitor can send a villain a one-off message through
its contact form.

**Every account is a client.** Once its address is confirmed it keeps conversations with villains
(in `/account/conversations`, with an email at each new message), reviews each villain once and
changes its name, email, password and language from the settings.

**An account that owns a villain** also runs it from `/dashboard`:

- the profile, with image, CV, universe, skills, services and a public contact email;
- the messages from visitors and the conversations with clients;
- the reviews, with their average and distribution;
- monthly statistics of views, messages and reviews;
- the sponsorships: 24, 72 or 144 hours on the home page, paid through Stripe.

**Administrators** moderate from `/admin`: they hide and restore villains, remove reviews, follow
the sponsorship orders and what they earned, and grant or revoke the role.

The site speaks English and Italian, starting from the browser's language, and has light, dark and
automatic themes.

## How it is built

```text
villfind/
├── backend/        Laravel 13 (PHP 8.5): the JSON API, the emails, the queue
├── frontend/       Vue 3 + Vite: every page of the site
├── scripts/        npm run dev and npm run check
├── tests/          the test of the documents
├── .github/        CI, Dependabot, pull request template
└── package.json    npm workspaces and the scripts for the whole project
```

- **Backend**: Laravel 13, Sanctum (session cookie for the SPA), MySQL, a database queue for the
  emails, Stripe, Intervention Image. Tests in Pest.
- **Front end**: Vue 3 with `<script setup>`, Vue Router, Pinia, vue-i18n, Sass, Stripe.js, and its
  own fetch client. Tests in Vitest.

How the two fit together, part by part, is in [`ARCHITECTURE.md`](ARCHITECTURE.md).

## Getting started

Needed: Node 26, PHP 8.5, Composer and MySQL 9.7. The step-by-step guide for Windows, with
configuration and sample data, is [`SETUP.md`](SETUP.md).

```powershell
npm install
cd backend; composer install; copy .env.example .env; php artisan key:generate; php artisan storage:link; cd ..
npm run dev        # site, API, queue worker and MySQL, with a status row each
# the first time, from another terminal (it asks to create the database: answer yes):
php backend/artisan migrate --seed
```

Open <http://localhost:5174> and sign in as `test1@test` / `test1` (up to `test49`): each sample
account owns a villain. `npm run check` runs every check CI runs.

## Documentation

| File                                                         | What it holds                                                                          |
| ------------------------------------------------------------ | -------------------------------------------------------------------------------------- |
| [`SETUP.md`](SETUP.md)                                       | installing the tools on Windows, configuring the project and running it the first time |
| [`DEV-TOOLS.md`](DEV-TOOLS.md)                               | the scripts of every day, and what `npm run dev` and `npm run check` show              |
| [`ARCHITECTURE.md`](ARCHITECTURE.md)                         | how the backend and the front end are built, part by part, and why                     |
| [`TESTING.md`](TESTING.md)                                   | the checks and the tests: what each catches, how to run, write and fix them            |
| [`DEPLOYMENT.md`](DEPLOYMENT.md)                             | putting it online: layouts, environment, queue, mail, payments                         |
| [`CONTRIBUTING.md`](CONTRIBUTING.md)                         | the rules every change follows, and where each kind of text goes                       |
| [`AGENTS.md`](AGENTS.md)                                     | what AI agents do on top of those rules                                                |
| [`backend/README.md`](backend/README.md)                     | the backend's folder: what it is, its commands                                         |
| [`frontend/README.md`](frontend/README.md)                   | the front end's folder: what it is, its commands                                       |
| [`frontend/src/i18n/README.md`](frontend/src/i18n/README.md) | the glossary of the translations, and how to add a language                            |

## Known issues

- Hidden villains and deleted accounts are kept indefinitely. A retention rule (for example, purge
  personal data after N months while keeping orders) is still to define.
- Reviews need a verified account, but one person can still open several accounts to review the same
  villain. The anonymous reviews written before accounts cannot be checked.
- The seeded passwords (`test1`, …) do not follow the password policy. They still work, since the
  policy applies only when a password is chosen.
- The account and dashboard pages have no component tests yet, apart from the sponsorship checkout:
  Vitest covers the clients, the auth store and the route guards they rely on.

## A note on the characters

Villfind is a non-commercial learning project. The villains, their images and their universes belong
to their owners; they are here only as sample data.
