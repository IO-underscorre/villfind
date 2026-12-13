<script setup>
/**
 * A white block of a dashboard page, with an optional heading. The danger
 * variant marks actions that cannot be undone.
 */
defineProps({
  title: { type: String, default: '' },
  danger: { type: Boolean, default: false },
});
</script>

<template>
  <section class="dashboard-panel" :class="{ danger }">
    <h2 v-if="title">{{ title }}</h2>
    <p v-if="$slots.description" class="description"><slot name="description" /></p>
    <slot />
  </section>
</template>

<style scoped lang="scss">
.dashboard-panel {
  padding: 1.6em;
  margin-bottom: 1.4em;
  background-color: #fff;
  border-radius: 0.8em;
  box-shadow: 0 4px 20px rgba($clr-brand-primary, 0.08);

  &.danger {
    border: 1px solid rgba($clr-utility-danger, 0.4);
    box-shadow: none;

    h2 {
      color: $clr-utility-danger;
    }
  }
}

h2 {
  font-size: $font-size-l;
  color: $clr-brand-primary;
  margin-bottom: 0.4em;
}

.description {
  color: $clr-neutral-dk;
  line-height: 1.4;
  margin-bottom: 1.2em;
}

@media (max-width: 480px) {
  .dashboard-panel {
    padding: 1.2em;
  }
}
</style>
