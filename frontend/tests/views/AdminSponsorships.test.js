import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import { adminApi } from '@/api/admin';
import AdminSponsorships from '@/views/admin/AdminSponsorships.vue';

// Each test sets its own answers. The mocks are not reset between tests: after a reset,
// Vitest 5 reports the rejections the page handles as failures of the test.
vi.mock('@/api/admin', () => ({ adminApi: { sponsorships: vi.fn() } }));

/** Opens the page at the address, as the router would, once its list loaded. */
async function openPage(path = '/admin/sponsorships') {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/admin/sponsorships', name: 'AdminSponsorships', component: AdminSponsorships },
      { path: '/villain-details/:slug', name: 'VillainDetail', component: { template: '<div />' } },
    ],
  });
  await router.push(path);
  const wrapper = mount(AdminSponsorships, { global: { plugins: [router] } });
  await flushPromises();
  return wrapper;
}

describe('AdminSponsorships', () => {
  it('shows the summary and the orders', async () => {
    adminApi.sponsorships.mockResolvedValue({
      data: {
        data: [
          {
            id: 7,
            villain: { id: 4, name: 'Joker', slug: 'joker', hidden: false },
            plan: 'Gold',
            price: '5.99',
            currency: 'EUR',
            transaction_id: 'pi_123',
            purchased_at: '2026-12-10T10:00:00Z',
            expires_at: '2026-12-13T10:00:00Z',
            active: true,
          },
        ],
        meta: { current_page: 1, last_page: 1, total: 1 },
        summary: { orders: 1, revenue: '5.99', currency: 'EUR', active: 1 },
      },
    });

    const wrapper = await openPage('/admin/sponsorships?page=3');

    expect(adminApi.sponsorships).toHaveBeenLastCalledWith(3);
    expect(wrapper.find('.summary').text()).toContain('€5.99');
    const row = wrapper.find('tbody tr');
    expect(row.text()).toContain('Joker');
    expect(row.text()).toContain('Gold');
    expect(row.text()).toContain('Running');
    expect(row.text()).toContain('pi_123');
  });

  it('keeps an order whose villain and plan were deleted for good', async () => {
    adminApi.sponsorships.mockResolvedValue({
      data: {
        data: [
          {
            id: 8,
            villain: null,
            plan: null,
            price: '2.99',
            currency: 'EUR',
            transaction_id: 'pi_456',
            purchased_at: '2026-12-01T10:00:00Z',
            expires_at: '2026-12-02T10:00:00Z',
            active: false,
          },
        ],
        meta: { current_page: 1, last_page: 1, total: 1 },
        summary: { orders: 1, revenue: '2.99', currency: 'EUR', active: 0 },
      },
    });

    const row = (await openPage()).find('tbody tr');

    expect(row.text()).toContain('Removed villain');
    expect(row.text()).toContain('No plan');
  });
});
