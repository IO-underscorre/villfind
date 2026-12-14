import { afterEach, describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import { i18n } from '@/i18n';
import MonthlyColumns from '@/components/dashboard/MonthlyColumns.vue';

const months = ['2026-10', '2026-11', '2026-12'];

/** A chart of profile views for the months, with the values given. */
const mountChart = (values) =>
  mount(MonthlyColumns, {
    props: { title: 'Profile views', months, values, unit: 'dashboard.statistics.units.views' },
  });

afterEach(() => {
  i18n.global.locale.value = 'en';
});

describe('MonthlyColumns', () => {
  it('counts in the singular or the plural, with the number as the language writes it', () => {
    expect(mountChart([0, 1, 0]).find('.total').text()).toBe('1 view in twelve months');
    expect(mountChart([12000, 345, 0]).find('.total').text()).toBe('12,345 views in twelve months');
  });

  it('follows the language of the page', () => {
    i18n.global.locale.value = 'it';

    const wrapper = mountChart([12000, 345, 0]);

    expect(wrapper.find('.total').text()).toBe('12.345 visite in dodici mesi');
    expect(wrapper.find('.x-axis').text()).toContain('dic');
  });
});
