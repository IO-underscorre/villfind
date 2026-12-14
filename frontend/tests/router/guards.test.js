import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { createPinia, setActivePinia } from 'pinia';
import { i18n } from '@/i18n';
import router from '@/router';
import { useAuthStore } from '@/stores/auth';

const verified = '2026-12-01T10:00:00Z';

/** Sign in as this user (null for a guest) without asking the server. */
function signIn(user) {
  const auth = useAuthStore();
  auth.user = user;
  auth.loaded = true;
}

/** Where the router ends up when asked for this address. */
async function landOn(path) {
  await router.push(path);
  const { name, query } = router.currentRoute.value;
  return { name, query };
}

// jsdom has no scrolling: the router's scrollBehavior would only log about it
beforeAll(() => vi.spyOn(window, 'scrollTo').mockImplementation(() => {}));

beforeEach(async () => {
  i18n.global.locale.value = 'en';
  setActivePinia(createPinia());
  signIn(null);
  await router.push('/');
});

describe('route guards', () => {
  it('lets guests see the showcase', async () => {
    expect(await landOn('/advanced-research/')).toMatchObject({ name: 'AdvancedResearch' });
    expect(await landOn('/villain-details/joker')).toMatchObject({ name: 'VillainDetail' });
  });

  it('sends guests to the login, then back where they were going', async () => {
    expect(await landOn('/dashboard/messages?page=2')).toEqual({
      name: 'AccountLogin',
      query: { redirect: '/dashboard/messages?page=2' },
    });
  });

  it('sends a logged-in user away from the guest pages', async () => {
    signIn({ id: 1, email_verified_at: verified, villain: null });

    expect(await landOn('/account/login')).toMatchObject({ name: 'AccountHome' });
    expect(await landOn('/account/register')).toMatchObject({ name: 'AccountHome' });
  });

  it('keeps the dashboard for verified accounts', async () => {
    signIn({ id: 1, email_verified_at: null, villain: { id: 4 } });

    expect(await landOn('/dashboard')).toMatchObject({ name: 'AccountHome' });
  });

  it('sends an account without a villain to its creation', async () => {
    signIn({ id: 1, email_verified_at: verified, villain: null });

    expect(await landOn('/dashboard/messages')).toMatchObject({ name: 'DashboardVillain' });
    expect(await landOn('/dashboard/villain')).toMatchObject({ name: 'DashboardVillain' });
  });

  it('opens the dashboard for a verified villain', async () => {
    signIn({ id: 1, email_verified_at: verified, villain: { id: 4 } });

    expect(await landOn('/dashboard/statistics')).toMatchObject({ name: 'DashboardStatistics' });
  });

  it('keeps the admin area for verified administrators', async () => {
    expect(await landOn('/admin/villains')).toMatchObject({ name: 'AccountLogin' });

    signIn({ id: 1, email_verified_at: verified, is_admin: false, villain: null });
    expect(await landOn('/admin/villains')).toMatchObject({ name: 'AccountHome' });

    signIn({ id: 1, email_verified_at: null, is_admin: true, villain: null });
    expect(await landOn('/admin/villains')).toMatchObject({ name: 'AccountHome' });

    signIn({ id: 1, email_verified_at: verified, is_admin: true, villain: null });
    expect(await landOn('/admin')).toMatchObject({ name: 'AdminVillains' });
  });

  it('shows the not found page for an unknown address, with its title', async () => {
    expect(await landOn('/no/such/page')).toMatchObject({ name: 'NotFound' });
    expect(document.title).toBe('Page not found · Villfind');
  });

  it('writes the title in the language of the page, also after a change', async () => {
    await landOn('/no/such/page');

    i18n.global.locale.value = 'it';
    await nextTick();
    expect(document.title).toBe('Pagina non trovata · Villfind');
  });
});
