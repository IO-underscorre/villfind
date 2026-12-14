import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { createMemoryHistory, createRouter } from 'vue-router';
import { HttpError } from '@/api/http';
import { i18n } from '@/i18n';
import { reviewsApi } from '@/api/reviews';
import { useAuthStore } from '@/stores/auth';
import ReviewForm from '@/components/ReviewForm.vue';

// Each test sets its own answers. The mocks are not reset between tests: after a reset,
// Vitest 5 reports the rejections the component handles as failures of the test.
vi.mock('@/api/reviews', () => ({
  reviewsApi: { mine: vi.fn(), save: vi.fn(), remove: vi.fn() },
}));

const joker = { id: 4, slug: 'joker', name: 'Joker' };
const client = {
  id: 7,
  name: 'Jane Client',
  email: 'jane@example.com',
  email_verified_at: '2026-12-01T10:00:00Z',
  villain: null,
};
const review = {
  id: 9,
  author: 'Jane Client',
  anonymous: false,
  stars: 3,
  content: 'Fine.',
  posted_at: '2026-12-10T10:00:00Z',
  edited_at: null,
};

/** Sign in as this user (null for a guest) without asking the server. */
function signIn(user) {
  const auth = useAuthStore();
  auth.user = user;
  auth.loaded = true;
}

/** The form of the villain's page, with the routes its links lead to. */
async function mountForm() {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: ['Home', 'AccountLogin', 'AccountRegister', 'AccountHome', 'DashboardReviews'].map(
      (name) => ({
        path: name === 'Home' ? '/' : `/${name}`,
        name,
        component: { template: '<div />' },
      }),
    ),
  });
  await router.push('/');

  const wrapper = mount(ReviewForm, {
    props: { villainData: joker },
    global: { plugins: [router] },
  });
  await flushPromises();
  return wrapper;
}

/** The five star buttons of the form. */
const stars = (wrapper) => wrapper.findAll('.interactive-stars button');

beforeEach(() => {
  setActivePinia(createPinia());
  i18n.global.locale.value = 'en';
});

describe('ReviewForm', () => {
  it('asks guests to sign in', async () => {
    signIn(null);

    const wrapper = await mountForm();

    expect(wrapper.text()).toContain('Sign in');
    expect(wrapper.find('form').exists()).toBe(false);
  });

  it('speaks the language of the page, links included', async () => {
    i18n.global.locale.value = 'it';
    signIn(null);

    const wrapper = await mountForm();

    expect(wrapper.find('h2').text()).toBe('Scrivi una recensione');
    expect(wrapper.find('.prompt').text()).toBe('Accedi o crea un account per recensire Joker.');
    expect(wrapper.findAll('.prompt a').map((link) => link.text())).toEqual([
      'Accedi',
      'crea un account',
    ]);
  });

  it('does not let owners review their own villain', async () => {
    signIn({ ...client, villain: { id: 4, name: 'Joker', slug: 'joker' } });

    const wrapper = await mountForm();

    expect(wrapper.text()).toContain('This is your villain');
    expect(wrapper.find('form').exists()).toBe(false);
  });

  it('asks unconfirmed accounts to confirm their address', async () => {
    signIn({ ...client, email_verified_at: null });

    const wrapper = await mountForm();

    expect(wrapper.text()).toContain('Confirm your email address');
    expect(wrapper.find('form').exists()).toBe(false);
  });

  it('publishes a new review and tells the page', async () => {
    signIn(client);
    reviewsApi.mine.mockResolvedValue({ data: { data: null } });
    reviewsApi.save.mockResolvedValue({ data: { data: { ...review, stars: 4 } } });
    const wrapper = await mountForm();

    await stars(wrapper)[3].trigger('click');
    await wrapper.find('textarea').setValue('Ruthless.');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(reviewsApi.save).toHaveBeenLastCalledWith(4, { stars: 4, content: 'Ruthless.' });
    expect(wrapper.text()).toContain('Your review is published.');
    expect(wrapper.text()).toContain('Delete review');
    expect(wrapper.emitted('changed')).toHaveLength(1);
  });

  it('asks for the stars before sending', async () => {
    signIn(client);
    reviewsApi.mine.mockResolvedValue({ data: { data: null } });
    reviewsApi.save.mockClear();
    const wrapper = await mountForm();

    await wrapper.find('form').trigger('submit');

    expect(reviewsApi.save).not.toHaveBeenCalled();
    expect(wrapper.find('.error-message').text()).toBe('Choose from 1 to 5 stars.');
  });

  it('opens with the account review, which it changes or deletes', async () => {
    signIn(client);
    reviewsApi.mine.mockResolvedValue({ data: { data: review } });
    reviewsApi.remove.mockResolvedValue({ status: 204, data: null });
    const wrapper = await mountForm();

    expect(wrapper.find('h2').text()).toBe('Your review');
    expect(wrapper.find('textarea').element.value).toBe('Fine.');
    expect(stars(wrapper)[2].attributes('aria-checked')).toBe('true');

    await wrapper
      .findAll('button')
      .find((button) => button.text() === 'Delete review')
      .trigger('click');
    await flushPromises();

    expect(reviewsApi.remove).toHaveBeenLastCalledWith(4);
    expect(wrapper.text()).toContain('Your review is deleted.');
    expect(wrapper.find('textarea').element.value).toBe('');
    expect(wrapper.emitted('changed')).toHaveLength(1);
  });

  it('shows the validation errors of the API', async () => {
    signIn(client);
    reviewsApi.mine.mockResolvedValue({ data: { data: review } });
    reviewsApi.save.mockRejectedValue(
      new HttpError('invalid', {
        status: 422,
        data: {
          errors: { content: ['The content field must not be greater than 1000 characters.'] },
        },
      }),
    );
    const wrapper = await mountForm();

    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.find('.error-message').text()).toContain('1000 characters');
    expect(wrapper.emitted('changed')).toBeUndefined();
  });
});
