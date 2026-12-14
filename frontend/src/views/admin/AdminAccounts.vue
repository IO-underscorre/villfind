<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { adminApi } from '@/api/admin';
import { formatDate } from '@/i18n/format';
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
const { t } = useI18n();
const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const { items: accounts, meta, loading, failure } = useAdminList(adminApi.accounts);

const working = ref(null);
const notice = ref('');
const actionFailure = ref('');

/** Shows only administrators, or everyone, back on the first page. */
function setAdminsOnly(event) {
  router.push({
    query: { ...route.query, admins: event.target.checked ? 1 : undefined, page: undefined },
  });
}

/** Grants or revokes the role, and shows the account as it is now. */
async function setAdmin(account, admin) {
  working.value = account.id;
  notice.value = '';
  actionFailure.value = '';
  try {
    const { data } = await adminApi.setAdmin(account.id, admin);
    accounts.value = accounts.value.map((item) => (item.id === account.id ? data.data : item));
    notice.value = t(admin ? 'admin.accounts.granted' : 'admin.accounts.revoked', {
      name: account.name,
    });
  } catch (error) {
    actionFailure.value = errorMessage(error);
  } finally {
    working.value = null;
  }
}
</script>

<template>
  <DashboardPage :title="t('admin.sections.accounts')">
    <template #description>{{ t('admin.accounts.description') }}</template>

    <AdminSearch :placeholder="t('admin.accounts.search')">
      <template #filters>
        <label class="admins-only">
          <input type="checkbox" :checked="Boolean(route.query.admins)" @change="setAdminsOnly" />
          {{ t('admin.accounts.adminsOnly') }}
        </label>
      </template>
    </AdminSearch>

    <FormAlert v-if="notice" variant="success">{{ notice }}</FormAlert>
    <FormAlert v-if="actionFailure" variant="error">{{ actionFailure }}</FormAlert>

    <AppLoader v-if="loading && !meta" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <DashboardPanel v-else-if="!accounts.length">
      <p class="empty">{{ t('admin.accounts.none') }}</p>
    </DashboardPanel>
    <template v-else>
      <DashboardPanel class="table-panel" :class="{ refreshing: loading }">
        <table>
          <thead>
            <tr>
              <th scope="col">{{ t('admin.accounts.account') }}</th>
              <th scope="col">{{ t('admin.villains.villain') }}</th>
              <th scope="col">{{ t('admin.accounts.role') }}</th>
              <th scope="col">
                <span class="visually-hidden">{{ t('admin.actions') }}</span>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="account in accounts" :key="account.id">
              <td>
                {{ account.name }}
                <small>
                  {{ account.email }}
                  <template v-if="!account.verified">{{
                    t('admin.accounts.notConfirmed')
                  }}</template>
                </small>
                <small>{{ t('admin.since', { date: formatDate(account.created_at) }) }}</small>
              </td>
              <td>
                <RouterLink
                  v-if="account.villain"
                  :to="{ name: 'VillainDetail', params: { slug: account.villain.slug } }"
                  >{{ account.villain.name }}</RouterLink
                >
              </td>
              <td>
                <span v-if="account.is_admin" class="role">{{
                  t('admin.accounts.administrator')
                }}</span>
                <template v-else>{{ t('admin.accounts.client') }}</template>
              </td>
              <td class="actions">
                <small v-if="account.id === auth.user.id">{{ t('admin.accounts.you') }}</small>
                <ConfirmButton
                  v-else-if="account.is_admin"
                  :label="t('admin.accounts.revoke')"
                  :busy-label="t('admin.accounts.revoking')"
                  danger
                  :busy="working === account.id"
                  @confirm="setAdmin(account, false)"
                />
                <ConfirmButton
                  v-else
                  :label="t('admin.accounts.grant')"
                  :busy-label="t('admin.accounts.granting')"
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
