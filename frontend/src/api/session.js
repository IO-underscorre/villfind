import axios from 'axios';
import { apiOrigin } from '@/config';

/**
 * HTTP client of the session API: Laravel Sanctum with a session cookie, no
 * tokens. Used for login, registration, the account and, later, the admin area.
 * The public showcase endpoints keep using their own client (store.urlApi).
 */
export const sessionApi = axios.create({
  baseURL: apiOrigin,
  // Send the session cookie, also to the API subdomain
  withCredentials: true,
  // axios copies the XSRF-TOKEN cookie into the X-XSRF-TOKEN header; for another
  // origin (the API subdomain) only with this option
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
});

/**
 * Start a session and get the XSRF-TOKEN cookie, before the first request
 * that changes state (login, registration, password reset...).
 */
export const ensureCsrfCookie = () => sessionApi.get('/sanctum/csrf-cookie');

let unauthenticatedHandler = () => {};

/**
 * What to do when the API answers 401: the session ended (logout elsewhere,
 * expiry, password changed on another device). Set by the auth store.
 */
export const onUnauthenticated = (handler) => {
  unauthenticatedHandler = handler;
};

sessionApi.interceptors.response.use(undefined, async (error) => {
  const { response, config } = error;

  // 419: the CSRF token expired with the session. Get a new one and retry once.
  if (response?.status === 419 && config && !config.csrfRetried) {
    await ensureCsrfCookie();
    return sessionApi.request({ ...config, csrfRetried: true });
  }

  if (response?.status === 401) {
    unauthenticatedHandler();
  }

  return Promise.reject(error);
});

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
