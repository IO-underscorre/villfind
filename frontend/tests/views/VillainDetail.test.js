import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import { HttpError } from '@/api/http';
import { showcaseApi } from '@/api/showcase';
import VillainDetail from '@/views/VillainDetail.vue';

// Each test sets its own answer. The mock is not reset between tests: after a reset,
// Vitest 5 reports the rejections the page handles as failures of the test.
vi.mock('@/api/showcase', () => ({ showcaseApi: { villain: vi.fn() } }));

const joker = {
  id: 4,
  slug: 'joker',
  name: 'Joker',
  universe: { name: 'DC' },
  skills: [{ id: 1, name: 'Chaos' }],
  services: [],
  ratings: [],
};

async function openPage(slug) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'Home', component: { template: '<div />' } },
      { path: '/advanced-research/', name: 'AdvancedResearch', component: { template: '<div />' } },
      { path: '/villain-details/:slug', name: 'VillainDetail', component: VillainDetail },
    ],
  });
  await router.push(`/villain-details/${slug}`);

  const wrapper = mount(VillainDetail, { global: { plugins: [router] } });
  await flushPromises();
  return { wrapper, router };
}

describe('VillainDetail', () => {
  it('shows the villain of the address', async () => {
    showcaseApi.villain.mockResolvedValue({ status: 200, data: { villain: joker } });

    const { wrapper } = await openPage('joker');

    expect(showcaseApi.villain).toHaveBeenLastCalledWith('joker');
    expect(wrapper.find('.cont-text h2').text()).toBe('Joker');
    expect(wrapper.text()).toContain('Chaos');
  });

  it('says the villain is not found when the API answers 404', async () => {
    showcaseApi.villain.mockRejectedValue(
      new HttpError('not found', { status: 404, data: { message: 'Villain not found.' } }),
    );

    const { wrapper } = await openPage('nobody');

    expect(wrapper.find('h1').text()).toBe('Villain not found');
    expect(wrapper.find('.loader').exists()).toBe(false);
  });

  it('says something went wrong for any other failure', async () => {
    vi.spyOn(console, 'error').mockImplementation(() => {});
    showcaseApi.villain.mockRejectedValue(new HttpError('offline', null));

    const { wrapper } = await openPage('joker');

    expect(wrapper.find('h1').text()).toBe('Something went wrong');
  });

  it('loads the new villain when the link changes', async () => {
    showcaseApi.villain.mockResolvedValueOnce({ status: 200, data: { villain: joker } });
    showcaseApi.villain.mockResolvedValueOnce({
      status: 200,
      data: { villain: { ...joker, id: 5, slug: 'bane', name: 'Bane' } },
    });
    const { wrapper, router } = await openPage('joker');

    await router.push('/villain-details/bane');
    await flushPromises();

    expect(showcaseApi.villain).toHaveBeenLastCalledWith('bane');
    expect(wrapper.find('.cont-text h2').text()).toBe('Bane');
  });
});
