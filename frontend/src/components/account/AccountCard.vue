<script setup>
/**
 * The frame of the account pages: a centered card with a title, an optional
 * subtitle and footer (links to the other account pages).
 */
defineProps({
  title: { type: String, required: true },
  // Room for longer forms (registration)
  wide: { type: Boolean, default: false },
});
</script>

<template>
  <main class="account-page">
    <section class="account-card" :class="{ wide }">
      <h1 class="account-title">{{ title }}</h1>
      <p v-if="$slots.subtitle" class="account-subtitle"><slot name="subtitle" /></p>

      <slot />

      <footer v-if="$slots.footer" class="account-footer">
        <slot name="footer" />
      </footer>
    </section>
  </main>
</template>

<style scoped lang="scss">
.account-page {
  min-height: 75vh;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding: 4em 1em;
  background:
    radial-gradient(
      circle at 15% 20%,
      translucent(var(--clr-brand-secondary), 0.12),
      transparent 40%
    ),
    radial-gradient(
      circle at 85% 80%,
      translucent(var(--clr-brand-tertiary), 0.12),
      transparent 40%
    );
}

.account-card {
  width: 100%;
  max-width: 28rem;
  padding: 2.5em 2em;
  background-color: var(--clr-surface);
  border-radius: 0.8em;
  box-shadow: 0 10px 40px translucent(var(--clr-brand-primary), 0.12);
  border-top: 4px solid var(--clr-brand-secondary);

  &.wide {
    max-width: 44rem;
  }
}

.account-title {
  @include text-clipping;
  font-size: $font-size-xl;
  margin-bottom: 0.3em;
}

.account-subtitle {
  color: var(--clr-text-muted);
  margin-bottom: 1.5em;
  line-height: 1.4;
}

.account-footer {
  margin-top: 1.8em;
  padding-top: 1.2em;
  border-top: 1px solid var(--clr-border);
  color: var(--clr-text-muted);
  font-size: $font-size-s;
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 0.6em;

  :deep(a) {
    color: var(--clr-accent);
    font-weight: 700;

    &:hover {
      text-decoration: underline;
    }
  }
}

@media (max-width: 480px) {
  .account-card {
    padding: 2em 1.2em;
  }
}
</style>
