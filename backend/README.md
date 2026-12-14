# Villfind backend

The Laravel 13 application behind Villfind (PHP 8.5, MySQL). It serves only a JSON API under
`/api`, sends the emails and records the payments. Every page belongs to the front end
([`frontend/`](../frontend/)): the backend's home page redirects there, and Blade renders only
the emails.

How to install and run it: [`docs/SETUP.md`](../docs/SETUP.md). The scripts that run it from
the root of the repository: [`docs/DEV-TOOLS.md`](../docs/DEV-TOOLS.md).

## The API

Every route is in [`routes/api.php`](routes/api.php), grouped by who may call it:

| Area | Routes | Who | How it is authenticated |
| --- | --- | --- | --- |
| Public | `/api/villains`, `/api/villain/{slug}`, `/api/list-by-filters`, the lists of the filters, `/api/sent-message` | anyone, from any origin | not at all: no session, no cookies |
| Stripe | `/api/stripe/webhook` | Stripe | the signature of each event |
| Session | `/api/login`, `/api/register`, `/api/user…`, `/api/conversations`, `/api/villains/{villain}/review` | the front end | the Laravel session cookie (the `spa` group) |
| Dashboard | `/api/dashboard/…` | a verified account, for its own villain | session |
| Admin | `/api/admin/…` | verified administrators (the `admin` gate) | session |

Every request to the API expects JSON, even without the `Accept` header (`ExpectJson`), and is
answered in the language of the page (`SetLocale`, from `Accept-Language`).

### Accounts and sign-in

The front end signs in with a session cookie through Sanctum, never with a token. The `spa`
middleware group (`app/Http/Kernel.php`) answers only the front end: Sanctum starts a session
for requests from its origin (the stateful domains, derived from `APP_URL` and `FRONTEND_URL`),
and `RequireFrontendSession` refuses the others with a 403. Requests that change something
carry the `XSRF-TOKEN` cookie that `/sanctum/csrf-cookie` hands out, against CSRF. Browsers send
the session cookie only to the same site, which is why the front end reaches the API through a
proxy, in development and in production ([`docs/DEPLOYMENT.md`](../docs/DEPLOYMENT.md)).

Roles are capabilities, not exclusive:

- **every account is a client**: once its email is verified, it keeps conversations with
  villains and reviews them;
- **an account with a villain** (`users` → `villains`, one each) also runs it from the
  dashboard. The dashboard API always works on the signed-in account's villain
  (`EnsureUserHasVillain`), so a request can never reach someone else's;
- **administrators** (`users.is_admin`) moderate. The first one is made on the server with
  `php artisan villfind:admin <email>`, the others from the admin area.

The rate limits are named in `app/Providers/RouteServiceProvider.php` (`register`, `messages`,
`payments`) or set on the routes themselves: login, password reset, contact form, every action
that asks for the password.

## Where the code is

| Folder | What it holds |
| --- | --- |
| `app/Http/Controllers/Api/` | one controller per resource, with `Dashboard/` and `Admin/` for those areas. They validate, call an action or query the models, and answer with a resource |
| `app/Http/Requests/` | form requests: the validation of each form |
| `app/Http/Resources/` | the JSON of each answer, and so what the API shows and hides |
| `app/Http/Middleware/` | the middleware above, and Laravel's own |
| `app/Actions/` | one class per operation that does more than save a row: registering, saving a villain with its files, changing email or password, sending a conversation message, opening and recording a Stripe checkout |
| `app/Models/` | the Eloquent models (see below) |
| `app/Policies/` | who may read a conversation or change a review |
| `app/Media/VillainMedia.php` | how images and CVs are stored |
| `app/Notifications/`, `app/Mail/` | the emails; their Blade views are in `resources/views/` |
| `app/Support/FrontendUrl.php` | links to the front end's pages, for the emails |
| `app/Console/Commands/` | `villfind:admin` and `villains:associate-cvs` |
| `lang/` | the Italian texts: `it.json` for the API's own messages, `it/` for Laravel's |
| `database/` | migrations, seeders, and `data/` with the sample data (CSV files and images) |
| `tests/` | the Pest tests |

