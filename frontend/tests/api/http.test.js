import { afterEach, describe, expect, it, vi } from 'vitest';
import { createHttpClient, HttpError } from '@/api/http';
import { jsonResponse, mockFetch } from '../fetch';

afterEach(() => {
  vi.unstubAllGlobals();
  document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT';
});

describe('createHttpClient', () => {
  it('sends JSON and resolves to the status and the parsed body', async () => {
    const fetch = mockFetch(jsonResponse(201, { id: 7 }));
    const client = createHttpClient({ baseUrl: 'https://api.test' });

    const result = await client.post('/villains', { name: 'Joker' });

    expect(result).toEqual({ status: 201, data: { id: 7 } });
    const [url, options] = fetch.mock.calls[0];
    expect(url).toBe('https://api.test/villains');
    expect(options.method).toBe('POST');
    expect(options.body).toBe('{"name":"Joker"}');
    expect(options.headers).toMatchObject({
      Accept: 'application/json',
      'Content-Type': 'application/json',
    });
  });

  it('adds the params to the query string', async () => {
    const fetch = mockFetch(jsonResponse(200, {}), jsonResponse(200, {}));
    const client = createHttpClient();

    await client.get('/search', { params: { skill_id: 3, rating: 4 } });
    await client.get('/search?page=2', { params: { rating: 4 } });

    expect(fetch.mock.calls[0][0]).toBe('/search?skill_id=3&rating=4');
    expect(fetch.mock.calls[1][0]).toBe('/search?page=2&rating=4');
  });

  it('sends a FormData as it is, letting the browser set its Content-Type', async () => {
    const fetch = mockFetch(jsonResponse(200, {}));
    const form = new FormData();
    form.append('name', 'Joker');

    await createHttpClient().post('/villain', form);

    const [, options] = fetch.mock.calls[0];
    expect(options.body).toBe(form);
    expect(options.headers).not.toHaveProperty('Content-Type');
  });

  it('resolves an empty answer to null', async () => {
    mockFetch(jsonResponse(204));

    await expect(createHttpClient().post('/logout')).resolves.toEqual({ status: 204, data: null });
  });

  it('rejects an error status with the answer in error.response', async () => {
    mockFetch(jsonResponse(422, { errors: { email: ['Taken.'] } }));

    const error = await createHttpClient()
      .post('/register', {})
      .catch((error) => error);

    expect(error).toBeInstanceOf(HttpError);
    expect(error.response).toEqual({ status: 422, data: { errors: { email: ['Taken.'] } } });
  });

  it('rejects a request that got no answer with a null response', async () => {
    mockFetch(() => Promise.reject(new TypeError('Failed to fetch')));

    const error = await createHttpClient()
      .get('/skills')
      .catch((error) => error);

    expect(error).toBeInstanceOf(HttpError);
    expect(error.response).toBeNull();
  });

  describe('with the session', () => {
    it('sends the cookies and copies the XSRF token into requests that change state', async () => {
      document.cookie = 'XSRF-TOKEN=abc%3D';
      const fetch = mockFetch(jsonResponse(200, {}), jsonResponse(200, {}));
      const client = createHttpClient({ withSession: true });

      await client.post('/api/login', {});
      await client.get('/api/user');

      const [, post] = fetch.mock.calls[0];
      expect(post.credentials).toBe('include');
      expect(post.headers['X-XSRF-TOKEN']).toBe('abc=');
      const [, get] = fetch.mock.calls[1];
      expect(get.headers).not.toHaveProperty('X-XSRF-TOKEN');
    });

    it('keeps the cookies on the own origin without the session', async () => {
      document.cookie = 'XSRF-TOKEN=abc';
      const fetch = mockFetch(jsonResponse(200, {}));

      await createHttpClient().post('/api/sent-message', {});

      const [, options] = fetch.mock.calls[0];
      expect(options.credentials).toBe('same-origin');
      expect(options.headers).not.toHaveProperty('X-XSRF-TOKEN');
    });
  });
});
