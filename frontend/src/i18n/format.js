import { i18n } from '@/i18n';

/**
 * Dates, numbers and prices written as the language of the page writes them.
 * Each helper reads the current language, so a template that calls it is
 * written again when the language changes.
 */

// The regional tag of each language for Intl: British English writes
// "13 Dec 2026" and "€2.99", Italian "13 dic 2026" and "2,99 €"
const INTL_TAGS = { en: 'en-GB', it: 'it-IT' };

/** The Intl tag of the current language. */
export const intlLocale = () => INTL_TAGS[i18n.global.locale.value] ?? INTL_TAGS.en;

/**
 * A date of the API: "13 Dec 2026", or with the time.
 */
export const formatDate = (iso, withTime = false) =>
  iso
    ? new Date(iso).toLocaleString(intlLocale(), {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
      })
    : '';

/**
 * A month of the statistics ("2026-12"), by name: "December", or as other
 * toLocaleString options ask.
 */
export const formatMonth = (key, options = { month: 'long' }) =>
  // Noon, so no time zone moves it to the month before
  new Date(`${key}-01T12:00:00`).toLocaleString(intlLocale(), options);

/**
 * A number: "1,234" in English, "12.345" in Italian (which groups from five
 * digits on), with toLocaleString options such as the decimals to show.
 */
export const formatNumber = (value, options) => Number(value).toLocaleString(intlLocale(), options);

/**
 * A sponsorship plan's length in words: "24 hours", "3 days".
 */
export const formatHours = (hours) =>
  hours % 24 === 0 && hours >= 48
    ? i18n.global.t('common.days', hours / 24)
    : i18n.global.t('common.hours', hours);

/**
 * A price of the API ("2.99") in the currency it names next to it ("EUR"):
 * "€2.99" in English, "2,99 €" in Italian.
 */
export const formatPrice = (amount, currency) =>
  new Intl.NumberFormat(intlLocale(), { style: 'currency', currency }).format(Number(amount));
