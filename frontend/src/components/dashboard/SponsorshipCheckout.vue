<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { dashboardApi } from '@/api/dashboard';
import { formatHours, formatPrice } from '@/i18n/format';
import { i18n } from '@/i18n';
import { errorMessage } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';
import DashboardPanel from './DashboardPanel.vue';

/**
 * Pays for one plan with Stripe's embedded Checkout. The API opens a Checkout
 * Session at the plan's price from the database; Stripe's form, in its own
 * iframe, takes the card and asks the bank for 3D Secure when needed, so no
 * payment detail passes through this page or the API. Once Stripe completes
 * it, the API is asked where the session stands, which records the plan if
 * the webhook has not done it yet.
 * Emits `paid` with the new end of the sponsorship, `pending` when the payment
 * went through but is not on record yet, or `cancel`.
 */
const props = defineProps({
  plan: { type: Object, required: true },
});
const emit = defineEmits(['paid', 'pending', 'cancel']);

const container = ref(null);
const ready = ref(false);
const completing = ref(false);
const failure = ref('');
let checkout = null;
let unmounted = false;

onMounted(async () => {
  try {
    // Stripe.js is loaded from Stripe only when someone is about to pay
    const [{ data }, { loadStripe }] = await Promise.all([
      dashboardApi.startCheckout(props.plan.id),
      import('@stripe/stripe-js'),
    ]);
    const { session_id: sessionId, client_secret: clientSecret, publishable_key: key } = data.data;

    const stripe = await loadStripe(key);
    if (!stripe) throw new Error('Stripe.js did not load');

    const instance = await stripe.createEmbeddedCheckoutPage({
      fetchClientSecret: async () => clientSecret,
      onComplete: () => complete(sessionId),
    });

    // Closed while loading: Stripe allows one embedded checkout at a time
    if (unmounted) return instance.destroy();

    checkout = instance;
    checkout.mount(container.value);
    ready.value = true;
  } catch (error) {
    failure.value = loadFailure(error);
  }
});

onBeforeUnmount(() => {
  unmounted = true;
  checkout?.destroy();
});

/** What to say when the payment form cannot open. */
function loadFailure(error) {
  if (!error.response) return i18n.global.t('dashboard.sponsorships.formFailed');

  // The API explains these itself: payments not set up, Stripe unreachable
  return error.response.data?.reason ? error.response.data.message : errorMessage(error);
}

/** Asks where the completed checkout stands, and emits "paid" or "pending". */
async function complete(sessionId) {
  completing.value = true;

  try {
    const { data } = await dashboardApi.checkoutStatus(sessionId);
    if (data.data.paid) emit('paid', data.data.active_until);
    else emit('pending');
  } catch {
    // Stripe took the payment all the same: the webhook records it
    emit('pending');
  }
}
</script>

<template>
  <DashboardPanel :title="`${plan.name}: ${formatPrice(plan.price, plan.currency)}`">
    <template #description>
      {{ $t('dashboard.sponsorships.checkoutDescription', { duration: formatHours(plan.hours) }) }}
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <div ref="container" class="checkout"></div>
    <p v-if="!ready && !failure" class="loading">
      {{ $t('dashboard.sponsorships.loadingForm') }}
    </p>
    <p v-if="completing" class="loading">{{ $t('dashboard.sponsorships.confirming') }}</p>

    <div v-if="!completing" class="actions">
      <button class="btn btn-ghost" type="button" @click="emit('cancel')">
        {{ $t('common.cancel') }}
      </button>
    </div>
  </DashboardPanel>
</template>

<style scoped lang="scss">
.checkout {
  max-width: 40rem;
  // Stripe's form has its own light background, also in the dark theme
  border-radius: 0.8em;
  overflow: hidden;
}

.loading {
  color: var(--clr-text-muted);
  margin-bottom: 1em;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.8em;
  margin-top: 1em;
}
</style>
