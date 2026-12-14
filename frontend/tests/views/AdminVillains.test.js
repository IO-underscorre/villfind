import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import { adminApi } from '@/api/admin';
import AdminVillains from '@/views/admin/AdminVillains.vue';

// Each test sets its own answers. The mocks are not reset between tests: after a reset,
// Vitest 5 reports the rejections the page handles as failures of the test.
vi.mock('@/api/admin', () => ({
  adminApi: { villains: vi.fn(), hideVillain: vi.fn(), restoreVillain: vi.fn() },
}));

const owner = { name: 'Jane Owner', email: 'jane@example.com', deleted: false };
/** A villain as the admin API lists it, with the given fields changed. */
const villain = (fields) => ({
  id: 1,
  name: 'Joker',
  slug: 'joker',
  image_url: null,
  owner,
  created_at: '2026-01-10T10:00:00Z',
  hidden_at: null,
  hidden_by_admin: false,
  ...fields,
});
/** A list answer of the admin API holding one page. */
const page = (villains) => ({
  data: { data: villains, meta: { current_page: 1, last_page: 1, total: villains.length } },
});

/** Opens the page at the address, as the router would, once its list loaded. */
async function openPage(path = '/admin/villains') {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/admin/villains', name: 'AdminVillains', component: AdminVillains },
      { path: '/villain-details/:slug', name: 'VillainDetail', component: { template: '<div />' } },
    ],
  });
  await router.push(path);
  const wrapper = mount(AdminVillains, { global: { plugins: [router] } });
  await flushPromises();
  return { wrapper, router };
}

/** The rows of the table. */
const rows = (wrapper) => wrapper.findAll('tbody tr');
/** The button of the row with this text. */
const button = (row, text) => row.findAll('button').find((item) => item.text() === text);

describe('AdminVillains', () => {
  it('lists the villains with their owners and status', async () => {
    adminApi.villains.mockResolvedValue(
      page([
        villain(),
        villain({ id: 2, name: 'Bane', hidden_at: '2026-12-01T10:00:00Z', hidden_by_admin: true }),
        villain({ id: 3, name: 'Riddler', hidden_at: '2026-12-01T10:00:00Z' }),
      ]),
    );

    const { wrapper } = await openPage();

    const [joker, bane, riddler] = rows(wrapper);
    expect(joker.text()).toContain('jane@example.com');
    expect(joker.text()).toContain('Visible');
    expect(button(joker, 'Hide')).toBeTruthy();
    expect(bane.text()).toContain('Hidden by an administrator');
    expect(button(bane, 'Restore')).toBeTruthy();
    expect(riddler.text()).toContain('Deleted by its owner');
    expect(riddler.find('button').exists()).toBe(false);
  });

  it('passes the filters of the address to the API', async () => {
    adminApi.villains.mockResolvedValue(page([]));

    const { wrapper } = await openPage('/admin/villains?search=jok&status=hidden&page=2');

    expect(adminApi.villains).toHaveBeenLastCalledWith({
      search: 'jok',
      status: 'hidden',
      page: 2,
    });
    expect(wrapper.text()).toContain('No villains match.');
  });

  it('hides a villain once confirmed', async () => {
    adminApi.villains.mockResolvedValue(page([villain()]));
    adminApi.hideVillain.mockResolvedValue({
      data: { data: villain({ hidden_at: '2026-12-14T10:00:00Z', hidden_by_admin: true }) },
    });
    const { wrapper } = await openPage();

    await button(rows(wrapper)[0], 'Hide').trigger('click');
    expect(adminApi.hideVillain).not.toHaveBeenCalled();
    await button(rows(wrapper)[0], 'Confirm').trigger('click');
    await flushPromises();

    expect(adminApi.hideVillain).toHaveBeenLastCalledWith(1);
    expect(wrapper.text()).toContain('Joker is hidden from the showcase.');
    expect(rows(wrapper)[0].text()).toContain('Hidden by an administrator');
    expect(button(rows(wrapper)[0], 'Restore')).toBeTruthy();
  });
});
