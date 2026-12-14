/**
 * A small HTTP client on fetch for the backend's JSON API.
 *
 * A body is sent as JSON, or as multipart when it is a FormData (files): the
 * browser then sets the Content-Type with its boundary.
 *
 * A request resolves to { status, data } and rejects for any status outside
 * 2xx with an HttpError whose `response` holds { status, data }, so callers
 * read error.response?.status and error.response.data. A request that never
 * got an answer (network down, CORS refused) rejects with `response` null.
 */
export class HttpError extends Error {
  constructor(message, response = null, options = undefined) {
    super(message, options);
    this.name = 'HttpError';
    this.response = response;
  }
}

// The language of the page, asked of the API with every request
let language = null;

/**
 * Sets the Accept-Language of every request, so the API answers its messages
 * in the language of the page. Called by the locale store.
 */
export const setRequestLanguage = (locale) => {
  language = locale;
};

/**
 * The value of a cookie readable from JavaScript, or null.
 */
const readCookie = (name) => {
  const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));
  return match ? decodeURIComponent(match[1]) : null;
};

/**
 * The body as JSON when it is JSON, as text otherwise, null when empty (204).
 */
const parseBody = async (response) => {
  const text = await response.text();
  if (!text) return null;

  try {
    return JSON.parse(text);
  } catch {
    return text;
  }
};

/**
 * @param {object} [options]
 * @param {string} [options.baseUrl] prefix of every URL
 * @param {boolean} [options.withSession] for Laravel's session API (Sanctum): send
 *   the cookies, also to an API subdomain, and copy the XSRF-TOKEN cookie into the
 *   X-XSRF-TOKEN header of requests that change state, as Laravel's CSRF check expects
 */
export function createHttpClient({ baseUrl = '', withSession = false } = {}) {
  /**
   * Sends one request: the params become the query, the body JSON or
   * multipart.
   *
   * @returns {Promise<{ status: number, data: any }>}
   */
  async function request(method, url, { body, params } = {}) {
    let target = baseUrl + url;
    const query = params ? new URLSearchParams(params).toString() : '';
    if (query) target += (target.includes('?') ? '&' : '?') + query;

    const isForm = body instanceof FormData;
    const headers = { Accept: 'application/json' };
    if (body !== undefined && !isForm) headers['Content-Type'] = 'application/json';
    if (language) headers['Accept-Language'] = language;
    if (withSession && method !== 'GET') {
      const token = readCookie('XSRF-TOKEN');
      if (token) headers['X-XSRF-TOKEN'] = token;
    }

    let response;
    try {
      response = await fetch(target, {
        method,
        headers,
        body: body === undefined || isForm ? body : JSON.stringify(body),
        // Without the session, cookies go to the SPA's own origin only
        credentials: withSession ? 'include' : 'same-origin',
      });
    } catch (cause) {
      throw new HttpError(`Network error on ${method} ${target}`, null, { cause });
    }

    const result = { status: response.status, data: await parseBody(response) };
    if (!response.ok) {
      throw new HttpError(`${method} ${target} failed with status ${response.status}`, result);
    }

    return result;
  }

  return {
    request,
    get: (url, options) => request('GET', url, options),
    post: (url, body, options) => request('POST', url, { ...options, body }),
  };
}
