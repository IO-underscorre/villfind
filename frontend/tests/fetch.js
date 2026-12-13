import { vi } from 'vitest';

/**
 * A fetch Response with a JSON body, or an empty one when body is undefined.
 */
export const jsonResponse = (status, body) =>
  new Response(body === undefined ? null : JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  });

/**
 * Replace the global fetch with a mock that answers the given responses in
 * order (a function gets the URL and the options). Returns the mock, whose
 * calls hold [url, options].
 */
export function mockFetch(...answers) {
  const fetch = vi.fn();
  for (const answer of answers) {
    fetch.mockImplementationOnce(async (url, options) =>
      typeof answer === 'function' ? answer(url, options) : answer,
    );
  }
  vi.stubGlobal('fetch', fetch);
  return fetch;
}
