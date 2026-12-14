import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import { adminApi } from '@/api/admin';
import AdminReviews from '@/views/admin/AdminReviews.vue';

// Each test sets its own answers. The mocks are not reset between tests: after a reset,
// Vitest 5 reports the rejections the page handles as failures of the test.
vi.mock('@/api/admin', () => ({ adminApi: { reviews: vi.fn(), removeReview: vi.fn() } }));

/** A review as the admin API lists it, with the given fields changed. */
const review = (fields) => ({
  id: 1,
  author: 'Jane Client',
  anonymous: false,
  stars: 1,
  content: 'Buy cheap watches here',
  posted_at: '2026-12-10T10:00:00Z',
  edited_at: null,
  villain: { id: 4, name: 'Joker', slug: 'joker', hidden: false },
  ...fields,
});
/** A list answer of the admin API holding one page. */
const page = (reviews) => ({
  data: { data: reviews, meta: { current_page: 1, last_page: 1, total: reviews.length } },
});

/** Opens the page at the address, as the router would, once its list loaded. */
async function openPage() {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/admin/reviews', name: 'AdminReviews', component: AdminReviews },
      { path: '/villain-details/:slug', name: 'VillainDetail', component: { template: '<div />' } },
    ],
  });
  await router.push('/admin/reviews');
  const wrapper = mount(AdminReviews, { global: { plugins: [router] } });
  await flushPromises();
  return wrapper;
}

describe('AdminReviews', () => {
  it('lists the reviews with their villain', async () => {
    adminApi.reviews.mockResolvedValue(
      page([
        review(),
        review({
          id: 2,
          author: null,
          villain: { id: 5, name: 'Bane', slug: 'bane', hidden: true },
        }),
      ]),
    );

    const wrapper = await openPage();

    const [first, second] = wrapper.findAll('.review');
    expect(first.text()).toContain('Jane Client');
    expect(first.find('a').text()).toBe('Joker');
    expect(second.text()).toContain('Former client');
    expect(second.text()).toContain('Bane (hidden)');
  });

  it('removes a review once confirmed and loads the page again', async () => {
    adminApi.reviews.mockResolvedValueOnce(page([review()])).mockResolvedValueOnce(page([]));
    adminApi.removeReview.mockResolvedValue({ status: 204, data: null });
    const wrapper = await openPage();

    await wrapper.find('.review button').trigger('click');
    await wrapper
      .findAll('.review button')
      .find((button) => button.text() === 'Confirm')
      .trigger('click');
    await flushPromises();

    expect(adminApi.removeReview).toHaveBeenLastCalledWith(1);
    expect(wrapper.text()).toContain('The review by Jane Client is removed.');
    expect(wrapper.text()).toContain('No reviews match.');
  });
});
