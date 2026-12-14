<script setup>
import AccountCard from '@/components/account/AccountCard.vue';

/**
 * The page of an address that leads nowhere: an unknown URL, or a villain
 * that does not exist or is no longer on the showcase. Without a title and a
 * message, it says the page was not found.
 */
defineProps({
  title: { type: String, default: null },
  message: { type: String, default: null },
});
</script>

<template>
  <AccountCard :title="title ?? $t('notFound.title')">
    <p class="message">{{ message ?? $t('notFound.message') }}</p>

    <div class="actions">
      <RouterLink class="btn btn-primary" :to="{ name: 'Home' }">
        {{ $t('notFound.home') }}
      </RouterLink>
      <RouterLink class="btn btn-secondary" :to="{ name: 'AdvancedResearch' }">
        {{ $t('notFound.search') }}
      </RouterLink>
    </div>
  </AccountCard>
</template>

<style scoped lang="scss">
.message {
  margin-bottom: 1.5rem;
  line-height: 1.5;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
}
</style>
