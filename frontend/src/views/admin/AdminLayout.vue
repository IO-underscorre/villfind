<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '@/stores/auth';
import SidebarLayout from '@/components/layouts/SidebarLayout.vue';

/**
 * The frame of the admin area, for administrators: its sections in the
 * sidebar, the current one beside it.
 */
const { t } = useI18n();
const auth = useAuthStore();

const sections = computed(() =>
  [
    { name: 'AdminVillains', key: 'villains', icon: 'fa-solid fa-mask' },
    { name: 'AdminReviews', key: 'reviews', icon: 'fa-solid fa-star' },
    { name: 'AdminSponsorships', key: 'sponsorships', icon: 'fa-solid fa-crown' },
    { name: 'AdminAccounts', key: 'accounts', icon: 'fa-solid fa-user-shield' },
  ].map(({ key, ...section }) => ({ ...section, label: t(`admin.sections.${key}`) })),
);

const back = computed(() => ({
  to: { name: 'AccountHome' },
  label: t('dashboard.account'),
  icon: 'fa-solid fa-user-gear',
}));
</script>

<template>
  <!-- The user becomes null a moment before the router leaves the page -->
  <SidebarLayout v-if="auth.user" :sections="sections" :label="t('admin.label')" :back="back">
    <template #identity>
      <div class="identity">
        <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
        <div class="identity-text">
          <strong>{{ t('admin.label') }}</strong>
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
