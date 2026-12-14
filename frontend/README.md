# Villfind front end

Every page of Villfind, in Vue 3 with Vite: the public showcase, the account pages, the
dashboard where owners run their villain, and the admin area. It talks to the Laravel API in
[`backend/`](../backend/).

How to install and run it: [`docs/SETUP.md`](../docs/SETUP.md). The scripts that run it from
the root of the repository: [`docs/DEV-TOOLS.md`](../docs/DEV-TOOLS.md). On its own, from this
folder:

```powershell
npm run dev          # the Vite server on http://localhost:5174, with the API proxied
npm run build        # the production build, in dist/
npm run test         # the Vitest tests once; npm run test:watch keeps them running
```

## The pages

The routes are in [`src/router/index.js`](src/router/index.js), in four areas:

| Area | Paths | For |
| --- | --- | --- |
| Showcase | `/`, `/advanced-research`, `/villain-details/:slug` | everyone |
| Account | `/account/…`: sign in, register (as a client or with a villain), password reset, email confirmation, settings, conversations | guests and signed-in accounts |
| Dashboard | `/dashboard/…`: villain, messages, conversations, reviews, statistics, sponsorships | verified accounts; every page but the villain's needs one |
| Admin | `/admin/…`: villains, reviews, sponsorships, accounts | verified administrators |

The `meta` of each route says who may open it (`requiresAuth`, `requiresVerified`,
`requiresVillain`, `requiresAdmin`, `guestOnly`), and one `beforeEach` guard at the bottom of
the file enforces it: a guest goes to the login and comes back afterwards. These guards only
lead the way; the API checks the same rules on every request.

## Talking to the API

All requests go through a small client on `fetch` ([`src/api/http.js`](src/api/http.js)),
which sends JSON (or `FormData` for files), asks for the page's language and turns any answer
outside 2xx into an `HttpError`. There is one module per area:

| Module | API | How |
| --- | --- | --- |
| `api/showcase.js` | the public API: villains, search, filters, the contact form | on `VITE_BACKEND_URL`, no cookies |
| `api/session.js` | sign-in, registration, the account | with the session cookie and the CSRF token |
| `api/reviews.js`, `api/conversations.js` | the account's reviews and conversations | session |
| `api/dashboard.js` | the dashboard of the account's villain | session |
| `api/admin.js` | the admin area | session |

The session API is reached on the site's own origin: in development the Vite server forwards
`/api` and `/sanctum` to Laravel (`vite.config.js`), in production a reverse proxy does
([`docs/DEPLOYMENT.md`](../docs/DEPLOYMENT.md)). A request answered 401 while a protected page
is open (the session expired, or ended in another tab) sends the user to the login.

The backend's address comes from the environment, never from the code
([`src/config.js`](src/config.js), [`.env.example`](.env.example)):

- `VITE_BACKEND_URL`: the Laravel backend, for the public API and the proxy;
- `VITE_API_ORIGIN`: empty, unless the API runs on a subdomain.

## Where the code is

| Folder | What it holds |
| --- | --- |
| `src/views/` | the pages, with `account/`, `dashboard/` and `admin/` for those areas |
| `src/components/` | the pieces of the pages, in folders by area; `layouts/` has the navbar, the footer and the sidebar layout |
| `src/api/` | the HTTP client and the modules above |
| `src/stores/` | the Pinia stores: `auth` (who is signed in, and the account actions), `locale`, `theme` |
| `src/i18n/` | vue-i18n, the texts in `locales/en.json` and `it.json`, and `format.js` |
| `src/assets/style/` | the Sass: `generals/_theme.scss` holds the colours, `_variables.scss` and `_mixins.scss` are available in every component |
| `tests/` | the Vitest tests, with the same folders as `src/` |

Every component uses `<script setup>` (Composition API).

## Languages

The site speaks English and Italian. It starts in the browser's language, and a choice made
from the navbar is kept on the device and, for a signed-in account, saved to it, so its emails
follow. No text the user reads is written in a component: each has a key in both
`src/i18n/locales/en.json` and `it.json`, page titles included. Dates, numbers and prices go
through the helpers of `src/i18n/format.js`, which write them as the language of the page does.

## Themes

Light, dark, or automatic (following the system's `prefers-color-scheme`), chosen from the
navbar and kept on the device. The colours are CSS custom properties in
`src/assets/style/generals/_theme.scss`, so the theme changes without a reload, and an inline
script in `index.html` applies the choice before the first paint. Components use the semantic
properties (`--clr-bg`, `--clr-surface`, `--clr-text`, `--clr-heading`, …), never a colour of
their own ([`CONTRIBUTING.md`](../CONTRIBUTING.md#code-conventions)).

## Tests

The tests run in Vitest, in a simulated browser (jsdom); the configuration is in
`vite.config.js`. They cover the HTTP clients, the stores, the route guards, the formatting
helpers, some components (villain card, review form, conversation thread, sponsorship
checkout, statistics chart) and the villain page and admin pages.

- `tests/setup.js` installs vue-i18n in English for every mounted component.
- `tests/fetch.js` replaces `fetch` with a mock that answers in order (`mockFetch`, with
  `jsonResponse`), so no test calls the backend.
