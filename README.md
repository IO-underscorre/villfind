# Villfind

Piattaforma per trovare e "ingaggiare" villain: un back-office Laravel per i villain
registrati e un sito vetrina in Vue per i clienti.

Monorepo nato dall'unione di due repository, con la storia di entrambi conservata:

- `villfind-back-office` → [`backend/`](backend/)
- `villfind-showcase` → [`frontend/`](frontend/)

`git log -- backend` / `git log -- frontend` mostrano la storia di ciascun progetto.

## Struttura

```text
villfind/
├── backend/        Laravel 10 (PHP): API pubblica + back-office Blade (admin, auth, pagamenti)
├── frontend/       Vue 3 + Vite: sito vetrina che consuma l'API
├── docs/           documentazione (setup dell'ambiente, ...)
└── package.json    npm workspaces + script per avviare tutto insieme
```

## Avvio rapido

Prerequisiti: Node 26, PHP 8.3, Composer, MySQL. Guida passo passo per Windows:
**[docs/SETUP.md](docs/SETUP.md)**.

```powershell
npm install
cd backend; composer install; copy .env.example .env; php artisan key:generate; php artisan storage:link; php artisan migrate --seed; cd ..
npm run db:start   # in un terminale dedicato
npm run dev        # in un altro terminale
```

| Script | Cosa fa |
| --- | --- |
| `npm run dev` | Laravel (:8000) + Vite back-office (:5173) + Vite vetrina (:5174) |
| `npm run dev:api` / `dev:admin` / `dev:web` | i tre processi singolarmente |
| `npm run build` | build di produzione di backend e frontend |
| `npm run db:start` | avvia MySQL in primo piano |
| `npm run db:fresh` | ricrea il database e lo ripopola con i seeder |

Configurazione:

- `backend/.env` (da `.env.example`): database, Braintree, mail.
- `frontend/.env.local` (da `.env.example`): `VITE_BACKEND_URL`, l'URL del backend.

Dati di prova: i seeder creano un utente per ogni villain (`test1@test` / `test1`, …,
`test49@test` / `test49`). Le immagini dei villain stanno in
`backend/database/data/images/` e il seeder le copia nello storage pubblico.

## Roadmap di ammodernamento

Architettura di arrivo: **`backend/` solo API** (Laravel + Sanctum) e **tutto il front-end
in `frontend/`** (vetrina pubblica + area admin in Vue). Il passaggio è graduale: le viste
Blade restano funzionanti finché la loro controparte in Vue non è pronta.

1. **Monorepo** ✅ storie unite, npm workspaces, Vite 8, URL del backend configurabile.
2. **Ambiente locale** ✅ PHP 8.3, Composer, MySQL 9.7; migrazioni e seeder, vetrina e
   admin verificati nel browser.
3. **Backend aggiornato**: Laravel 10 → 11 → 12 → 13 (un passo per commit), PHP 8.5,
   rimozione di `pacificdev/laravel_9_preset`, aggiornamento di Sanctum/Breeze/Braintree.
4. **Front-end unico**: autenticazione SPA con Sanctum, area admin migrata da Blade a Vue
   in `frontend/`, asset condivisi (loghi, SCSS) in un solo posto.
5. **Qualità**: `<script setup>` / Composition API, Pinia, test (Pest, Vitest), lint
   (Pint, ESLint, Prettier), CI con GitHub Actions.

Problemi noti (già presenti prima del monorepo):

- Le immagini dei villain sono salvate in modi diversi (URL assoluto dall'upload in admin,
  path relativo dal seeder) e alcuni endpoint ci riapplicano `asset()`. Il frontend ora
  gestisce entrambi i casi (`$asset()`), ma va normalizzato: salvare solo il path sul
  disco e generare l'URL con un accessor.
- `GET /api/villains-rating` punta a un metodo inesistente (500); il frontend non la usa.
- `GET /api/villain/{slug}` con uno slug inesistente risponde 200 con `success: false`
  e la pagina di dettaglio resta sul loader: servono un 404 e una pagina "non trovato".
- Avvisi di deprecazione Sass (`@import`, `darken()`/`lighten()`) in entrambi i progetti.
