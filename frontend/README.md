# Villfind front end

Every page of Villfind, in Vue 3 with Vite: the public showcase, the account pages, the dashboard
where owners run their villain, and the admin area. It talks to the Laravel API in
[`backend/`](../backend/).

How it is built (the pages, the API clients, languages and themes) is in
[`ARCHITECTURE.md`](../ARCHITECTURE.md), its tests in [`TESTING.md`](../TESTING.md). How to install
and run it is in [`SETUP.md`](../SETUP.md); the scripts that run it from the root of the repository,
in [`DEV-TOOLS.md`](../DEV-TOOLS.md).

From this folder:

```powershell
npm run dev          # the Vite server on http://localhost:5174, with the API proxied
npm run build        # the production build, in dist/
npm run test         # the Vitest tests once; npm run test:watch keeps them running
```
