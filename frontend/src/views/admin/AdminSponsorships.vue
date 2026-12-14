<script setup>
import { computed } from 'vue';
import { adminApi } from '@/api/admin';
import { formatDate, formatNumber, formatPrice } from '@/i18n/format';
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
  <DashboardPage :title="$t('admin.sections.sponsorships')">
    <template #description>{{ $t('admin.sponsorships.description') }}</template>

    <AppLoader v-if="loading && !meta" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <template v-else>
      <DashboardPanel>
        <dl class="summary">
          <div>
            <dt>{{ $t('admin.sponsorships.orders') }}</dt>
            <dd>{{ formatNumber(summary.orders) }}</dd>
          </div>
          <div>
            <dt>{{ $t('admin.sponsorships.earned') }}</dt>
            <dd>{{ formatPrice(summary.revenue, summary.currency) }}</dd>
          </div>
          <div>
            <dt>{{ $t('admin.sponsorships.activeNow') }}</dt>
            <dd>{{ formatNumber(summary.active) }}</dd>
          </div>
        </dl>
      </DashboardPanel>

      <DashboardPanel v-if="!orders.length">
        <p class="empty">{{ $t('admin.sponsorships.none') }}</p>
      </DashboardPanel>
      <template v-else>
        <DashboardPanel class="table-panel" :class="{ refreshing: loading }">
          <table>
            <thead>
              <tr>
                <th scope="col">{{ $t('admin.villains.villain') }}</th>
                <th scope="col">{{ $t('dashboard.sponsorships.plan') }}</th>
                <th scope="col">{{ $t('dashboard.sponsorships.bought') }}</th>
                <th scope="col">{{ $t('dashboard.sponsorships.ends') }}</th>
                <th scope="col" class="number">{{ $t('dashboard.sponsorships.paid') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in orders" :key="order.id">
                <td>
                  <template v-if="!order.villain">{{
                    $t('admin.sponsorships.noVillain')
                  }}</template>
                  <RouterLink
                    v-else-if="!order.villain.hidden"
                    :to="{ name: 'VillainDetail', params: { slug: order.villain.slug } }"
                    >{{ order.villain.name }}</RouterLink
                  >
                  <template v-else>{{ $t('admin.hidden', { name: order.villain.name }) }}</template>
                </td>
                <td>
                  {{ order.plan ?? $t('admin.sponsorships.noPlan') }}
                  <small v-if="order.active" class="active">{{
                    $t('admin.sponsorships.running')
                  }}</small>
                </td>
                <td>
                  {{ formatDate(order.purchased_at, true) }}
                  <small :title="order.transaction_id">{{ order.transaction_id }}</small>
                </td>
                <td>{{ formatDate(order.expires_at, true) }}</td>
                <td class="number">{{ formatPrice(order.price, order.currency) }}</td>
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
