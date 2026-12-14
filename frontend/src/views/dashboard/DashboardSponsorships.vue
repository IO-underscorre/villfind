<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { dashboardApi } from '@/api/dashboard';
import { formatDate, formatHours, formatPrice } from '@/i18n/format';
import { i18n } from '@/i18n';
import { errorMessage } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPagination from '@/components/dashboard/DashboardPagination.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';
import SponsorshipCheckout from '@/components/dashboard/SponsorshipCheckout.vue';

/**
 * Sponsorships: whether the villain is sponsored now, the plans on sale with
 * their checkout, and every purchase made. A customer whose bank took them
 * away to pay comes back here with `?checkout=<session id>`.
 */
const route = useRoute();
const router = useRouter();

const plans = ref([]);
const activeUntil = ref(null);
const orders = ref([]);
const ordersMeta = ref(null);
const loading = ref(true);
const failure = ref('');
const notice = ref('');
const chosenPlan = ref(null);

const isActive = computed(() => Boolean(activeUntil.value));

/** Loads the plans and when the current sponsorship ends. */
async function loadPlans() {
  const { data } = await dashboardApi.sponsorships();
  plans.value = data.data.plans;
  activeUntil.value = data.data.active_until;
}

/** Loads a page of the purchases. */
async function loadOrders(page) {
  const { data } = await dashboardApi.sponsorshipOrders(Number(page) || 1);
  orders.value = data.data;
  ordersMeta.value = data.meta;
}

(async () => {
  try {
    // A returning checkout is recorded first, so the plans and orders include it
    if (route.query.checkout) await returnFromCheckout(String(route.query.checkout));
    await Promise.all([loadPlans(), loadOrders(route.query.page)]);
  } catch (error) {
    failure.value = errorMessage(error);
  } finally {
    loading.value = false;
  }
})();

watch(
  () => route.query.page,
  (page) => loadOrders(page).catch((error) => (failure.value = errorMessage(error))),
);

/** Opens the payment form for the plan and scrolls to it. */
async function choose(plan) {
  notice.value = '';
  failure.value = '';
  chosenPlan.value = plan;
  await nextTick();
  document.getElementById('checkout')?.scrollIntoView({ behavior: 'smooth' });
}

/** After a payment that is recorded: thanks, with the new end date. */
async function paid(until) {
  notice.value = thankYou(until);
  await afterPayment();
  activeUntil.value = until;
}

/** After a payment whose money is still on its way. */
async function pending() {
  notice.value = i18n.global.t('dashboard.sponsorships.pending');
  await afterPayment();
}

/** Closes the payment form and shows the purchases again. */
async function afterPayment() {
  chosenPlan.value = null;
  window.scrollTo({ top: 0, behavior: 'smooth' });
  await loadOrders(1).catch(() => {});
}

/** The thanks for a payment, with the end of the sponsorship. */
const thankYou = (until) =>
  i18n.global.t('dashboard.sponsorships.thankYou', { date: formatDate(until, true) });

/** Says how a checkout went when the customer comes back from their bank. */
async function returnFromCheckout(sessionId) {
  try {
    const { data } = await dashboardApi.checkoutStatus(sessionId);
    if (data.data.paid) {
      notice.value = thankYou(data.data.active_until);
    } else if (data.data.status === 'complete') {
      notice.value = i18n.global.t('dashboard.sponsorships.pending');
    } else {
      failure.value = i18n.global.t('dashboard.sponsorships.notCompleted');
    }
  } catch (error) {
    failure.value = errorMessage(error);
  }

  // Reloading the page must not show the message again
  const query = { ...route.query };
  delete query.checkout;
  router.replace({ query });
}
</script>

