<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { adminApi } from '@/api/admin';
import { formatDate } from '@/i18n/format';
import { errorMessage } from '@/api/session';
import AdminSearch from '@/components/admin/AdminSearch.vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import { useAdminList } from '@/components/admin/useAdminList';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPagination from '@/components/dashboard/DashboardPagination.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';

/**
 * Every villain, visible or hidden, with its owner: administrators hide one
 * from the showcase, and bring back one they hid.
 */
const { t } = useI18n();
const route = useRoute();
const router = useRouter();

const { items: villains, meta, loading, failure } = useAdminList(adminApi.villains);

// The villain whose action runs, and what came of it
const working = ref(null);
const notice = ref('');
const actionFailure = ref('');

/** Whether the villain is visible, and if not who hid it. */
const statusLabel = (villain) => {
  if (!villain.hidden_at) return t('admin.villains.visible');
  if (villain.hidden_by_admin) return t('admin.villains.hiddenByAdmin');
  if (villain.owner?.deleted) return t('admin.villains.accountDeleted');
  return t('admin.villains.deletedByOwner');
};

/** Only what an administrator hid comes back, and not once the account is deleted. */
const canRestore = (villain) => villain.hidden_by_admin && !villain.owner?.deleted;

/** Filters by status, back on the first page. */
function setStatus(event) {
  router.push({
    query: { ...route.query, status: event.target.value || undefined, page: undefined },
  });
}

/** Hides or brings back the villain, and shows it as it is now. */
async function act(villain, action) {
  working.value = villain.id;
  notice.value = '';
  actionFailure.value = '';
  try {
    const { data } = await (action === 'hide'
      ? adminApi.hideVillain(villain.id)
      : adminApi.restoreVillain(villain.id));
    villains.value = villains.value.map((item) => (item.id === villain.id ? data.data : item));
    notice.value = t(
      action === 'hide' ? 'admin.villains.hiddenNotice' : 'admin.villains.restoredNotice',
      { name: villain.name },
    );
  } catch (error) {
    actionFailure.value = errorMessage(error);
  } finally {
    working.value = null;
  }
}
</script>

<template>
  <DashboardPage :title="t('admin.sections.villains')">
    <template #description>{{ t('admin.villains.description') }}</template>

    <AdminSearch :placeholder="t('admin.villains.search')">
      <template #filters>
        <select
          :value="route.query.status ?? ''"
          :aria-label="t('admin.villains.status')"
          @change="setStatus"
        >
          <option value="">{{ t('admin.villains.all') }}</option>
          <option value="visible">{{ t('admin.villains.visible') }}</option>
          <option value="hidden">{{ t('admin.villains.hiddenFilter') }}</option>
        </select>
      </template>
    </AdminSearch>

    <FormAlert v-if="notice" variant="success">{{ notice }}</FormAlert>
    <FormAlert v-if="actionFailure" variant="error">{{ actionFailure }}</FormAlert>

    <AppLoader v-if="loading && !meta" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <DashboardPanel v-else-if="!villains.length">
      <p class="empty">{{ t('admin.villains.none') }}</p>
    </DashboardPanel>
    <template v-else>
      <DashboardPanel class="table-panel" :class="{ refreshing: loading }">
        <table>
          <thead>
            <tr>
              <th scope="col">{{ t('admin.villains.villain') }}</th>
              <th scope="col">{{ t('admin.villains.owner') }}</th>
              <th scope="col">{{ t('admin.villains.status') }}</th>
              <th scope="col">
                <span class="visually-hidden">{{ t('admin.actions') }}</span>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="villain in villains" :key="villain.id">
              <td>
                <RouterLink
                  v-if="!villain.hidden_at"
                  :to="{ name: 'VillainDetail', params: { slug: villain.slug } }"
                  >{{ villain.name }}</RouterLink
                >
                <template v-else>{{ villain.name }}</template>
                <small>{{ t('admin.since', { date: formatDate(villain.created_at) }) }}</small>
              </td>
              <td>
                <template v-if="villain.owner">
                  {{ villain.owner.name }}
                  <small>{{ villain.owner.email }}</small>
                </template>
              </td>
              <td>
                <span class="status" :class="{ hidden: villain.hidden_at }">{{
                  statusLabel(villain)
                }}</span>
                <small v-if="villain.hidden_at">{{ formatDate(villain.hidden_at) }}</small>
              </td>
              <td class="actions">
                <ConfirmButton
                  v-if="!villain.hidden_at"
                  :label="t('admin.villains.hide')"
                  :busy-label="t('admin.villains.hiding')"
                  danger
                  :busy="working === villain.id"
                  @confirm="act(villain, 'hide')"
                />
                <ConfirmButton
                  v-else-if="canRestore(villain)"
                  :label="t('admin.villains.restore')"
                  :busy-label="t('admin.villains.restoring')"
                  :busy="working === villain.id"
                  @confirm="act(villain, 'restore')"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </DashboardPanel>
      <DashboardPagination :meta="meta" />
    </template>
  </DashboardPage>
</template>

<style scoped lang="scss">
@use '@/components/admin/table';

.status {
  font-weight: 700;
  color: var(--clr-success);

  &.hidden {
    color: var(--clr-danger);
  }
}
</style>
