<script setup>
import { computed } from 'vue';
import { adminApi } from '@/api/admin';
import { formatDate, formatPrice } from '@/api/dashboard';
import { useAdminList } from '@/components/admin/useAdminList';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPagination from '@/components/dashboard/DashboardPagination.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';

/**
 * Every sponsorship order, newest first, with what they earned in all.
 * Read only: refunds go through Stripe's dashboard.
 */
const {
  items: orders,
  meta,
  answer,
  loading,
  failure,
} = useAdminList(({ page }) => adminApi.sponsorships(page));

const summary = computed(() => answer.value?.summary);
</script>

<template>
  <DashboardPage title="Sponsorships">
    <template #description>
      Every sponsorship villains bought. Refunds are made from Stripe's dashboard.
    </template>

    <AppLoader v-if="loading && !meta" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <template v-else>
      <DashboardPanel>
        <dl class="summary">
          <div>
            <dt>Orders</dt>
            <dd>{{ summary.orders }}</dd>
          </div>
          <div>
            <dt>Earned</dt>
            <dd>{{ formatPrice(summary.revenue) }}</dd>
          </div>
          <div>
            <dt>Villains sponsored now</dt>
            <dd>{{ summary.active }}</dd>
          </div>
        </dl>
      </DashboardPanel>

      <DashboardPanel v-if="!orders.length">
        <p class="empty">No sponsorships bought yet.</p>
      </DashboardPanel>
      <template v-else>
        <DashboardPanel class="table-panel" :class="{ refreshing: loading }">
          <table>
            <thead>
              <tr>
                <th scope="col">Villain</th>
                <th scope="col">Plan</th>
                <th scope="col">Bought</th>
                <th scope="col">Ends</th>
                <th scope="col" class="number">Paid</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in orders" :key="order.id">
                <td>
                  <RouterLink
                    v-if="!order.villain.hidden"
                    :to="{ name: 'VillainDetail', params: { slug: order.villain.slug } }"
                    >{{ order.villain.name }}</RouterLink
                  >
                  <template v-else>{{ order.villain.name }} (hidden)</template>
                </td>
                <td>
                  {{ order.plan ?? 'No plan' }}
                  <small v-if="order.active" class="active">Running</small>
                </td>
                <td>
                  {{ formatDate(order.purchased_at, true) }}
                  <small :title="order.transaction_id">{{ order.transaction_id }}</small>
                </td>
                <td>{{ formatDate(order.expires_at, true) }}</td>
                <td class="number">{{ formatPrice(order.price) }}</td>
              </tr>
            </tbody>
          </table>
        </DashboardPanel>
        <DashboardPagination :meta="meta" />
      </template>
    </template>
  </DashboardPage>
</template>

<style scoped lang="scss">
@use '@/components/admin/table';

.summary {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr));
  gap: 1em;

  dt {
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }

  dd {
    font-size: 2rem;
    font-weight: 700;
    color: var(--clr-text);
  }
}

td small.active {
  color: var(--clr-success);
  font-weight: 700;
}
</style>
