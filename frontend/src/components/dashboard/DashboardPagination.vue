<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';

/**
 * Previous and next links for a paginated list of the API (its `meta`). The
 * page lives in the query (?page=2), so back and forward and a reload keep it.
 */
const props = defineProps({
  meta: { type: Object, required: true },
});

const route = useRoute();
/** The current URL on another page; the first has no "page" in the query. */
const pageLink = (page) => ({ query: { ...route.query, page: page > 1 ? page : undefined } });
const hasPages = computed(() => props.meta.last_page > 1);
</script>

<template>
  <nav v-if="hasPages" class="pagination" :aria-label="$t('common.pages')">
    <RouterLink
      v-if="meta.current_page > 1"
      :to="pageLink(meta.current_page - 1)"
      class="btn btn-ghost"
      rel="prev"
    >
      <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ $t('common.newer') }}
    </RouterLink>
    <span class="position">{{
      $t('common.pageOf', { page: meta.current_page, pages: meta.last_page })
    }}</span>
    <RouterLink
      v-if="meta.current_page < meta.last_page"
      :to="pageLink(meta.current_page + 1)"
      class="btn btn-ghost"
      rel="next"
    >
      {{ $t('common.older') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
    </RouterLink>
  </nav>
</template>

<style scoped lang="scss">
.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 1em;
  margin-top: 1.4em;
}

.position {
  color: var(--clr-text-muted);
  font-size: $font-size-s;
}
</style>
