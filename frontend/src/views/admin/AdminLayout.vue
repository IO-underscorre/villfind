<script setup>
import { useAuthStore } from '@/stores/auth';
import SidebarLayout from '@/components/layouts/SidebarLayout.vue';

/**
 * The frame of the admin area, for administrators: its sections in the
 * sidebar, the current one beside it.
 */
const auth = useAuthStore();

const sections = [
  { name: 'AdminVillains', label: 'Villains', icon: 'fa-solid fa-mask' },
  { name: 'AdminReviews', label: 'Reviews', icon: 'fa-solid fa-star' },
  { name: 'AdminSponsorships', label: 'Sponsorships', icon: 'fa-solid fa-crown' },
  { name: 'AdminAccounts', label: 'Administrators', icon: 'fa-solid fa-user-shield' },
];

const back = {
  to: { name: 'AccountHome' },
  label: 'Account',
  icon: 'fa-solid fa-user-gear',
};
</script>

<template>
  <!-- The user becomes null a moment before the router leaves the page -->
  <SidebarLayout v-if="auth.user" :sections="sections" label="Admin area" :back="back">
    <template #identity>
      <div class="identity">
        <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
        <div class="identity-text">
          <strong>Admin area</strong>
          <small>{{ auth.user.name }}</small>
        </div>
      </div>
    </template>

    <RouterView />
  </SidebarLayout>
</template>

<style scoped lang="scss">
.identity {
  display: flex;
  align-items: center;
  gap: 0.8em;
  padding: 0 0.5em;

  > i {
    font-size: 1.8rem;
  }
}

.identity-text {
  display: flex;
  flex-direction: column;
  min-width: 0;

  small {
    opacity: 0.75;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}
</style>
