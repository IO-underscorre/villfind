<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { adminApi } from '@/api/admin';
import { formatDate } from '@/api/dashboard';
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
const route = useRoute();
const router = useRouter();

const { items: villains, meta, loading, failure } = useAdminList(adminApi.villains);

// The villain whose action runs, and what came of it
const working = ref(null);
const notice = ref('');
const actionFailure = ref('');

const statusLabel = (villain) => {
  if (!villain.hidden_at) return 'Visible';
  if (villain.hidden_by_admin) return 'Hidden by an administrator';
  if (villain.owner?.deleted) return 'Account deleted';
  return 'Deleted by its owner';
};

const canRestore = (villain) => villain.hidden_by_admin && !villain.owner?.deleted;

function setStatus(event) {
  router.push({
    query: { ...route.query, status: event.target.value || undefined, page: undefined },
  });
}

async function act(villain, action) {
  working.value = villain.id;
  notice.value = '';
  actionFailure.value = '';
  try {
    const { data } = await (action === 'hide'
      ? adminApi.hideVillain(villain.id)
      : adminApi.restoreVillain(villain.id));
    villains.value = villains.value.map((item) => (item.id === villain.id ? data.data : item));
    notice.value =
      action === 'hide'
        ? `${villain.name} is hidden from the showcase.`
        : `${villain.name} is back on the showcase.`;
  } catch (error) {
    actionFailure.value = errorMessage(error);
  } finally {
    working.value = null;
  }
}
</script>

<template>
  <DashboardPage title="Villains">
    <template #description>
      Hide a villain that breaks the rules: it leaves the showcase and its owner cannot run it.
    </template>

    <AdminSearch placeholder="Search by villain, owner or email">
      <template #filters>
        <select :value="route.query.status ?? ''" aria-label="Status" @change="setStatus">
          <option value="">All villains</option>
          <option value="visible">Visible</option>
          <option value="hidden">Hidden</option>
        </select>
      </template>
    </AdminSearch>

    <FormAlert v-if="notice" variant="success">{{ notice }}</FormAlert>
    <FormAlert v-if="actionFailure" variant="error">{{ actionFailure }}</FormAlert>

    <AppLoader v-if="loading && !meta" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <DashboardPanel v-else-if="!villains.length">
      <p class="empty">No villains match.</p>
    </DashboardPanel>
    <template v-else>
      <DashboardPanel class="table-panel" :class="{ refreshing: loading }">
        <table>
          <thead>
            <tr>
              <th scope="col">Villain</th>
              <th scope="col">Owner</th>
              <th scope="col">Status</th>
              <th scope="col"><span class="visually-hidden">Actions</span></th>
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
                <small>Since {{ formatDate(villain.created_at) }}</small>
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
                  label="Hide"
                  busy-label="Hiding…"
                  danger
                  :busy="working === villain.id"
                  @confirm="act(villain, 'hide')"
                />
                <ConfirmButton
                  v-else-if="canRestore(villain)"
                  label="Restore"
                  busy-label="Restoring…"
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
