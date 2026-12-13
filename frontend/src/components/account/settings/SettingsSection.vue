<script setup>
/**
 * One block of the account settings page: a heading, what it is for, then
 * its form. The danger variant marks actions that cannot be undone.
 */
defineProps({
  id: { type: String, required: true },
  title: { type: String, required: true },
  danger: { type: Boolean, default: false },
});
</script>

<template>
  <section class="settings-section" :class="{ danger }" :aria-labelledby="`${id}-title`">
    <h2 :id="`${id}-title`">{{ title }}</h2>
    <p v-if="$slots.description" class="description"><slot name="description" /></p>
    <slot />
  </section>
</template>

<style scoped lang="scss">
.settings-section {
  padding: 1.6em 0;
  border-top: 1px solid var(--clr-border);

  &:first-of-type {
    border-top: none;
    padding-top: 0.4em;
  }

  &.danger {
    margin-top: 0.8em;
    padding: 1.4em;
    border: 1px solid translucent(var(--clr-danger), 0.4);
    border-radius: 0.8em;

    h2 {
      color: var(--clr-danger);
    }
  }
}

h2 {
  font-size: $font-size-l;
  color: var(--clr-heading);
  margin-bottom: 0.3em;
}

.description {
  color: var(--clr-text-muted);
  line-height: 1.4;
  margin-bottom: 1.2em;
}
</style>
