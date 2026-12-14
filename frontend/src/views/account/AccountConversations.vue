<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { conversationsApi } from '@/api/conversations';
import { errorMessage } from '@/api/session';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import ConversationList from '@/components/conversations/ConversationList.vue';
import DashboardPagination from '@/components/dashboard/DashboardPagination.vue';

/**
 * The account's conversations with villains, latest first.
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
      const { data } = await conversationsApi.list(Number(page) || 1);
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
  <AccountCard :title="$t('titles.conversations')" wide>
    <template #subtitle>{{ $t('conversations.accountSubtitle') }}</template>

    <AppLoader v-if="loading && !meta" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <i18n-t
      v-else-if="!conversations.length"
      keypath="conversations.accountEmpty"
      tag="p"
      class="empty"
    >
      <template #link>
        <RouterLink :to="{ name: 'AdvancedResearch' }">{{
          $t('conversations.findOne')
        }}</RouterLink>
      </template>
    </i18n-t>
    <template v-else>
      <ConversationList
        :conversations="conversations"
        side="client"
        link-name="AccountConversation"
        :class="{ refreshing: loading }"
      />
      <DashboardPagination :meta="meta" />
    </template>

    <template #footer>
      <RouterLink :to="{ name: 'AccountHome' }">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        {{ $t('settings.backToAccount') }}
      </RouterLink>
    </template>
  </AccountCard>
</template>

<style scoped lang="scss">
.empty {
  color: var(--clr-text-muted);
  line-height: 1.5;

  a {
    color: var(--clr-accent);
    font-weight: 700;
  }
}

.refreshing {
  opacity: 0.5;
}
</style>
