import { createI18n } from 'vue-i18n';
import en from './locales/en.json';
import it from './locales/it.json';

/** The languages of the site, as the API's config('app.supported_locales'). */
export const LOCALES = ['en', 'it'];

/** Where a language chosen from the navbar is kept on the device. */
export const STORAGE_KEY = 'villfind-locale';

/** Each language's name, written in that language, for the switcher. */
export const LOCALE_NAMES = { en: 'English', it: 'Italiano' };

/** The language chosen on this device, or null when none was. */
export function storedLocale() {
  try {
    const stored = localStorage.getItem(STORAGE_KEY);
    return LOCALES.includes(stored) ? stored : null;
  } catch {
    // Storage can be off (private windows, blocked cookies)
    return null;
  }
}

/**
 * The language to start with: the one chosen on this device, else the first
 * of the browser's languages the site speaks (it-CH counts as it), else English.
 */
export function detectLocale() {
  const browser = (navigator.languages ?? [navigator.language])
    .filter(Boolean)
    .map((tag) => tag.toLowerCase().split('-')[0]);

  return storedLocale() ?? browser.find((code) => LOCALES.includes(code)) ?? 'en';
}

/**
 * The texts of the interface. Components read them with useI18n() or $t;
 * the language is changed through the locale store, never here.
 */
export const i18n = createI18n({
  legacy: false,
  locale: detectLocale(),
  fallbackLocale: 'en',
  messages: { en, it },
});
