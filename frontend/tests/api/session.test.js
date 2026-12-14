import { afterEach, describe, expect, it, vi } from 'vitest';
import { HttpError } from '@/api/http';
import { errorMessage, onUnauthenticated, sessionApi, validationErrors } from '@/api/session';
import { apiOrigin } from '@/config';
import { jsonResponse, mockFetch } from '../fetch';

afterEach(() => {
  vi.unstubAllGlobals();
  onUnauthenticated(() => {});
});

/** The error of a request answered with the status, or never answered when it is null. */
const failure = (status, data = {}) => new HttpError('failed', status ? { status, data } : null);

describe('sessionApi', () => {
  it('gets a new CSRF cookie and retries once when the token expired', async () => {
    const fetch = mockFetch(
      jsonResponse(419, { message: 'CSRF token mismatch.' }),
      jsonResponse(204),
      jsonResponse(200, { data: { id: 1 } }),
    );

    const result = await sessionApi.post('/api/login', { email: 'a@b.test' });

    expect(result.data).toEqual({ data: { id: 1 } });
    expect(fetch.mock.calls.map(([url]) => url)).toEqual(
      ['/api/login', '/sanctum/csrf-cookie', '/api/login'].map((path) => apiOrigin + path),
    );
  });

  it('gives up after the second expired token', async () => {
    mockFetch(jsonResponse(419), jsonResponse(204), jsonResponse(419));

    await expect(sessionApi.post('/api/login', {})).rejects.toMatchObject({
      response: { status: 419 },
    });
  });

  it('reports a 401 to the handler and still rejects', async () => {
    const handler = vi.fn();
    onUnauthenticated(handler);
    mockFetch(jsonResponse(401, { message: 'Unauthenticated.' }));

    await expect(sessionApi.get('/api/user')).rejects.toBeInstanceOf(HttpError);
    expect(handler).toHaveBeenCalledOnce();
  });
});

describe('validationErrors', () => {
  it('returns the fields of a 422 answer', () => {
    const errors = { email: ['The email is taken.'] };

    expect(validationErrors(failure(422, { errors }))).toEqual(errors);
  });

  it('returns no fields for any other failure', () => {
    expect(validationErrors(failure(500))).toEqual({});
    expect(validationErrors(failure(null))).toEqual({});
  });
});

describe('errorMessage', () => {
  it.each([
    [null, {}, 'The server cannot be reached. Check your connection and try again.'],
    [429, {}, 'Too many attempts. Wait a minute and try again.'],
    [503, { message: 'Down.' }, 'Something went wrong on our side. Try again in a moment.'],
    [
      403,
      { message: 'Your email address is not verified.' },
      'Your email address is not verified.',
    ],
    [404, {}, 'The request failed.'],
  ])('explains a %s answer', (status, data, message) => {
    expect(errorMessage(failure(status, data))).toBe(message);
  });
});
