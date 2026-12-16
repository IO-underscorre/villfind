# Villfind backend

The Laravel 13 application behind Villfind (PHP 8.5, MySQL): the JSON API under `/api`, the emails
and the payments. Every page belongs to the front end, in [`frontend/`](../frontend/).

How it is built (the API, accounts, data, payments, files, emails, languages) is in
[`ARCHITECTURE.md`](../ARCHITECTURE.md), its tests in [`TESTING.md`](../TESTING.md). How to install
and run it is in [`SETUP.md`](../SETUP.md); the scripts that run it from the root of the repository,
in [`DEV-TOOLS.md`](../DEV-TOOLS.md).

From this folder:

```powershell
php artisan serve                        # the API on http://127.0.0.1:8000
php artisan queue:listen                 # the worker that sends the emails
php artisan test                         # the Pest tests, on the villfind_testing database
php artisan villfind:admin <email>       # make an account an administrator
```
