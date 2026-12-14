import { defineStore } from 'pinia';
import { ref, watch } from 'vue';
import { setRequestLanguage } from '@/api/http';
import { i18n, LOCALES, STORAGE_KEY, storedLocale } from '@/i18n';
import { useAuthStore } from '@/stores/auth';

/**
 * The language of the site, English or Italian. It starts from the browser,
 * and a choice made from the navbar is kept on the device. The API is asked
 * in the same language (Accept-Language), so its messages match the page.
 *
 * An account keeps a language too, which its emails are written in:
 * - choosing from the navbar while signed in saves it to the account;
 * - on sign-in, a language chosen on this device is saved to the account,
 *   otherwise the site switches to the account's.
 */
export const useLocaleStore = defineStore('locale', () => {
  const current = ref(i18n.global.locale.value);
  const auth = useAuthStore();

  /** Switches the texts, the page's lang attribute and the API's language. */
  function apply(locale) {
    current.value = locale;
    i18n.global.locale.value = locale;
    document.documentElement.lang = locale;
    setRequestLanguage(locale);
  }

  /** A choice from the navbar: applied, kept on the device, saved to the account. */
  async function choose(locale) {
    if (!LOCALES.includes(locale) || locale === current.value) return;

    apply(locale);
    try {
      localStorage.setItem(STORAGE_KEY, locale);
    } catch {
      // Not remembered, but still applied to this page
    }

    if (auth.isAuthenticated) await saveToAccount(locale);
  }

  /** Moves to the next language, for the navbar button. */
  const cycle = () => choose(LOCALES[(LOCALES.indexOf(current.value) + 1) % LOCALES.length]);

  /** Saves the language to the signed-in account, for its emails. */
  async function saveToAccount(locale) {
    try {
      await auth.changeLocale(locale);
    } catch {
      // The page is already in the new language; the emails catch up at the next choice
    }
  }

  // On sign-in, the device's choice wins over the account's
  watch(
    () => auth.user,
    (user) => {
      if (!user?.locale || user.locale === current.value) return;
      if (storedLocale()) saveToAccount(current.value);
      else if (LOCALES.includes(user.locale)) apply(user.locale);
    },
  );

  apply(current.value);

  return { current, choose, cycle };
});
