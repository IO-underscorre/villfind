import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { createMemoryHistory, createRouter } from 'vue-router';
import { adminApi } from '@/api/admin';
import { useAuthStore } from '@/stores/auth';
import AdminAccounts from '@/views/admin/AdminAccounts.vue';

// Each test sets its own answers. The mocks are not reset between tests: after a reset,
// Vitest 5 reports the rejections the page handles as failures of the test.
vi.mock('@/api/admin', () => ({ adminApi: { accounts: vi.fn(), setAdmin: vi.fn() } }));

const account = (fields) => ({
  id: 2,
  name: 'Alice',
  email: 'alice@example.com',
  verified: true,
  is_admin: false,
  villain: null,
  created_at: '2026-01-10T10:00:00Z',
  ...fields,
});
const page = (accounts) => ({
  data: { data: accounts, meta: { current_page: 1, last_page: 1, total: accounts.length } },
});

async function openPage(path = '/admin/accounts') {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/admin/accounts', name: 'AdminAccounts', component: AdminAccounts },
      { path: '/villain-details/:slug', name: 'VillainDetail', component: { template: '<div />' } },
    ],
  });
  await router.push(path);
  const wrapper = mount(AdminAccounts, { global: { plugins: [router] } });
  await flushPromises();
  return { wrapper, router };
}

const rows = (wrapper) => wrapper.findAll('tbody tr');
const button = (row, text) => row.findAll('button').find((item) => item.text() === text);

beforeEach(() => {
  setActivePinia(createPinia());
  const auth = useAuthStore();
  auth.user = { id: 1, name: 'Boss', is_admin: true, email_verified_at: '2026-01-01T00:00:00Z' };
  auth.loaded = true;
});

describe('AdminAccounts', () => {
  it('offers to change the role of others, never ones own', async () => {
    adminApi.accounts.mockResolvedValue(
      page([
        account({ id: 1, name: 'Boss', is_admin: true }),
        account(),
        account({ id: 3, is_admin: true }),
      ]),
    );

    const { wrapper } = await openPage();

    const [me, alice, other] = rows(wrapper);
    expect(me.find('button').exists()).toBe(false);
    expect(me.text()).toContain('You');
    expect(button(alice, 'Make administrator')).toBeTruthy();
    expect(button(other, 'Revoke')).toBeTruthy();
  });

  it('grants the role once confirmed', async () => {
    adminApi.accounts.mockResolvedValue(page([account()]));
    adminApi.setAdmin.mockResolvedValue({ data: { data: account({ is_admin: true }) } });
    const { wrapper } = await openPage();

    await button(rows(wrapper)[0], 'Make administrator').trigger('click');
    await button(rows(wrapper)[0], 'Confirm').trigger('click');
    await flushPromises();

    expect(adminApi.setAdmin).toHaveBeenLastCalledWith(2, true);
    expect(wrapper.text()).toContain('Alice is now an administrator.');
    expect(rows(wrapper)[0].text()).toContain('Administrator');
  });

  it('lists only administrators when asked', async () => {
    adminApi.accounts.mockResolvedValue(page([]));
    const { wrapper, router } = await openPage();

    await wrapper.find('input[type="checkbox"]').setValue(true);
    await flushPromises();

    expect(router.currentRoute.value.query.admins).toBe('1');
    expect(adminApi.accounts).toHaveBeenLastCalledWith({ admins: '1', page: 1 });
  });
});
