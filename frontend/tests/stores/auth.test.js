import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { sessionApi } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import { jsonResponse, mockFetch } from '../fetch';

const joker = {
  id: 1,
  email: 'joker@villfind.test',
  email_verified_at: '2026-12-01T10:00:00Z',
  villain: { id: 4, name: 'Joker' },
};

// The path of each request, without the API origin
const paths = (fetch) =>
  fetch.mock.calls.map(([url, options]) => [options.method, new URL(url, location.href).pathname]);

beforeEach(() => setActivePinia(createPinia()));
afterEach(() => vi.unstubAllGlobals());

describe('auth store', () => {
  it('asks the server once, however many pages wait for the answer', async () => {
    const fetch = mockFetch(jsonResponse(200, { data: joker }));
    const auth = useAuthStore();

    await Promise.all([auth.ensureLoaded(), auth.ensureLoaded(), auth.fetchUser()]);
    await auth.ensureLoaded();

    expect(fetch).toHaveBeenCalledOnce();
    expect(auth.isAuthenticated).toBe(true);
    expect(auth.isVerified).toBe(true);
    expect(auth.villain).toEqual({ id: 4, name: 'Joker' });
  });

  it('counts a server that cannot be reached as a guest', async () => {
    mockFetch(() => Promise.reject(new TypeError('Failed to fetch')));
    const auth = useAuthStore();

    await auth.ensureLoaded();

    expect(auth.loaded).toBe(true);
    expect(auth.isAuthenticated).toBe(false);
  });

  it('gets the CSRF cookie before logging in', async () => {
    const fetch = mockFetch(jsonResponse(204), jsonResponse(200, { data: joker }));
    const auth = useAuthStore();

    await auth.login({ email: joker.email, password: 'secret' });

    expect(paths(fetch)).toEqual([
      ['GET', '/sanctum/csrf-cookie'],
      ['POST', '/api/login'],
    ]);
    expect(auth.user).toEqual(joker);
    expect(auth.signedOut).toBe(false);
  });

  it('registers clients and villains on their own endpoints', async () => {
    const client = { ...joker, name: 'Jane', villain: null };
    const fetch = mockFetch(
      jsonResponse(204),
      jsonResponse(201, { data: client }),
      jsonResponse(204),
      jsonResponse(201, { data: joker }),
    );
    const auth = useAuthStore();

    await auth.register({ name: 'Jane' });
    expect(auth.villain).toBeNull();
    await auth.registerVillain({ name: 'Joker' });

    expect(paths(fetch)).toEqual([
      ['GET', '/sanctum/csrf-cookie'],
      ['POST', '/api/register'],
      ['GET', '/sanctum/csrf-cookie'],
      ['POST', '/api/register/villain'],
    ]);
    expect(auth.villain).toEqual({ id: 4, name: 'Joker' });
  });

  it('keeps the user the server returns after a name change', async () => {
    mockFetch(jsonResponse(200, { data: { ...joker, name: 'The Joker' } }));
    const auth = useAuthStore();

    await auth.changeName('The Joker');

    expect(auth.user.name).toBe('The Joker');
  });

  it('logs out also when the session had already ended', async () => {
    mockFetch(jsonResponse(200, { data: joker }), jsonResponse(401));
    const auth = useAuthStore();
    await auth.fetchUser();

    await auth.logout();

    expect(auth.user).toBeNull();
    expect(auth.signedOut).toBe(true);
  });

  it('forgets the user when any request answers 401', async () => {
    mockFetch(jsonResponse(200, { data: joker }), jsonResponse(401));
    const auth = useAuthStore();
    await auth.fetchUser();

    await expect(sessionApi.get('/api/dashboard/villain')).rejects.toThrow();

    expect(auth.user).toBeNull();
    // The session ended on its own: the app sends the user to the login
    expect(auth.signedOut).toBe(false);
  });

  it('reloads the user after a verification link opened while logged in', async () => {
    const unverified = { ...joker, email_verified_at: null };
    const fetch = mockFetch(
      jsonResponse(200, { data: unverified }),
      jsonResponse(204),
      jsonResponse(200, { status: 'verified' }),
      jsonResponse(200, { data: joker }),
    );
    const auth = useAuthStore();
    await auth.fetchUser();

    const status = await auth.verifyEmail({ id: 1, hash: 'abc', query: { signature: 'x' } });

    expect(status).toBe('verified');
    expect(auth.isVerified).toBe(true);
    expect(fetch.mock.calls[2][0]).toContain('/api/email/verify/1/abc?signature=x');
  });
});