What a class does, and why, is in its comment.

## The data

- A **villain** belongs to its owner (`User`) and to a **universe**, and has **skills** and
  **services** (many to many). Villains and users are soft deleted: a deleted account hides
  its villain, which keeps its orders, messages and reviews. An administrator can hide a
  villain too (`hidden_by_admin_at`).
- **Messages** come from the public contact form, from visitors who have no account.
- A **conversation** joins a client account and a villain, one per pair; its
  **conversation messages** are written by either side.
- A **review** (table `rating_villain`) gives a villain from 1 to 5 stars (`ratings`) with an
  optional text: one per account and villain. Older reviews written without an account stay,
  marked as anonymous.
- A **view** is recorded the first time in a day that an IP opens a villain's page, for the
  statistics.
- A **sponsorship** is a plan (Premium Flash, Plus, Elite: hours on the home page and a price).
  The orders are in `sponsorship_villain`, with the Stripe payment id and the amount paid; they
  stay when the villain or the plan is gone.

## Payments

Sponsorships are paid through Stripe Checkout, embedded in the dashboard:

1. `StartSponsorshipCheckout` opens a Checkout Session at the plan's price in the database. The
   card never reaches the server: Stripe's form takes it and runs 3D Secure when the bank asks.
2. `FulfilSponsorshipCheckout` records the sponsorship once the session is paid. Two paths call
   it, whichever comes first: the webhook (`StripeWebhookController`) and the dashboard, when
   the customer comes back from paying. A payment is recorded once, by its id.

Payments that arrive later (bank debits) are recorded by the webhook when the money does. A
paid session whose plan or villain is gone is logged as critical, to be refunded by hand.
Stripe's keys go in `.env` ([`docs/SETUP.md`](../docs/SETUP.md#pay-with-stripe-optional)).

## Files

Images and CVs are stored on the disk named by `MEDIA_DISK` (`public` by default), and the
database keeps only their path. The models build the absolute URLs that the API returns
(`image_url`, `cv_url`). Images are never stored as uploaded: `VillainMedia` decodes them,
turns them upright, scales them down and encodes them again as WebP, which drops their
metadata. That needs the `gd` and `exif` PHP extensions.

## Emails

Emails are queued (`QUEUE_CONNECTION=database`) and sent by a worker: `npm run dev` starts one
locally, production keeps one running ([`docs/DEPLOYMENT.md`](../docs/DEPLOYMENT.md#emails)).
Their jobs are encrypted, since they carry addresses and links. Each account keeps its language
(`users.locale`), and its emails are written in it.

## Languages

Texts are written in English and passed through `__()`, with the English sentence as the key;
the Italian goes in `lang/it.json`. Laravel's own messages (validation, passwords) are
translated in `lang/it/`. A test fails when a sentence of the API or of the emails has no
Italian line. What villains write about themselves, and the names of skills, services,
universes and plans, stay as they are stored.

## Tests

The tests are written in [Pest](https://pestphp.com) and are in `tests/Feature/`, mostly
`tests/Feature/Api/`, one file per area. `tests/Pest.php` binds them to the application, to
`RefreshDatabase` and to the shared helpers (`CreatesVillains`, and `DashboardRequests` for
the dashboard).

They run on their own database, `villfind_testing` (see `phpunit.xml`), which must exist
([`docs/SETUP.md`](../docs/SETUP.md)). Stripe is never called: its Checkout Sessions service is
bound in the container (`AppServiceProvider`), the tests replace it with a mock, and they sign
the webhook's events with a test secret.

```powershell
npm run test:api                        # from the root, the same as php artisan test here
php artisan test --filter=Conversations # only the tests whose name matches
```

Every change that touches authorization or payments comes with a test
([`CONTRIBUTING.md`](../CONTRIBUTING.md)).
