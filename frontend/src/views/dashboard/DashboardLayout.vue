<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '@/stores/auth';
import SidebarLayout from '@/components/layouts/SidebarLayout.vue';
import { villainImage } from '@/villainMedia';

/**
 * The frame of the dashboard: the villain and the sections in the sidebar,
 * the current section beside it. Sections about the villain stay disabled
 * until it exists (the router sends there the villain page instead).
 */
const { t } = useI18n();
const auth = useAuthStore();

const sections = computed(() =>
  [
    { name: 'Dashboard', key: 'overview', icon: 'fa-solid fa-gauge' },
    { name: 'DashboardVillain', key: 'villain', icon: 'fa-solid fa-mask' },
    { name: 'DashboardConversations', key: 'conversations', icon: 'fa-solid fa-comments' },
    { name: 'DashboardMessages', key: 'messages', icon: 'fa-solid fa-envelope' },
    { name: 'DashboardReviews', key: 'reviews', icon: 'fa-solid fa-star' },
    { name: 'DashboardStatistics', key: 'statistics', icon: 'fa-solid fa-chart-column' },
    { name: 'DashboardSponsorships', key: 'sponsorships', icon: 'fa-solid fa-crown' },
  ].map(({ key, ...section }) => ({
    ...section,
    label: t(`dashboard.sections.${key}`),
    disabled:
      section.name !== 'DashboardVillain' && !auth.villain
        ? t('dashboard.createVillainFirst')
        : false,
  })),
);

const back = computed(() => ({
  to: { name: 'AccountHome' },
  label: t('dashboard.account'),
  icon: 'fa-solid fa-user-gear',
}));
</script>

<template>
  <!-- The user becomes null a moment before the router leaves the page -->
  <SidebarLayout v-if="auth.user" :sections="sections" :label="t('dashboard.label')" :back="back">
    <template #identity>
      <div class="identity">
        <img
          v-if="auth.villain"
          :src="villainImage(auth.villain)"
          alt=""
          class="avatar"
          width="56"
          height="56"
        />
        <div v-else class="avatar empty" aria-hidden="true"><i class="fa-solid fa-mask"></i></div>
        <div class="identity-text">
          <strong>{{ auth.villain?.name ?? t('dashboard.noVillain') }}</strong>
          <small>{{ auth.user.email }}</small>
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
}

.avatar {
  width: 56px;
  height: 56px;
  flex-shrink: 0;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid rgba(#fff, 0.6);

  &.empty {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    background-color: rgba(#fff, 0.15);
  }
}

.identity-text {
  display: flex;
  flex-direction: column;
  min-width: 0;

  strong,
  small {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  small {
    opacity: 0.75;
  }
}
</style>
