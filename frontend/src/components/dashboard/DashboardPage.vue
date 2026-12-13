<script setup>
/**
 * The frame of a dashboard page: its title, what it is for, actions on the
 * right, then the content.
 */
defineProps({
  title: { type: String, required: true },
});
</script>

<template>
  <div class="dashboard-page">
    <header class="page-header">
      <div>
        <h1>{{ title }}</h1>
        <p v-if="$slots.description" class="description"><slot name="description" /></p>
      </div>
      <div v-if="$slots.actions" class="actions"><slot name="actions" /></div>
    </header>

    <slot />
  </div>
</template>

<style scoped lang="scss">
.page-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: flex-end;
  gap: 1em;
  margin-bottom: 1.6em;

  h1 {
    @include text-clipping;
    font-size: $font-size-xl;
    margin-bottom: 0.2em;
  }
}

.description {
  color: var(--clr-text-muted);
  line-height: 1.4;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6em;
}
</style>
