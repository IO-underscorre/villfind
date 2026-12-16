# Deployment

How to put Villfind online. The SPA (`frontend/`) logs in with a Laravel session cookie (Sanctum),
so the browser must treat the SPA and the API as the **same site** (see "Sign-in and the session" in
[`ARCHITECTURE.md`](ARCHITECTURE.md)). Two layouts do that; pick one and set the variables of its
section.

|                  | Same domain                                                    | Subdomains                                                                   |
| ---------------- | -------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| URLs             | `https://villfind.example` for everything                      | SPA on `https://villfind.example`, Laravel on `https://api.villfind.example` |
| Routing          | a reverse proxy sends the API paths to Laravel                 | DNS: one host each                                                           |
| CORS             | not needed by the SPA; the public API stays open to any origin | credentials allowed for the SPA origin only                                  |
| Recommended when | one server, or a proxy in front of everything                  | the SPA is served by a CDN or static hosting                                 |

Development uses the same-domain layout: the Vite server of the showcase forwards `/api` and
`/sanctum` to Laravel (see [SETUP.md](SETUP.md#6-first-run)).

Two domains that are different sites (`villfind.example` and `villfind-api.example`) are not
supported: Sanctum sends the session cookie with `SameSite=Lax`, which browsers do not send to
another site.

## Same domain

The reverse proxy serves the built SPA and passes the Laravel paths to PHP. With nginx and PHP-FPM:

```nginx
server {
    listen 443 ssl;
    server_name villfind.example;

    # The built SPA (npm run build -w frontend)
    root /srv/villfind/frontend/dist;
    index index.html;

    # Laravel: API and Sanctum, then its files (uploads, email logo)
    location ~ ^/(api|sanctum)(/|$) {
        root /srv/villfind/backend/public;
        try_files $uri /index.php?$query_string;
    }
    location ~ ^/(storage|images)/ {
        root /srv/villfind/backend/public;
    }
    location = /index.php {
        root /srv/villfind/backend/public;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
    }

    # Every other path is a page of the SPA
    location / {
        try_files $uri /index.html;
    }
}
```

`backend/.env`:

```dotenv
APP_URL=https://villfind.example
FRONTEND_URL=https://villfind.example
SESSION_DOMAIN=
SESSION_SECURE_COOKIE=true
CORS_SUPPORTS_CREDENTIALS=false
# Only if another proxy or load balancer sits in front of nginx: its IPs, or *
TRUSTED_PROXIES=
```

## Subdomains

`backend/.env` on `api.villfind.example`:

```dotenv
APP_URL=https://api.villfind.example
FRONTEND_URL=https://villfind.example
# The leading dot shares the session cookie with every subdomain
SESSION_DOMAIN=.villfind.example
SESSION_SECURE_COOKIE=true
CORS_SUPPORTS_CREDENTIALS=true
TRUSTED_PROXIES=
```

With `CORS_SUPPORTS_CREDENTIALS=true` browsers may call the API only from `FRONTEND_URL`, the public
endpoints included. Allowing credentials for every origin would let any website act as the logged-in
user, so the configuration never combines them with `*`.

## Common to both

Front end build (`frontend/.env.production` or the build environment):

```dotenv
# Same domain
VITE_BACKEND_URL=https://villfind.example
VITE_API_ORIGIN=

# Subdomains: the session API is called on the API host, with its cookies
VITE_BACKEND_URL=https://api.villfind.example
VITE_API_ORIGIN=https://api.villfind.example
```

Backend:

- `APP_ENV=production` and `APP_DEBUG=false`. In production, passwords that appear in known data
  breaches are refused (Have I Been Pwned, through k-anonymity: only the first characters of the
  password's hash leave the server).
- `TRUSTED_PROXIES`: behind a load balancer or a proxy on another machine, list its IPs (or `*` if
  it is the only way in). Otherwise every visitor has the proxy's IP, and the rate limits on login,
  registration and the public forms become one counter shared by all.
- PHP needs the `gd` (with WebP support) and `exif` extensions: uploaded images are re-encoded
  before they are stored.
- `MEDIA_DISK`: where images and CVs go, the `public` disk by default (served through
  `storage:link`). Any disk that serves files publicly works, `s3` included; the database keeps only
  paths, so switching disk means copying the files, not editing records.
- After each deploy:

  ```bash
  composer install --no-dev --optimize-autoloader
  php artisan migrate --force
  php artisan config:cache && php artisan route:cache && php artisan view:cache
  php artisan storage:link
  php artisan queue:restart
  ```

### Emails

Verification, password reset, contact and conversation emails are queued
(`QUEUE_CONNECTION=database`). Keep a worker running with a process manager (systemd, Supervisor):

```bash
php artisan queue:work --tries=3 --max-time=3600
```

`php artisan queue:failed` lists the emails that failed three times; `queue:retry all` sends them
again.

To deliver them, choose a provider (SMTP, Amazon SES, Postmark, Resend, Mailgun…) and set
`MAIL_MAILER`, its credentials and `MAIL_FROM_ADDRESS` on the domain. On the domain's DNS publish
the SPF and DKIM records the provider gives, and a DMARC policy: without them most inboxes mark the
emails as spam. Some providers need their Symfony mailer package
(`composer require symfony/postmark-mailer`, …), as the Laravel mail documentation says.

### Payments

Sponsorships are paid through Stripe Checkout. Set the live keys of the Stripe account
(<https://dashboard.stripe.com/apikeys>) and the currency of the prices:

```dotenv
STRIPE_KEY=pk_live_...
STRIPE_SECRET=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...
STRIPE_CURRENCY=eur
```

In the Stripe dashboard, under Developers → Webhooks, add an endpoint on
`https://<API host>/api/stripe/webhook` (the site's own host in the same-domain layout) with the
events `checkout.session.completed` and `checkout.session.async_payment_succeeded`, and copy its
signing secret into `STRIPE_WEBHOOK_SECRET`. The webhook records the payments whose customer did not
come back to the dashboard, and the ones that arrive later (bank debits). A paid sponsorship that
cannot be recorded (its plan or villain gone) is logged as critical: refund it from the Stripe
dashboard.

### Administrators

Administrators moderate villains and reviews and follow sponsorships from `/admin`. Make the first
one on the server, from an account that already exists and has confirmed its address:

```bash
php artisan villfind:admin owner@example.com
```

The others are made from the admin area. `--revoke` takes the role away, for when no administrator
is left to do it from there.

## Checklist

- [ ] HTTPS on every host, `SESSION_SECURE_COOKIE=true`
- [ ] `APP_URL` and `FRONTEND_URL` match the public URLs
- [ ] `SESSION_DOMAIN` and `CORS_SUPPORTS_CREDENTIALS` match the chosen layout
- [ ] `TRUSTED_PROXIES` set if a proxy is in front of Laravel
- [ ] Queue worker running, mail provider and DNS records in place
- [ ] Stripe live keys set and the webhook endpoint added, with its secret
- [ ] First administrator made with `php artisan villfind:admin`
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, caches rebuilt

## When something goes wrong

- **A change to `backend/.env` does nothing.** The configuration is cached: run
  `php artisan config:cache` again after every change, and `php artisan queue:restart` so the worker
  reads it too.
- **Sign-in answers 403, "This endpoint only accepts requests from the Villfind front end."**
  Sanctum did not start a session, because the request did not come from a stateful domain:
  `FRONTEND_URL` (and `APP_URL`) must be the public URLs, with the port if there is one, or
  `SANCTUM_STATEFUL_DOMAINS` must list the site's host.
- **Sign-in answers 419, "CSRF token mismatch."** The browser did not send back the `XSRF-TOKEN`
  cookie: on subdomains, `SESSION_DOMAIN` needs the leading dot and `VITE_API_ORIGIN` the API's
  address; with `SESSION_SECURE_COOKIE=true`, every host needs HTTPS.
- **Signed in, then signed out at the next page.** The session cookie is not shared: the same causes
  as the 419, or two domains that are different sites (see the top of this guide).
- **The webhook answers 503.** `STRIPE_WEBHOOK_SECRET` is not set: Stripe retries for three days, so
  setting it is enough.
- **The webhook answers 400.** The signature does not match: the secret is another endpoint's (test
  mode instead of live, or the Stripe CLI's).
- **Emails never arrive.** No worker is running, so they wait in the `jobs` table; or they failed
  three times, and `php artisan queue:failed` says why.
- **Every visitor hits the rate limits together.** Laravel sees the proxy's IP for all of them: set
  `TRUSTED_PROXIES`.
- **Uploading an image fails with a server error.** PHP lacks `gd` with WebP support, or `exif`:
  `php -m` lists the extensions.
