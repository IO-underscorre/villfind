import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { STORAGE_KEY, useThemeStore } from '@/stores/theme';

/** A system colour scheme that the test can change, as matchMedia reports it. */
function systemScheme(dark) {
  const listeners = [];
  const query = {
    matches: dark,
    addEventListener: (type, listener) => listeners.push(listener),
  };
  vi.stubGlobal('matchMedia', () => query);

  return (nowDark) => {
    query.matches = nowDark;
    listeners.forEach((listener) => listener({ matches: nowDark }));
  };
}

/** The theme set on <html>, or null when the system decides. */
const themeAttribute = () => document.documentElement.getAttribute('data-theme');

beforeEach(() => {
  setActivePinia(createPinia());
  localStorage.clear();
  document.documentElement.removeAttribute('data-theme');
});
afterEach(() => {
  vi.unstubAllGlobals();
  vi.restoreAllMocks();
});

describe('theme store', () => {
  it('follows the system until a theme is chosen', () => {
    const setSystemDark = systemScheme(false);
    const theme = useThemeStore();

    expect(theme.choice).toBe('auto');
    expect(theme.resolved).toBe('light');
    expect(themeAttribute()).toBeNull();

    setSystemDark(true);
    expect(theme.resolved).toBe('dark');
    // CSS follows the system on its own: the attribute stays off
    expect(themeAttribute()).toBeNull();
  });

  it('applies and remembers a chosen theme', () => {
    const setSystemDark = systemScheme(false);
    const theme = useThemeStore();

    theme.choose('dark');

    expect(themeAttribute()).toBe('dark');
    expect(localStorage.getItem(STORAGE_KEY)).toBe('dark');
    setSystemDark(false);
    expect(theme.resolved).toBe('dark');
  });

  it('starts from the theme chosen on this device', () => {
    systemScheme(true);
    localStorage.setItem(STORAGE_KEY, 'light');

    const theme = useThemeStore();

    expect(theme.choice).toBe('light');
    expect(theme.resolved).toBe('light');
    expect(themeAttribute()).toBe('light');
  });

  it('goes from automatic to light, dark and back, forgetting the choice on automatic', () => {
    systemScheme(false);
    const theme = useThemeStore();

    const seen = [];
    for (let i = 0; i < 3; i++) {
      theme.cycle();
      seen.push([theme.choice, themeAttribute(), localStorage.getItem(STORAGE_KEY)]);
    }

    expect(seen).toEqual([
      ['light', 'light', 'light'],
      ['dark', 'dark', 'dark'],
      ['auto', null, null],
    ]);
  });

  it('ignores an unknown stored value or choice', () => {
    systemScheme(false);
    localStorage.setItem(STORAGE_KEY, 'neon');
    const theme = useThemeStore();

    theme.choose('neon');

    expect(theme.choice).toBe('auto');
    expect(themeAttribute()).toBeNull();
  });

  it('still works where storage is blocked', () => {
    systemScheme(false);
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
      throw new DOMException('Blocked', 'SecurityError');
    });
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
      throw new DOMException('Blocked', 'SecurityError');
    });

    const theme = useThemeStore();
    theme.choose('dark');

    expect(theme.choice).toBe('dark');
    expect(themeAttribute()).toBe('dark');
  });
});
