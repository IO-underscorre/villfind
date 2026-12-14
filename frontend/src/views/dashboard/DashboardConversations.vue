<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { dashboardApi } from '@/api/dashboard';
import { errorMessage } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import ConversationList from '@/components/conversations/ConversationList.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPagination from '@/components/dashboard/DashboardPagination.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';

/**
 * The conversations clients started with the villain, latest first, with
 * the messages the villain has not read.
 */
const route = useRoute();

const conversations = ref([]);
const meta = ref(null);
const loading = ref(true);
const failure = ref('');

watch(
  () => route.query.page,
  async (page) => {
    loading.value = true;
    failure.value = '';
    try {
      const { data } = await dashboardApi.conversations(Number(page) || 1);
      conversations.value = data.data;
      meta.value = data.meta;
    } catch (error) {
      failure.value = errorMessage(error);
    } finally {
      loading.value = false;
    }
  },
  { immediate: true },
);
</script>

<template>
  <DashboardPage title="Conversations">
    <template #description>
      Clients with an account write to you here, and read your replies.
    </template>

    <AppLoader v-if="loading && !meta" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <DashboardPanel v-else-if="!conversations.length">
      <p class="empty">
        <i class="fa-regular fa-comments" aria-hidden="true"></i>
        No conversations yet. Clients start them from your public profile.
      </p>
    </DashboardPanel>
    <template v-else>
      <ConversationList
        :conversations="conversations"
        side="villain"
        link-name="DashboardConversation"
        :class="{ refreshing: loading }"
      />
      <DashboardPagination :meta="meta" />
    </template>
  </DashboardPage>
</template>

<style scoped lang="scss">
.empty {
  color: var(--clr-text-muted);
  display: flex;
  gap: 0.6em;
  align-items: center;
}

.refreshing {
  opacity: 0.5;
}
</style>
