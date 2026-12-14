<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { counterpartName } from '@/api/conversations';
import { dashboardApi } from '@/api/dashboard';
import { errorMessage } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import ConversationThread from '@/components/conversations/ConversationThread.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';

/**
 * One conversation with a client: its messages and a box to reply. Opening
 * it marks the client's messages as read.
 */
const { t } = useI18n();
const route = useRoute();

const conversation = ref(null);
const failure = ref('');

const title = computed(() =>
  conversation.value ? counterpartName(conversation.value, 'villain') : t('conversations.title'),
);

watch(
  () => route.params.id,
  async (id) => {
    if (!id) return;
    conversation.value = null;
    failure.value = '';
    try {
      conversation.value = (await dashboardApi.conversation(id)).data.data;
    } catch (error) {
      failure.value =
        error.response?.status === 404 ? t('conversations.doesNotExist') : errorMessage(error);
    }
  },
  { immediate: true },
);

/** Sends the villain's reply, for the thread. */
const send = (body) => dashboardApi.replyToConversation(conversation.value.id, body);
</script>

<template>
  <DashboardPage :title="title">
    <template #actions>
      <RouterLink :to="{ name: 'DashboardConversations' }" class="btn btn-ghost">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        {{ $t('conversations.all') }}
      </RouterLink>
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <AppLoader v-else-if="!conversation" />
    <DashboardPanel v-else>
      <ConversationThread :conversation="conversation" side="villain" :send="send" />
    </DashboardPanel>
  </DashboardPage>
</template>
