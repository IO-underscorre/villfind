<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { dashboardApi } from '@/api/dashboard';
import { formatDate, formatNumber } from '@/i18n/format';
import { errorMessage } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPagination from '@/components/dashboard/DashboardPagination.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';

/**
 * The one-off messages visitors sent through the villain's contact form,
 * newest first. Clients with an account write in conversations instead.
 */
const route = useRoute();

const messages = ref([]);
const meta = ref(null);
const loading = ref(true);
const failure = ref('');

watch(
  () => route.query.page,
  async (page) => {
    loading.value = true;
    failure.value = '';
    try {
      const { data } = await dashboardApi.messages(Number(page) || 1);
      messages.value = data.data;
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
  <DashboardPage :title="$t('titles.messages')">
    <template #description>
      {{ $t('dashboard.messages.description') }}
      <template v-if="meta?.total">{{
        $t('dashboard.messages.total', { count: formatNumber(meta.total) })
      }}</template>
    </template>

    <AppLoader v-if="loading && !meta" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <DashboardPanel v-else-if="!messages.length">
      <p class="empty">
        <i class="fa-regular fa-envelope-open" aria-hidden="true"></i>
        {{ $t('dashboard.messages.empty') }}
      </p>
    </DashboardPanel>
    <template v-else>
      <ul class="message-list" :class="{ refreshing: loading }">
        <li v-for="message in messages" :key="message.id">
          <RouterLink :to="{ name: 'DashboardMessage', params: { id: message.id } }" class="item">
            <div class="item-head">
              <strong>{{ message.full_name }}</strong>
              <time :datetime="message.sent_at">{{ formatDate(message.sent_at, true) }}</time>
            </div>
            <p class="excerpt">{{ message.content }}</p>
          </RouterLink>
        </li>
      </ul>
      <DashboardPagination :meta="meta" />
    </template>
  </DashboardPage>
</template>

<style scoped lang="scss">
.message-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 0.6em;
  transition: opacity 0.2s;

  // While the next page loads, the current one stays, dimmed
  &.refreshing {
    opacity: 0.5;
  }
}

.item {
  display: block;
  padding: 1em 1.2em;
  background-color: var(--clr-surface);
  border-radius: 0.6em;
  border-left: 4px solid transparent;
  box-shadow: 0 2px 10px translucent(var(--clr-brand-primary), 0.06);
  color: inherit;
  transition:
    border-color 0.2s,
    box-shadow 0.2s;

  &:hover,
  &:focus-visible {
    border-left-color: var(--clr-brand-secondary);
    box-shadow: 0 4px 16px translucent(var(--clr-brand-primary), 0.12);
  }
}

.item-head {
  display: flex;
  justify-content: space-between;
  gap: 1em;
  margin-bottom: 0.3em;

  strong {
    color: var(--clr-heading);
  }

  time {
    color: var(--clr-text-muted);
    font-size: $font-size-s;
    white-space: nowrap;
  }
}

.excerpt {
  color: var(--clr-text-muted);
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.empty {
  color: var(--clr-text-muted);
  display: flex;
  gap: 0.6em;
  align-items: center;
}
</style>
