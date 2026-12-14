/**
 * Base URL of the Laravel backend, without a trailing slash. Set it in
 * frontend/.env.local (see .env.example), e.g. VITE_BACKEND_URL=http://127.0.0.1:8000
 */
export const backendUrl = (import.meta.env.VITE_BACKEND_URL ?? 'http://127.0.0.1:8000').replace(
  /\/+$/,
  '',
);

/** The public API, which answers any origin without cookies. */
export const apiUrl = `${backendUrl}/api`;

/**
 * Origin of the session API (login, account): empty for the SPA's own origin,
 * behind the Vite proxy or a reverse proxy; the API subdomain otherwise.
 */
export const apiOrigin = (import.meta.env.VITE_API_ORIGIN ?? '').replace(/\/+$/, '');
