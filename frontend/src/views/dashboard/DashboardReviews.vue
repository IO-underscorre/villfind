<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { dashboardApi } from '@/api/dashboard';
import { formatDate, formatNumber } from '@/i18n/format';
import { errorMessage } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPagination from '@/components/dashboard/DashboardPagination.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';
import StarDistribution from '@/components/dashboard/StarDistribution.vue';
import StarRating from '@/components/dashboard/StarRating.vue';

/**
 * What clients think of the villain: the average and how the stars spread,
 * then every review, newest first. Reviews cannot be deleted.
 */
const route = useRoute();

const reviews = ref([]);
const meta = ref(null);
const summary = ref(null);
const loading = ref(true);
const failure = ref('');

watch(
  () => route.query.page,
  async (page) => {
    loading.value = true;
    failure.value = '';
    try {
      const { data } = await dashboardApi.reviews(Number(page) || 1);
      reviews.value = data.data;
      meta.value = data.meta;
      summary.value = data.summary;
    } catch (error) {
      failure.value = errorMessage(error);
    } finally {
      loading.value = false;
    }
  },
  { immediate: true },
);
</script>

<template>
  <DashboardPage :title="$t('titles.reviews')">
    <template #description>{{ $t('dashboard.reviews.description') }}</template>

    <AppLoader v-if="loading && !summary" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <DashboardPanel v-else-if="!summary.count">
      <p class="empty">
        <i class="fa-regular fa-star" aria-hidden="true"></i>
        {{ $t('dashboard.reviews.empty') }}
      </p>
    </DashboardPanel>
    <template v-else>
      <DashboardPanel>
        <div class="summary">
          <div class="average">
            <span class="label">{{ $t('dashboard.overview.averageRating') }}</span>
            <span class="value">{{
              formatNumber(summary.average, { minimumFractionDigits: 1, maximumFractionDigits: 1 })
            }}</span>
            <StarRating :value="Math.round(summary.average * 2) / 2" />
            <span class="count">{{
              $t('dashboard.reviews.fromCount', {
                reviews: $t('common.reviewCount', summary.count),
              })
            }}</span>
          </div>
          <StarDistribution :stars="summary.stars" class="distribution" />
        </div>
      </DashboardPanel>

      <ul class="review-list" :class="{ refreshing: loading }">
        <li v-for="review in reviews" :key="review.id" class="review">
          <div class="review-head">
            <strong>{{ review.author ?? $t('common.formerClient') }}</strong>
            <span v-if="review.anonymous" class="badge" :title="$t('common.anonymousTitle')">{{
              $t('common.anonymous')
            }}</span>
            <StarRating :value="review.stars" />
            <time :datetime="review.posted_at">{{ formatDate(review.posted_at) }}</time>
          </div>
          <p v-if="review.content" class="content">{{ review.content }}</p>
          <p v-else class="content none">{{ $t('common.noComment') }}</p>
        </li>
      </ul>
      <DashboardPagination :meta="meta" />
    </template>
  </DashboardPage>
</template>

<style scoped lang="scss">
.summary {
  display: grid;
  grid-template-columns: auto 1fr;
  align-items: center;
  gap: 2.5em;
}

.average {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 0.2em;

  .label {
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }

  .value {
    font-size: 3rem;
    font-weight: 700;
    line-height: 1.1;
    color: var(--clr-text);
  }

  .count {
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }
}

// Long bars on a wide screen are hard to compare
.distribution {
  max-width: 30rem;
}

.review-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 0.6em;
  transition: opacity 0.2s;

  &.refreshing {
    opacity: 0.5;
  }
}

.review {
  padding: 1em 1.2em;
  background-color: var(--clr-surface);
  border-radius: 0.6em;
  box-shadow: 0 2px 10px translucent(var(--clr-brand-primary), 0.06);
}

.review-head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.4em 1em;
  margin-bottom: 0.4em;

  strong {
    color: var(--clr-heading);
  }

  .badge {
    padding: 0.1em 0.6em;
    border: 1px solid var(--clr-border);
    border-radius: 1em;
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }

  time {
    margin-left: auto;
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }
}

.content {
  line-height: 1.5;
  white-space: pre-line;

  &.none {
    color: var(--clr-text-muted);
    font-style: italic;
  }
}

.empty {
  color: var(--clr-text-muted);
  display: flex;
  gap: 0.6em;
  align-items: center;
}

@media (max-width: 600px) {
  .summary {
    grid-template-columns: 1fr;
    gap: 1.5em;
  }
}
</style>
