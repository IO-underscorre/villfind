<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';

/**
 * The frame of the dashboard and the admin area: a sidebar with who is
 * there (the "identity" slot), the sections and a link back, and the current
 * section beside it. On a narrow screen the sections scroll sideways above
 * the content.
 */
const props = defineProps({
  // { name, label, icon, disabled? }: a route name each; a disabled one is shown greyed
  sections: { type: Array, required: true },
  // The name of the navigation, for screen readers
  label: { type: String, required: true },
  // { to, label, icon }: the link at the bottom of the sidebar
  back: { type: Object, required: true },
});

const route = useRoute();

const links = computed(() =>
  props.sections.map((section) => ({
    ...section,
    // A page inside a section (one message) names it in its meta
    current: (route.meta.section ?? route.name) === section.name,
  })),
);
</script>

<template>
  <div class="sidebar-layout">
    <aside class="sidebar">
      <div class="sidebar-inner">
        <slot name="identity" />

        <nav :aria-label="label">
          <template v-for="link in links" :key="link.name">
            <span v-if="link.disabled" class="nav-item disabled" :title="link.disabled">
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

        <RouterLink :to="back.to" class="nav-item back">
          <i :class="back.icon" aria-hidden="true"></i> {{ back.label }}
        </RouterLink>
      </div>
    </aside>

    <main class="content">
      <slot />
    </main>
  </div>
</template>

<style scoped lang="scss">
.sidebar-layout {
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

  &.back {
    margin-top: auto;
  }
}

.content {
  padding: 2.5em 2em;
  min-width: 0;
}

@media (max-width: 860px) {
  .sidebar-layout {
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

    &.back {
      display: none;
    }
  }

  .content {
    padding: 1.5em 1em;
  }
}
</style>
