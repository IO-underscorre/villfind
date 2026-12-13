<script setup>
import AccountCard from '@/components/account/AccountCard.vue';

/**
 * The page of an address that leads nowhere: an unknown URL, or a villain
 * that does not exist or is no longer on the showcase.
 */
defineProps({
  title: { type: String, default: 'Page not found' },
  message: {
    type: String,
    default: 'There is nothing at this address. It may have moved, or the link may be mistyped.',
  },
});
</script>

<template>
  <AccountCard :title="title">
    <p class="message">{{ message }}</p>

    <div class="actions">
      <RouterLink class="btn btn-primary" :to="{ name: 'Home' }">Go to the home page</RouterLink>
      <RouterLink class="btn btn-secondary" :to="{ name: 'AdvancedResearch' }">
        Search the villains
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
