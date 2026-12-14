import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { createPinia, setActivePinia } from 'pinia';
import { showcaseApi } from '@/api/showcase';
import { detectLocale, i18n, STORAGE_KEY } from '@/i18n';
import { useAuthStore } from '@/stores/auth';
import { useLocaleStore } from '@/stores/locale';
import { jsonResponse, mockFetch } from '../fetch';

/** A signed-in account that keeps the language. */
const account = (locale) => ({ id: 1, name: 'Jane', locale, villain: null });

/** The browser's languages, as navigator.languages reports them. */
const browserLanguages = (...tags) => vi.spyOn(navigator, 'languages', 'get').mockReturnValue(tags);

beforeEach(() => {
  setActivePinia(createPinia());
  localStorage.clear();
  i18n.global.locale.value = 'en';
});
afterEach(() => {
  vi.unstubAllGlobals();
  vi.restoreAllMocks();
  i18n.global.locale.value = 'en';
});

describe('detectLocale', () => {
  it('takes the first browser language the site speaks', () => {
    browserLanguages('fr-FR', 'it-CH', 'en');
    expect(detectLocale()).toBe('it');

    browserLanguages('de-DE');
    expect(detectLocale()).toBe('en');
  });

  it('prefers the language chosen on this device', () => {
    browserLanguages('it-IT');
    localStorage.setItem(STORAGE_KEY, 'en');

    expect(detectLocale()).toBe('en');
  });
});

describe('locale store', () => {
  it('switches the texts, the page language and the API language', async () => {
    const locale = useLocaleStore();

    await locale.choose('it');

    expect(i18n.global.t('nav.signIn')).toBe('Accedi');
    expect(document.documentElement.lang).toBe('it');
    expect(localStorage.getItem(STORAGE_KEY)).toBe('it');

    // A guest's choice stays on the device, and the API is asked in Italian
    const fetch = mockFetch(jsonResponse(200, []));
    await showcaseApi.skills();
    expect(fetch).toHaveBeenCalledOnce();
    expect(fetch.mock.calls[0][1].headers['Accept-Language']).toBe('it');
  });

  it('saves a choice made while signed in to the account', async () => {
    const auth = useAuthStore();
    auth.user = account('en');
    const locale = useLocaleStore();
    const fetch = mockFetch(jsonResponse(200, { data: account('it') }));

    await locale.choose('it');

    const [url, options] = fetch.mock.calls[0];
    expect(new URL(url, location.href).pathname).toBe('/api/user/locale');
    expect(options.method).toBe('PUT');
    expect(options.body).toBe('{"locale":"it"}');
    expect(auth.user.locale).toBe('it');
  });

  it("shows the account's language on sign-in when none was chosen here", async () => {
    const fetch = mockFetch();
    const auth = useAuthStore();
    const locale = useLocaleStore();

    auth.user = account('it');
    await nextTick();

    expect(locale.current).toBe('it');
    expect(fetch).not.toHaveBeenCalled();
  });

  it('saves the language chosen here to the account on sign-in', async () => {
    localStorage.setItem(STORAGE_KEY, 'en');
    const fetch = mockFetch(jsonResponse(200, { data: account('en') }));
    const auth = useAuthStore();
    const locale = useLocaleStore();

    auth.user = account('it');
    await nextTick();

    expect(locale.current).toBe('en');
    expect(fetch.mock.calls[0][1].body).toBe('{"locale":"en"}');
  });
});
