<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { conversationsApi, counterpartName } from '@/api/conversations';
import { errorMessage } from '@/api/session';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import ConversationThread from '@/components/conversations/ConversationThread.vue';
import NotFound from '@/views/NotFound.vue';

/**
 * One of the account's conversations with a villain: its messages and a box
 * to reply. Opening it marks the villain's replies as read.
 */
const { t } = useI18n();
const route = useRoute();

const conversation = ref(null);
// loading → ready | missing | failed
const state = ref('loading');
const failure = ref('');

const title = computed(() =>
  conversation.value ? counterpartName(conversation.value, 'client') : t('conversations.title'),
);

watch(
  () => route.params.id,
  async (id) => {
    if (!id) return;
    state.value = 'loading';
    try {
      conversation.value = (await conversationsApi.show(id)).data.data;
      state.value = 'ready';
    } catch (error) {
      state.value = error.response?.status === 404 ? 'missing' : 'failed';
      failure.value = errorMessage(error);
    }
  },
  { immediate: true },
);

/** Sends the client's reply, for the thread. */
const send = (body) => conversationsApi.reply(conversation.value.id, body);
</script>

<template>
  <NotFound
    v-if="state === 'missing'"
    :title="$t('conversations.notFoundTitle')"
    :message="$t('conversations.notFoundMessage')"
  />
  <AccountCard v-else :title="title" wide>
    <template v-if="conversation?.villain" #subtitle>
      <RouterLink :to="{ name: 'VillainDetail', params: { slug: conversation.villain.slug } }">
        {{ $t('conversations.villainProfile') }}
      </RouterLink>
    </template>

    <AppLoader v-if="state === 'loading'" />
    <FormAlert v-else-if="state === 'failed'" variant="error">{{ failure }}</FormAlert>
    <ConversationThread v-else :conversation="conversation" side="client" :send="send" />

    <template #footer>
      <RouterLink :to="{ name: 'AccountConversations' }">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        {{ $t('conversations.all') }}
      </RouterLink>
    </template>
  </AccountCard>
</template>

<style scoped lang="scss">
a {
  color: var(--clr-accent);
  font-weight: 700;
}
</style>
