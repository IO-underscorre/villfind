// Base URL of the Laravel backend. Override it in frontend/.env.local
// (see .env.example), e.g. VITE_BACKEND_URL=http://127.0.0.1:8000
export const backendUrl = (import.meta.env.VITE_BACKEND_URL ?? 'http://127.0.0.1:8000').replace(
  /\/+$/,
  '',
);

export const apiUrl = `${backendUrl}/api/`;

// Origin of the session API (login, account): empty for the SPA's own origin,
// behind the Vite proxy or a reverse proxy; the API subdomain otherwise.
export const apiOrigin = (import.meta.env.VITE_API_ORIGIN ?? '').replace(/\/+$/, '');

// Turn a path returned by the API into a usable URL. The API returns both
// absolute URLs and paths relative to the backend (e.g. /storage/...).
export const backendAsset = (path) => {
  if (!path) return path;
  if (/^https?:\/\//i.test(path)) return path;
  return `${backendUrl}/${String(path).replace(/^\/+/, '')}`;
};
