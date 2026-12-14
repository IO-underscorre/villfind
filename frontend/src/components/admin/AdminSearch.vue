<script setup>
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';

/**
 * The search box above an admin list: searching puts the words in the
 * address (?search=…) and goes back to the first page. Other filters of the
 * list go in the "filters" slot.
 */
defineProps({
  placeholder: { type: String, required: true },
});

const route = useRoute();
const router = useRouter();

const search = ref(route.query.search ?? '');
watch(
  () => route.query.search,
  (value) => {
    search.value = value ?? '';
  },
);

/** Puts the search in the URL, back on the first page; an empty one is removed. */
function submit() {
  router.push({
    query: { ...route.query, search: search.value.trim() || undefined, page: undefined },
  });
}
</script>

<template>
  <form class="admin-search" role="search" @submit.prevent="submit">
    <input v-model="search" type="search" :placeholder="placeholder" :aria-label="placeholder" />
    <slot name="filters" />
    <button type="submit" class="btn btn-primary btn-small">{{ $t('common.search') }}</button>
  </form>
</template>

<style scoped lang="scss">
.admin-search {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6em;
  margin-bottom: 1.2em;

  input,
  :slotted(select) {
    padding: 0.5em 0.8em;
    border-radius: $btn-border-radius;
    border: 1px solid var(--clr-border);
    background-color: var(--clr-surface);
    color: var(--clr-text);
    font: inherit;
  }

  input {
    flex: 1 1 16rem;
  }
}
</style>
