<script setup>
import { computed } from 'vue';

/**
 * How many reviews gave each number of stars, 5 down to 1: a name, a bar and
 * the count per row. One hue, since the rows are one measure in a natural
 * order; every count is printed, so nothing depends on the bar alone.
 */
const props = defineProps({
  // { "1": n, …, "5": n }, as the API's review summary gives it
  stars: { type: Object, required: true },
});

const total = computed(() => Object.values(props.stars).reduce((sum, count) => sum + count, 0));
const rows = computed(() =>
  [5, 4, 3, 2, 1].map((value) => {
    const count = props.stars[value] ?? 0;
    return {
      value,
      count,
      share: total.value ? count / total.value : 0,
    };
  }),
);
</script>

<template>
  <ul class="star-distribution" :aria-label="$t('dashboard.reviewsByStars')">
    <li v-for="row in rows" :key="row.value" class="row">
      <span class="name">{{ $t('common.starCount', row.value) }}</span>
      <span
        class="track"
        role="img"
        :aria-label="
          $t('dashboard.reviewShare', {
            reviews: $t('common.reviewCount', row.count),
            share: Math.round(row.share * 100),
          })
        "
      >
        <span v-if="row.count" class="fill" :style="{ width: `${row.share * 100}%` }"></span>
      </span>
      <span class="count">{{ row.count }}</span>
    </li>
  </ul>
</template>

<style scoped lang="scss">
.star-distribution {
  display: flex;
  flex-direction: column;
  gap: 0.6em;
  list-style: none;
}

.row {
  display: grid;
  grid-template-columns: 4.5em 1fr 2.5em;
  align-items: center;
  gap: 0.8em;
  font-size: $font-size-s;
}

.name {
  color: var(--clr-text-muted);
}

// The unfilled track is a lighter step of the bar's own hue
.track {
  height: 12px;
  border-radius: 6px;
  background-color: translucent(var(--clr-brand-secondary), 0.1);
  overflow: hidden;
}

.fill {
  display: block;
  height: 100%;
  min-width: 4px;
  border-radius: 6px;
  background-color: var(--clr-brand-secondary);
}

.count {
  text-align: right;
  font-variant-numeric: tabular-nums;
  color: var(--clr-text);
  font-weight: 700;
}
</style>
