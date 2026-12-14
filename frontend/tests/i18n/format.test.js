import { afterEach, describe, expect, it } from 'vitest';
import { i18n } from '@/i18n';
import { formatDate, formatMonth, formatNumber, formatPrice } from '@/i18n/format';

afterEach(() => {
  i18n.global.locale.value = 'en';
});

describe('formatting', () => {
  it('writes dates, months, counts and prices as English does', () => {
    expect(formatDate('2026-12-13T10:00:00')).toBe('13 Dec 2026');
    expect(formatMonth('2026-12')).toBe('December');
    expect(formatNumber(1234)).toBe('1,234');
    expect(formatPrice('2.99', 'EUR')).toBe('€2.99');
    expect(formatPrice('2.99', 'USD')).toBe('US$2.99');
  });

  it('follows the language of the page', () => {
    i18n.global.locale.value = 'it';

    expect(formatDate('2026-12-13T10:00:00')).toBe('13 dic 2026');
    expect(formatMonth('2026-12')).toBe('dicembre');
    // Italian groups thousands from five digits on
    expect(formatNumber(1234)).toBe('1234');
    expect(formatNumber(12345)).toBe('12.345');
    expect(formatPrice('2.99', 'EUR')).toBe('2,99 €');
  });

  it('leaves a missing date empty', () => {
    expect(formatDate(null)).toBe('');
  });
});
