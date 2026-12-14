<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { adminApi } from '@/api/admin';
import { formatDate } from '@/api/dashboard';
import { errorMessage } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AdminSearch from '@/components/admin/AdminSearch.vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import { useAdminList } from '@/components/admin/useAdminList';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPagination from '@/components/dashboard/DashboardPagination.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';

/**
 * The accounts, administrators first: an administrator grants the role to
 * another account or takes it away. Nobody changes their own role.
 */
const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const { items: accounts, meta, loading, failure } = useAdminList(adminApi.accounts);

const working = ref(null);
const notice = ref('');
const actionFailure = ref('');

function setAdminsOnly(event) {
  router.push({
    query: { ...route.query, admins: event.target.checked ? 1 : undefined, page: undefined },
  });
}

async function setAdmin(account, admin) {
  working.value = account.id;
  notice.value = '';
  actionFailure.value = '';
  try {
    const { data } = await adminApi.setAdmin(account.id, admin);
    accounts.value = accounts.value.map((item) => (item.id === account.id ? data.data : item));
    notice.value = admin
      ? `${account.name} is now an administrator.`
      : `${account.name} is no longer an administrator.`;
  } catch (error) {
    actionFailure.value = errorMessage(error);
  } finally {
    working.value = null;
  }
}
</script>

<template>
  <DashboardPage title="Administrators">
    <template #description>
      Administrators moderate villains and reviews and follow sponsorships. Grant the role only to
      people you trust.
    </template>

    <AdminSearch placeholder="Search by name or email">
      <template #filters>
        <label class="admins-only">
          <input type="checkbox" :checked="Boolean(route.query.admins)" @change="setAdminsOnly" />
          Administrators only
        </label>
      </template>
    </AdminSearch>

    <FormAlert v-if="notice" variant="success">{{ notice }}</FormAlert>
    <FormAlert v-if="actionFailure" variant="error">{{ actionFailure }}</FormAlert>

    <AppLoader v-if="loading && !meta" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <DashboardPanel v-else-if="!accounts.length">
      <p class="empty">No accounts match.</p>
    </DashboardPanel>
    <template v-else>
      <DashboardPanel class="table-panel" :class="{ refreshing: loading }">
        <table>
          <thead>
            <tr>
              <th scope="col">Account</th>
              <th scope="col">Villain</th>
              <th scope="col">Role</th>
              <th scope="col"><span class="visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="account in accounts" :key="account.id">
              <td>
                {{ account.name }}
                <small>
                  {{ account.email }}
                  <template v-if="!account.verified"> · not confirmed</template>
                </small>
                <small>Since {{ formatDate(account.created_at) }}</small>
              </td>
              <td>
                <RouterLink
                  v-if="account.villain"
                  :to="{ name: 'VillainDetail', params: { slug: account.villain.slug } }"
                  >{{ account.villain.name }}</RouterLink
                >
              </td>
              <td>
                <span v-if="account.is_admin" class="role">Administrator</span>
                <template v-else>Client</template>
              </td>
              <td class="actions">
                <small v-if="account.id === auth.user.id">You</small>
                <ConfirmButton
                  v-else-if="account.is_admin"
                  label="Revoke"
                  busy-label="Revoking…"
                  danger
                  :busy="working === account.id"
                  @confirm="setAdmin(account, false)"
                />
                <ConfirmButton
                  v-else
                  label="Make administrator"
                  busy-label="Granting…"
                  :busy="working === account.id"
                  @confirm="setAdmin(account, true)"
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

.admins-only {
  display: inline-flex;
  align-items: center;
  gap: 0.4em;
  color: var(--clr-text-muted);
}

.role {
  font-weight: 700;
  color: var(--clr-accent);
}
</style>
