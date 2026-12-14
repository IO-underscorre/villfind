import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { createMemoryHistory, createRouter } from 'vue-router';
import { HttpError } from '@/api/http';
import { showcaseApi } from '@/api/showcase';
import { useAuthStore } from '@/stores/auth';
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
};

const reviews = [
  {
    id: 2,
    author: 'Jane Client',
    anonymous: false,
    stars: 4,
    content: 'On time.',
    posted_at: '2026-12-10T10:00:00Z',
    edited_at: '2026-12-11T10:00:00Z',
  },
  {
    id: 1,
    author: 'Old Visitor',
    anonymous: true,
    stars: 2,
    content: null,
    posted_at: '2025-01-10T10:00:00Z',
    edited_at: null,
  },
  {
    id: 3,
    author: null,
    anonymous: false,
    stars: 5,
    content: 'Gone now.',
    posted_at: '2025-01-09T10:00:00Z',
    edited_at: null,
  },
];

/** The public API's answer for the villain's page. */
const answer = (villain, villainReviews = []) => ({
  status: 200,
  data: { villain, reviews: villainReviews },
});

beforeEach(() => {
  // A guest, known without asking the server: the review form only asks to sign in
  setActivePinia(createPinia());
  const auth = useAuthStore();
  auth.user = null;
  auth.loaded = true;
});

/** Opens the villain's page, once it loaded. */
async function openPage(slug) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'Home', component: { template: '<div />' } },
      { path: '/advanced-research/', name: 'AdvancedResearch', component: { template: '<div />' } },
      { path: '/villain-details/:slug', name: 'VillainDetail', component: VillainDetail },
      // Where the review form links to
      ...['AccountLogin', 'AccountRegister', 'AccountHome', 'DashboardReviews'].map((name) => ({
        path: `/${name}`,
        name,
        component: { template: '<div />' },
      })),
    ],
  });
  await router.push(`/villain-details/${slug}`);

  const wrapper = mount(VillainDetail, { global: { plugins: [router] } });
  await flushPromises();
  return { wrapper, router };
}

describe('VillainDetail', () => {
  it('shows the villain of the address', async () => {
    showcaseApi.villain.mockResolvedValue(answer(joker));

    const { wrapper } = await openPage('joker');

    expect(showcaseApi.villain).toHaveBeenLastCalledWith('joker');
    expect(wrapper.find('.cont-text h2').text()).toBe('Joker');
    expect(wrapper.text()).toContain('Chaos');
  });

  it('lists the reviews with their authors', async () => {
    showcaseApi.villain.mockResolvedValue(answer(joker, reviews));

    const { wrapper } = await openPage('joker');

    const shown = wrapper.findAll('.review').map((review) => review.text());
    expect(shown).toHaveLength(3);
    expect(shown[0]).toContain('Jane Client');
    expect(shown[0]).toContain('edited');
    expect(shown[0]).not.toContain('anonymous');
    expect(shown[1]).toContain('Old Visitor');
    expect(shown[1]).toContain('anonymous');
    expect(shown[2]).toContain('Former client');
  });

  it('asks guests to sign in to review', async () => {
    showcaseApi.villain.mockResolvedValue(answer(joker));

    const { wrapper } = await openPage('joker');

    expect(wrapper.find('#review-villain').text()).toContain('Sign in');
    expect(wrapper.find('#review-villain form').exists()).toBe(false);
  });

  it('gives visitors the contact form', async () => {
    showcaseApi.villain.mockResolvedValue(answer(joker));

    const { wrapper } = await openPage('joker');

    expect(wrapper.find('#contact-villain h2').text()).toBe('Contact: Joker');
    expect(wrapper.find('#contact-villain input[type="email"]').exists()).toBe(true);
  });

  it('lets verified accounts write in a conversation', async () => {
    useAuthStore().user = {
      id: 7,
      name: 'Jane',
      email_verified_at: '2026-12-01T10:00:00Z',
      villain: null,
    };
    showcaseApi.villain.mockResolvedValue(answer(joker));

    const { wrapper } = await openPage('joker');

    expect(wrapper.find('#contact-villain h2').text()).toBe('Write to Joker');
    expect(wrapper.find('#contact-villain input[type="email"]').exists()).toBe(false);
  });

  it('gives owners no form to write to their own villain', async () => {
    useAuthStore().user = {
      id: 7,
      name: 'Joker',
      email_verified_at: '2026-12-01T10:00:00Z',
      villain: { id: 4, name: 'Joker', slug: 'joker' },
    };
    showcaseApi.villain.mockResolvedValue(answer(joker));

    const { wrapper } = await openPage('joker');

    expect(wrapper.find('#contact-villain').exists()).toBe(false);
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
    showcaseApi.villain.mockResolvedValueOnce(answer(joker));
    showcaseApi.villain.mockResolvedValueOnce(
      answer({ ...joker, id: 5, slug: 'bane', name: 'Bane' }),
    );
    const { wrapper, router } = await openPage('joker');

    await router.push('/villain-details/bane');
    await flushPromises();

    expect(showcaseApi.villain).toHaveBeenLastCalledWith('bane');
    expect(wrapper.find('.cont-text h2').text()).toBe('Bane');
  });
});
