<script setup>
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { dashboardApi } from '@/api/dashboard';
import { errorMessage } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';
import DeleteVillain from '@/components/dashboard/DeleteVillain.vue';
import VillainForm from '@/components/dashboard/VillainForm.vue';

/**
 * The villain's profile: the form that creates it, when the account has none,
 * or edits it, and the way to delete it. A villain an administrator hid can
 * be neither edited nor replaced: the page says so instead.
 */
const { t } = useI18n();
const auth = useAuthStore();

const villain = ref(null);
const loading = ref(true);
const failure = ref('');
const notice = ref('');
// A new key mounts a fresh form, filled from the saved villain
const formKey = ref(0);

onMounted(async () => {
  if (auth.villain) {
    try {
      villain.value = (await dashboardApi.villain()).data.data;
    } catch (error) {
      failure.value = errorMessage(error);
    }
  }
  loading.value = false;
});

/** After a save: the notice, a fresh form, and the session's villain updated. */
async function saved(data) {
  notice.value = villain.value
    ? t('dashboard.villain.saved')
    : t('dashboard.villain.created', { name: data.name });
  villain.value = data;
  formKey.value++;
  // The sidebar and the account page show the villain from the session
  await auth.fetchUser();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

/** After the deletion: the notice and an empty form to create a villain again. */
async function deleted() {
  notice.value = t('dashboard.villain.deleted');
  villain.value = null;
  formKey.value++;
  await auth.fetchUser();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
  <DashboardPage v-if="auth.user.villain_hidden" :title="t('dashboard.villain.hiddenTitle')">
    <FormAlert variant="info">{{ t('dashboard.villain.hidden') }}</FormAlert>
  </DashboardPage>
  <DashboardPage v-else :title="villain ? villain.name : t('dashboard.villain.create')">
    <template #description>
      {{ t(villain ? 'dashboard.villain.editDescription' : 'dashboard.villain.createDescription') }}
    </template>
    <template v-if="villain" #actions>
      <RouterLink
        class="btn btn-secondary"
        :to="{ name: 'VillainDetail', params: { slug: villain.slug } }"
      >
        {{ t('dashboard.overview.publicProfile') }}
      </RouterLink>
    </template>

    <AppLoader v-if="loading" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <template v-else>
      <FormAlert v-if="notice" variant="success">{{ notice }}</FormAlert>

      <DashboardPanel>
        <VillainForm :key="formKey" :villain="villain" @submitting="notice = ''" @saved="saved" />
      </DashboardPanel>

      <DeleteVillain v-if="villain" :name="villain.name" @deleted="deleted" />
    </template>
  </DashboardPage>
</template>
