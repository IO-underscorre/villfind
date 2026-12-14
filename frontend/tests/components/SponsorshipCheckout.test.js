import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { loadStripe } from '@stripe/stripe-js';
import { HttpError } from '@/api/http';
import { dashboardApi } from '@/api/dashboard';
import SponsorshipCheckout from '@/components/dashboard/SponsorshipCheckout.vue';

// Each test sets its own answers. The mocks are not reset between tests: after a reset,
// Vitest 5 reports the rejections the component handles as failures of the test.
vi.mock('@/api/dashboard', async (importOriginal) => ({
  ...(await importOriginal()),
  dashboardApi: { startCheckout: vi.fn(), checkoutStatus: vi.fn() },
}));
vi.mock('@stripe/stripe-js', () => ({ loadStripe: vi.fn() }));

const gold = {
  id: 3,
  name: 'Gold',
  price: '5.99',
  currency: 'EUR',
  hours: 72,
  description: 'Three days',
};

/**
 * A fake Stripe.js whose embedded checkout remembers the options it was given,
 * so a test can complete the payment as Stripe would.
 */
function fakeStripe() {
  const checkout = { mount: vi.fn(), destroy: vi.fn(), options: null };
  const stripe = {
    createEmbeddedCheckoutPage: vi.fn(async (options) => {
      checkout.options = options;
      return checkout;
    }),
  };
  loadStripe.mockResolvedValue(stripe);
  return checkout;
}

/** The API opens a checkout for the plan. */
function checkoutOpens() {
  dashboardApi.startCheckout.mockResolvedValue({
    data: {
      data: { session_id: 'cs_test_1', client_secret: 'cs_secret', publishable_key: 'pk_test' },
    },
  });
}

/** The checkout of the Gold plan, once its payment form loaded. */
async function openCheckout() {
  const wrapper = mount(SponsorshipCheckout, { props: { plan: gold } });
  await flushPromises();
  return wrapper;
}

describe('SponsorshipCheckout', () => {
  it("mounts Stripe's checkout for the session the API opened", async () => {
    checkoutOpens();
    const checkout = fakeStripe();

    const wrapper = await openCheckout();

    expect(dashboardApi.startCheckout).toHaveBeenLastCalledWith(3);
    expect(loadStripe).toHaveBeenLastCalledWith('pk_test');
    expect(await checkout.options.fetchClientSecret()).toBe('cs_secret');
    expect(checkout.mount).toHaveBeenCalledWith(wrapper.find('.checkout').element);
    expect(wrapper.text()).not.toContain('Loading the secure payment form');
  });

  it('emits paid with the end of the sponsorship once the API records it', async () => {
    checkoutOpens();
    const checkout = fakeStripe();
    dashboardApi.checkoutStatus.mockResolvedValue({
      data: { data: { status: 'complete', paid: true, active_until: '2026-12-16T10:00:00+00:00' } },
    });

    const wrapper = await openCheckout();
    checkout.options.onComplete();
    await flushPromises();

    expect(dashboardApi.checkoutStatus).toHaveBeenLastCalledWith('cs_test_1');
    expect(wrapper.emitted('paid')).toEqual([['2026-12-16T10:00:00+00:00']]);
  });

  it('emits pending when the money is still on its way', async () => {
    checkoutOpens();
    const checkout = fakeStripe();
    dashboardApi.checkoutStatus.mockResolvedValue({
      data: { data: { status: 'complete', paid: false, active_until: null } },
    });

    const wrapper = await openCheckout();
    checkout.options.onComplete();
    await flushPromises();

    expect(wrapper.emitted('pending')).toHaveLength(1);
    expect(wrapper.emitted('paid')).toBeUndefined();
  });

  it('shows why the API could not open a checkout', async () => {
    dashboardApi.startCheckout.mockRejectedValue(
      new HttpError('unavailable', {
        status: 503,
        data: {
          message: 'Payments are not set up on this server.',
          reason: 'payments-not-configured',
        },
      }),
    );

    const wrapper = await openCheckout();

    expect(wrapper.text()).toContain('Payments are not set up on this server.');
    expect(wrapper.text()).not.toContain('Loading the secure payment form');
  });

  it("destroys Stripe's checkout when it closes", async () => {
    checkoutOpens();
    const checkout = fakeStripe();

    const wrapper = await openCheckout();
    wrapper.unmount();

    expect(checkout.destroy).toHaveBeenCalledOnce();
  });
});
