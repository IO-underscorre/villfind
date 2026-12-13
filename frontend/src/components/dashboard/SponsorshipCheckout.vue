<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { dashboardApi, formatHours, formatPrice } from '@/api/dashboard';
import { errorMessage } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';
import DashboardPanel from './DashboardPanel.vue';

/**
 * Pays for one plan with Braintree's drop-in. The card details go from the
 * drop-in straight to Braintree, which returns a one-time nonce; only the
 * nonce reaches the API, which charges the plan's price from the database.
 * Emits `paid` with the new end of the sponsorship, or `cancel`.
 */
const props = defineProps({
  plan: { type: Object, required: true },
});
const emit = defineEmits(['paid', 'cancel']);

const container = ref(null);
const ready = ref(false);
const paying = ref(false);
const failure = ref('');
let instance = null;

onMounted(async () => {
  try {
    // The drop-in is large: it loads only when someone is about to pay
    const [{ data }, { default: dropin }] = await Promise.all([
      dashboardApi.clientToken(),
      import('braintree-web-drop-in'),
    ]);
    instance = await dropin.create({
      authorization: data.data.client_token,
      container: container.value,
    });
    ready.value = true;
  } catch (error) {
    failure.value = error.response
      ? errorMessage(error)
      : 'The payment form could not load. Try again in a moment.';
  }
});

// The drop-in keeps listeners and iframes until it is torn down
onBeforeUnmount(() => instance?.teardown());

async function pay() {
  paying.value = true;
  failure.value = '';

  let nonce;
  try {
    ({ nonce } = await instance.requestPaymentMethod());
  } catch {
    // The drop-in already says what is missing in the card form
    paying.value = false;
    return;
  }

  try {
    const { data } = await dashboardApi.purchase(props.plan.id, nonce);
    emit('paid', data.data.active_until);
  } catch (error) {
    failure.value = errorMessage(error);
    // A nonce is good for one try: the next one needs the card again
    instance.clearSelectedPaymentMethod();
    paying.value = false;
  }
}
</script>

<template>
  <DashboardPanel :title="`${plan.name}: ${formatPrice(plan.price)}`">
    <template #description>
      {{ formatHours(plan.hours) }} at the top of the showcase. Your card is charged once; nothing
      renews by itself.
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <div ref="container" class="dropin"></div>
    <p v-if="!ready && !failure" class="loading">Loading the secure payment form…</p>

    <div class="actions">
      <button class="btn btn-primary" type="button" :disabled="!ready || paying" @click="pay">
        {{ paying ? 'Paying…' : `Pay ${formatPrice(plan.price)}` }}
      </button>
      <button class="btn btn-ghost" type="button" :disabled="paying" @click="emit('cancel')">
        Cancel
      </button>
    </div>
  </DashboardPanel>
</template>

<style scoped lang="scss">
.dropin {
  max-width: 34rem;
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

  .btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }
}
</style>
