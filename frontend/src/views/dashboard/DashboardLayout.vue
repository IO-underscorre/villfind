<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { villainImage } from '@/villainMedia';

/**
 * The frame of the dashboard: a sidebar with the villain and the sections,
 * the current section beside it. Sections about the villain stay disabled
 * until it exists (the router sends there the villain page instead).
 */
const auth = useAuthStore();
const route = useRoute();

const sections = [
  { name: 'Dashboard', label: 'Overview', icon: 'fa-solid fa-gauge' },
  { name: 'DashboardVillain', label: 'My villain', icon: 'fa-solid fa-mask' },
  { name: 'DashboardConversations', label: 'Conversations', icon: 'fa-solid fa-comments' },
  { name: 'DashboardMessages', label: 'Messages', icon: 'fa-solid fa-envelope' },
  { name: 'DashboardReviews', label: 'Reviews', icon: 'fa-solid fa-star' },
  { name: 'DashboardStatistics', label: 'Statistics', icon: 'fa-solid fa-chart-column' },
  { name: 'DashboardSponsorships', label: 'Sponsorships', icon: 'fa-solid fa-crown' },
];

const links = computed(() =>
  sections.map((section) => ({
    ...section,
    disabled: section.name !== 'DashboardVillain' && !auth.villain,
    // A page inside a section (one message) names it in its meta
    current: (route.meta.section ?? route.name) === section.name,
  })),
);
</script>

<template>
  <!-- The user becomes null a moment before the router leaves the page -->
  <div v-if="auth.user" class="dashboard">
    <aside class="sidebar">
      <div class="sidebar-inner">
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
            <strong>{{ auth.villain?.name ?? 'No villain yet' }}</strong>
            <small>{{ auth.user.email }}</small>
          </div>
        </div>

        <nav aria-label="Dashboard">
          <template v-for="link in links" :key="link.name">
            <span v-if="link.disabled" class="nav-item disabled" title="Create your villain first">
              <i :class="link.icon" aria-hidden="true"></i> {{ link.label }}
            </span>
            <RouterLink
              v-else
              :to="{ name: link.name }"
              class="nav-item"
              :class="{ current: link.current }"
              :aria-current="link.current ? 'page' : undefined"
            >
              <i :class="link.icon" aria-hidden="true"></i> {{ link.label }}
            </RouterLink>
          </template>
        </nav>

        <RouterLink :to="{ name: 'AccountHome' }" class="nav-item account">
          <i class="fa-solid fa-user-gear" aria-hidden="true"></i> Account
        </RouterLink>
      </div>
    </aside>

    <main class="content">
      <RouterView />
    </main>
  </div>
</template>

<style scoped lang="scss">
.dashboard {
  display: grid;
  grid-template-columns: 16rem minmax(0, 1fr);
  min-height: 80vh;
  background-color: var(--clr-bg);
}

// The gradient runs the full height of the page; its content stays in view
.sidebar {
  background: var(--grd-brand-dk);
  color: var(--clr-on-brand);
}

.sidebar-inner {
  position: sticky;
  top: 0;
  display: flex;
  flex-direction: column;
  gap: 1.5em;
  min-height: 80vh;
  padding: 2em 1em;
}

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

nav {
  display: flex;
  flex-direction: column;
  gap: 0.25em;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 0.8em;
  padding: 0.7em 0.9em;
  border-radius: $btn-border-radius;
  color: inherit;
  font-weight: 700;
  transition: background-color 0.2s;

  i {
    width: 1.2em;
    text-align: center;
  }

  &:hover,
  &:focus-visible {
    background-color: rgba(#fff, 0.12);
  }

  &.current {
    background-color: var(--clr-surface);
    color: var(--clr-heading);
  }

  &.disabled {
    opacity: 0.5;
    cursor: not-allowed;

    &:hover {
      background: none;
    }
  }

  &.account {
    margin-top: auto;
  }
}

.content {
  padding: 2.5em 2em;
  min-width: 0;
}

@media (max-width: 860px) {
  .dashboard {
    grid-template-columns: 1fr;
  }

  .sidebar-inner {
    position: static;
    min-height: 0;
    padding: 1.2em 1em;
    gap: 1em;
  }

  // The sections scroll sideways above the content
  nav {
    flex-direction: row;
    overflow-x: auto;
  }

  .nav-item {
    white-space: nowrap;

    &.account {
      display: none;
    }
  }

  .content {
    padding: 1.5em 1em;
  }
}
</style>
