import { describe, expect, it } from 'vitest';
import { LOCALES } from '@/i18n';

/**
 * The texts of every language against the English ones, which are the source: a key missing in a
 * language would fall back to English without a word, and a lost placeholder or a character that
 * vue-i18n reads as syntax would break the message only in that language.
 */

/** Every language file, by its path. */
const FILES = import.meta.glob('../../src/i18n/locales/*.json', { eager: true, import: 'default' });

/** A language's messages, as a map from each key's path (`nav.theme`) to its text. */
function messages(locale) {
  const file = FILES[`../../src/i18n/locales/${locale}.json`];
  if (!file) throw new Error(`${locale} is in LOCALES, but has no file in src/i18n/locales/`);
  const flatten = (object, prefix = '') =>
    Object.entries(object).flatMap(([key, value]) =>
      typeof value === 'object' ? flatten(value, `${prefix}${key}.`) : [[`${prefix}${key}`, value]],
    );
  return new Map(flatten(file));
}

/** The names of a message's placeholders: `{n} stars` → `['n']`. */
const placeholders = (text) => [...new Set(text.match(/\{\w+\}/g) ?? [])].sort();

const english = messages('en');
const others = LOCALES.filter((locale) => locale !== 'en');

describe.each(others)('the %s texts', (locale) => {
  const translated = messages(locale);

  it('have exactly the keys of the English ones', () => {
    expect([...translated.keys()].sort()).toEqual([...english.keys()].sort());
  });

  it('are never empty', () => {
    const empty = [...translated].filter(([, text]) => typeof text !== 'string' || !text.trim());
    expect(empty.map(([key]) => key)).toEqual([]);
  });

  it('keep the placeholders of the English ones', () => {
    const lost = [...english]
      .filter(([key]) => translated.has(key))
      .filter(
        ([key, text]) => placeholders(text).join() !== placeholders(translated.get(key)).join(),
      )
      .map(([key]) => key);
    expect(lost).toEqual([]);
  });
});

describe.each(LOCALES)('the %s texts', (locale) => {
  it('hold none of the characters vue-i18n reads as syntax, outside placeholders and plurals', () => {
    // { } @ $ start a placeholder, a linked message or a special form: a literal one is written
    // {'@'}. | separates the plural forms, and is allowed.
    const syntax = [...messages(locale)]
      .filter(([, text]) => /[{}@$]/.test(text.replace(/\{(\w+|'[^']*')\}/g, '')))
      .map(([key]) => key);
    expect(syntax).toEqual([]);
  });
});
