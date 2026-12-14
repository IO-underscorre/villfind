import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { errorMessage } from '@/api/session';

/**
 * A paginated list of the admin API whose page and filters live in the
 * query of the address (?page=2&search=joker), so back, forward and a reload
 * keep them. Loads again whenever the query changes.
 *
 * @param {(query: object) => Promise<{ data: object }>} load asks the API for the list
 * @returns the rows (`items`), the pagination (`meta`), the rest of the answer
 *   (`answer`, for a summary), `loading`, `failure` and `reload()`
 */
export function useAdminList(load) {
  const route = useRoute();

  const items = ref([]);
  const meta = ref(null);
  const answer = ref(null);
  const loading = ref(true);
  const failure = ref('');

  async function reload() {
    loading.value = true;
    failure.value = '';
    try {
      const { data } = await load({ ...route.query, page: Number(route.query.page) || 1 });
      items.value = data.data;
      meta.value = data.meta;
      answer.value = data;
    } catch (error) {
      failure.value = errorMessage(error);
    } finally {
      loading.value = false;
    }
  }

  watch(() => route.query, reload, { immediate: true });

  return { items, meta, answer, loading, failure, reload };
}
