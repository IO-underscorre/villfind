<script setup>
import { computed } from 'vue';
import { formatNumber } from '@/i18n/format';

/**
 * A headline number: its label, the value, and how it moved since the
 * previous period. More is better for every measure the dashboard shows, so a
 * rise is good news; the arrow and the words carry it, not the color alone.
 */
const props = defineProps({
  label: { type: String, required: true },
  value: { type: Number, required: true },
  previous: { type: Number, default: null },
  // The previous period, for the delta: "vs November"
  previousLabel: { type: String, default: '' },
});

const delta = computed(() => {
  if (props.previous === null) return null;

  const difference = props.value - props.previous;
  if (difference === 0) return { kind: 'flat', icon: 'fa-solid fa-minus', text: 'no change' };

  return {
    kind: difference > 0 ? 'up' : 'down',
    icon: difference > 0 ? 'fa-solid fa-arrow-up' : 'fa-solid fa-arrow-down',
    text: `${difference > 0 ? '+' : '−'}${formatNumber(Math.abs(difference))}`,
  };
});
</script>

<template>
  <div class="stat-tile">
    <span class="label">{{ label }}</span>
    <span class="value">{{ formatNumber(value) }}</span>
    <span v-if="delta" class="delta" :class="delta.kind">
      <i :class="delta.icon" aria-hidden="true"></i>
      {{ delta.text }} <span class="period">{{ previousLabel }}</span>
    </span>
  </div>
</template>

<style scoped lang="scss">
.stat-tile {
  display: flex;
  flex-direction: column;
  gap: 0.2em;
  padding: 1.2em 1.4em;
  background-color: var(--clr-surface);
  border-radius: 0.8em;
  box-shadow: 0 4px 20px translucent(var(--clr-brand-primary), 0.08);
}

.label {
  color: var(--clr-text-muted);
  font-size: $font-size-s;
}

.value {
  font-size: $font-size-xl;
  font-weight: 700;
  color: var(--clr-text);
  line-height: 1.2;
}

.delta {
  font-size: $font-size-s;
  font-weight: 700;

  &.up {
    color: var(--clr-success);
  }

  &.down {
    color: var(--clr-danger);
  }

  &.flat {
    color: var(--clr-text-muted);
  }

  .period {
    font-weight: 400;
    color: var(--clr-text-muted);
  }
}
</style>
