# Villfind

A platform to find and "hire" villains: a Laravel back office for registered villains
and a Vue showcase site for clients.

This monorepo merges two repositories and keeps the full history of both:

- `villfind-back-office` → [`backend/`](backend/)
- `villfind-showcase` → [`frontend/`](frontend/)

`git log -- backend` / `git log -- frontend` show the history of each project.

## Structure

```text
villfind/
├── backend/        Laravel 13 (PHP 8.5): public API + Blade back office (admin, auth, payments)
├── frontend/       Vue 3 + Vite: showcase site that consumes the API
├── docs/           documentation (environment setup, ...)
└── package.json    npm workspaces + scripts to run everything together
```

## Quick start

Requirements: Node 26, PHP 8.5, Composer, MySQL. Step-by-step guide for Windows:
**[docs/SETUP.md](docs/SETUP.md)**.

```powershell
npm install
cd backend; composer install; copy .env.example .env; php artisan key:generate; php artisan storage:link; php artisan migrate --seed; cd ..
npm run db:start   # in a dedicated terminal
npm run dev        # in another terminal
```

| Script | What it does |
| --- | --- |
| `npm run dev` | Laravel (:8000) + back-office Vite (:5173) + showcase Vite (:5174) |
| `npm run dev:api` / `dev:admin` / `dev:web` | each of the three processes on its own |
| `npm run build` | production build of backend and frontend |
| `npm run db:start` | runs MySQL in the foreground |
| `npm run db:fresh` | recreates the database and seeds it again |

Configuration:

- `backend/.env` (from `.env.example`): database, Braintree, mail, `FRONTEND_URL` (where the
  backend home page redirects). The checkout page needs
  Braintree sandbox keys, otherwise it fails with a configuration error.

Tests: `php artisan test` (from `backend/`) uses a separate `villfind_testing` database,
which must exist: `mysql -u root -e "CREATE DATABASE villfind_testing"`.
- `frontend/.env.local` (from `.env.example`): `VITE_BACKEND_URL`, the backend URL.

Test data: the seeders create one user per villain (`test1@test` / `test1`, …,
`test49@test` / `test49`). Villain images live in `backend/database/data/images/` and
the seeder copies them to the public storage.

## Modernization roadmap

Target architecture: **API-only `backend/`** (Laravel + Sanctum) and **the whole front end
in `frontend/`** (public showcase + admin area in Vue). The migration is gradual: Blade
views keep working until their Vue counterpart is ready.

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
     `config/services.php`), Drop-in UI 1.48.
   - ✅ Test suite green (28 tests): Breeze tests adapted to the custom registration,
     redirects and soft-deleted users; fixed the bugs they exposed (profile email could
     not be updated, verify-email page crashed, top bar crashed for users without a
     villain, debug `var_dump` in villain creation); checkout covered with a fake gateway.
4. **Single front end**: SPA authentication with Sanctum, admin area migrated from Blade
   to Vue in `frontend/`, shared assets (logos, SCSS) in one place.
5. **Quality**: `<script setup>` / Composition API, Pinia, tests (Pest, Vitest), linting
   (Pint, ESLint, Prettier), CI with GitHub Actions.

Known issues (inherited from the original projects):

- **Security:** `GET /admin/sponsorship/purchase/{sponsorship}` grants a sponsorship
  without checking that a payment happened: any logged-in villain can open the URL and
  get it for free. The purchase must be recorded in `PaymentController::checkout` after a
  successful Braintree transaction, never through a public route.

- Villain images are stored inconsistently (absolute URL from the admin upload, relative
  path from the seeder) and some endpoints apply `asset()` again. The frontend now handles
  both (`$asset()`), but storage should be normalized: save only the disk path and build
  the URL with an accessor.
- `GET /api/villains-rating` points to a method that does not exist (500); the frontend
  does not use it.
- `GET /api/villain/{slug}` with an unknown slug returns 200 with `success: false` and the
  detail page spins forever: it needs a 404 and a "not found" page.
- Sass deprecation warnings (`@import`, `darken()`/`lighten()`) in both projects.
