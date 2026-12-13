<script setup>
import { computed } from 'vue';

/**
 * Five stars, filled up to `value` (halves included). Screen readers hear the
 * number, not the icons.
 */
const props = defineProps({
  value: { type: Number, required: true },
});

const stars = computed(() =>
  [1, 2, 3, 4, 5].map((star) =>
    props.value >= star
      ? 'fa-solid fa-star'
      : props.value >= star - 0.5
        ? 'fa-solid fa-star-half-stroke'
        : 'fa-regular fa-star',
  ),
);
</script>

<template>
  <span class="star-rating" role="img" :aria-label="`${value} out of 5 stars`">
    <i v-for="(icon, index) in stars" :key="index" :class="icon" aria-hidden="true"></i>
  </span>
</template>

<style scoped lang="scss">
.star-rating {
  display: inline-flex;
  gap: 0.1em;
  color: var(--clr-rating-stars);
  white-space: nowrap;
}
</style>