<template>
  <DashboardPage :title="$t('titles.sponsorships')">
    <template #description>{{ $t('dashboard.sponsorships.description') }}</template>

    <AppLoader v-if="loading" />
    <FormAlert v-else-if="failure && !plans.length" variant="error">{{ failure }}</FormAlert>
    <template v-else>
      <FormAlert v-if="notice" variant="success">{{ notice }}</FormAlert>
      <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

      <DashboardPanel>
        <p class="status" :class="{ active: isActive }">
          <i
            :class="isActive ? 'fa-solid fa-crown' : 'fa-regular fa-circle'"
            aria-hidden="true"
          ></i>
          <i18n-t v-if="isActive" keypath="dashboard.sponsorships.sponsoredUntil" tag="span">
            <template #sponsored>
              <strong>{{ $t('dashboard.sponsorships.sponsored') }}</strong>
            </template>
            <template #date>
              <time :datetime="activeUntil">{{ formatDate(activeUntil, true) }}</time>
            </template>
          </i18n-t>
          <i18n-t v-else keypath="dashboard.sponsorships.notSponsored" tag="span">
            <template #notSponsored>
              <strong>{{ $t('dashboard.sponsorships.notSponsoredStrong') }}</strong>
            </template>
          </i18n-t>
        </p>
        <p class="hint">
          {{ $t('dashboard.sponsorships.extends') }}
        </p>
      </DashboardPanel>

      <section class="plans" :aria-label="$t('dashboard.sponsorships.plans')">
        <article
          v-for="plan in plans"
          :key="plan.id"
          class="plan"
          :class="{ chosen: chosenPlan?.id === plan.id }"
        >
          <h2>{{ plan.name }}</h2>
          <p class="price">{{ formatPrice(plan.price, plan.currency) }}</p>
          <p class="length">{{ formatHours(plan.hours) }}</p>
          <p class="description">{{ plan.description }}</p>
          <button
            class="btn"
            :class="chosenPlan?.id === plan.id ? 'btn-secondary' : 'btn-primary'"
            type="button"
            :disabled="chosenPlan?.id === plan.id"
            @click="choose(plan)"
          >
            {{
              $t(
                chosenPlan?.id === plan.id
                  ? 'dashboard.sponsorships.chosen'
                  : 'dashboard.sponsorships.choose',
              )
            }}
          </button>
        </article>
      </section>

      <div id="checkout">
        <SponsorshipCheckout
          v-if="chosenPlan"
          :key="chosenPlan.id"
          :plan="chosenPlan"
          @paid="paid"
          @pending="pending"
          @cancel="chosenPlan = null"
        />
      </div>

      <DashboardPanel :title="$t('dashboard.sponsorships.purchases')">
        <p v-if="!orders.length" class="hint">{{ $t('dashboard.sponsorships.noPurchases') }}</p>
        <div v-else class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th scope="col">{{ $t('dashboard.sponsorships.plan') }}</th>
                <th scope="col">{{ $t('dashboard.sponsorships.bought') }}</th>
                <th scope="col">{{ $t('dashboard.sponsorships.ends') }}</th>
                <th scope="col" class="number">{{ $t('dashboard.sponsorships.paid') }}</th>
                <th scope="col">{{ $t('dashboard.sponsorships.transaction') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in orders" :key="order.id">
                <th scope="row">{{ order.plan }}</th>
                <td>{{ formatDate(order.purchased_at, true) }}</td>
                <td>{{ formatDate(order.expires_at, true) }}</td>
                <td class="number">{{ formatPrice(order.price, order.currency) }}</td>
                <td class="transaction">{{ order.transaction_id ?? '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <DashboardPagination v-if="ordersMeta" :meta="ordersMeta" />
      </DashboardPanel>
    </template>
  </DashboardPage>
</template>

<style scoped lang="scss">
.status {
  display: flex;
  align-items: center;
  gap: 0.6em;
  font-size: $font-size-m;
  margin-bottom: 0.4em;

  i {
    color: var(--clr-text-muted);
  }

  &.active i {
    color: var(--clr-brand-gold);
  }
}

.hint {
  color: var(--clr-text-muted);
  font-size: $font-size-s;
}

.plans {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr));
  gap: 1em;
  margin-bottom: 1.4em;
}

.plan {
  display: flex;
  flex-direction: column;
  gap: 0.3em;
  padding: 1.4em;
  background-color: var(--clr-surface);
  border-radius: 0.8em;
  border-top: 4px solid var(--clr-brand-secondary);
  box-shadow: 0 4px 20px translucent(var(--clr-brand-primary), 0.08);

  &.chosen {
    outline: 2px solid var(--clr-brand-secondary);
  }

  h2 {
    font-size: $font-size-l;
    color: var(--clr-heading);
  }

  .price {
    font-size: $font-size-xl;
    font-weight: 700;
  }

  .length {
    color: var(--clr-accent);
    font-weight: 700;
  }

  .description {
    color: var(--clr-text-muted);
    line-height: 1.4;
    flex-grow: 1;
    margin-bottom: 0.8em;
  }
}

.table-wrapper {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  font-size: $font-size-s;

  th,
  td {
    padding: 0.55em 0.8em;
    text-align: left;
    border-bottom: 1px solid var(--clr-divider);
    white-space: nowrap;
  }

  thead th {
    color: var(--clr-heading);
    border-bottom-color: var(--clr-border);
  }

  .number {
    text-align: right;
    font-variant-numeric: tabular-nums;
  }

  .transaction {
    color: var(--clr-text-muted);
    font-family: monospace;
  }
}
</style>
