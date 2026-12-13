import { createHttpClient } from '@/api/http';
import { apiOrigin } from '@/config';

// Cookies and the XSRF token go with every request, also to the API subdomain
const client = createHttpClient({ baseUrl: apiOrigin, withSession: true });

/**
 * Start a session and get the XSRF-TOKEN cookie, before the first request
 * that changes state (login, registration, password reset...).
 */
export const ensureCsrfCookie = () => client.get('/sanctum/csrf-cookie');

let unauthenticatedHandler = () => {};

/**
 * What to do when the API answers 401: the session ended (logout elsewhere,
 * expiry, password changed on another device). Set by the auth store.
 */
export const onUnauthenticated = (handler) => {
  unauthenticatedHandler = handler;
};

async function request(method, url, options, csrfRetried = false) {
  try {
    return await client.request(method, url, options);
  } catch (error) {
    const status = error.response?.status;

    // 419: the CSRF token expired with the session. Get a new one and retry once.
    if (status === 419 && !csrfRetried) {
      await ensureCsrfCookie();
      return request(method, url, options, true);
    }

    if (status === 401) unauthenticatedHandler();

    throw error;
  }
}

/**
 * HTTP client of the session API: Laravel Sanctum with a session cookie, no
 * tokens. Used for login, registration, the account and the dashboard. The
 * public showcase endpoints use `showcaseApi` from @/api/showcase.
 */
export const sessionApi = {
  get: (url, options) => request('GET', url, options),
  post: (url, body, options) => request('POST', url, { ...options, body }),
  put: (url, body, options) => request('PUT', url, { ...options, body }),
  delete: (url, body, options) => request('DELETE', url, { ...options, body }),
};

/**
 * The validation errors of a 422 answer, by field: { email: ['...'] }.
 */
export const validationErrors = (error) =>
  error.response?.status === 422 ? (error.response.data.errors ?? {}) : {};

/**
 * A message to show for a failed request.
 */
export const errorMessage = (error) => {
  const status = error.response?.status;

  if (!error.response) return 'The server cannot be reached. Check your connection and try again.';
  if (status === 429) return 'Too many attempts. Wait a minute and try again.';
  if (status >= 500) return 'Something went wrong on our side. Try again in a moment.';

  return error.response.data?.message ?? 'The request failed.';
};
