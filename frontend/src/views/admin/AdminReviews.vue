<script setup>
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { adminApi } from '@/api/admin';
import { formatDate } from '@/i18n/format';
import { errorMessage } from '@/api/session';
import AdminSearch from '@/components/admin/AdminSearch.vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import { useAdminList } from '@/components/admin/useAdminList';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPagination from '@/components/dashboard/DashboardPagination.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';
import StarRating from '@/components/dashboard/StarRating.vue';

/**
 * Every review, newest first: administrators remove the ones that break
 * the rules, for good.
 */
const { t } = useI18n();
const { items: reviews, meta, loading, failure, reload } = useAdminList(adminApi.reviews);

const removing = ref(null);
const notice = ref('');
const actionFailure = ref('');

/** The author's name, or "former client" once the account is gone. */
const authorName = (review) => review.author ?? t('common.formerClient');

/** Deletes the review and loads the page again. */
async function remove(review) {
  removing.value = review.id;
  notice.value = '';
  actionFailure.value = '';
  try {
    await adminApi.removeReview(review.id);
    notice.value = t('admin.reviews.removed', { name: authorName(review) });
    // The next review moves up into the page
    await reload();
  } catch (error) {
    actionFailure.value = errorMessage(error);
  } finally {
    removing.value = null;
  }
}
</script>

<template>
  <DashboardPage :title="t('admin.sections.reviews')">
    <template #description>{{ t('admin.reviews.description') }}</template>

    <AdminSearch :placeholder="t('admin.reviews.search')" />

    <FormAlert v-if="notice" variant="success">{{ notice }}</FormAlert>
    <FormAlert v-if="actionFailure" variant="error">{{ actionFailure }}</FormAlert>

    <AppLoader v-if="loading && !meta" />
    <FormAlert v-else-if="failure" variant="error">{{ failure }}</FormAlert>
    <DashboardPanel v-else-if="!reviews.length">
      <p class="empty">{{ t('admin.reviews.none') }}</p>
    </DashboardPanel>
    <template v-else>
      <ul class="review-list" :class="{ refreshing: loading }">
        <li v-for="review in reviews" :key="review.id" class="review">
          <div class="review-head">
            <strong>{{ authorName(review) }}</strong>
            <span v-if="review.anonymous" class="badge">{{ t('common.anonymous') }}</span>
            <StarRating :value="review.stars" />
            <i18n-t v-if="review.villain" keypath="admin.reviews.on" tag="span" class="about">
              <template #villain>
                <RouterLink
                  v-if="!review.villain.hidden"
                  :to="{ name: 'VillainDetail', params: { slug: review.villain.slug } }"
                  >{{ review.villain.name }}</RouterLink
                >
                <template v-else>{{ t('admin.hidden', { name: review.villain.name }) }}</template>
              </template>
            </i18n-t>
            <time :datetime="review.posted_at">{{ formatDate(review.posted_at) }}</time>
          </div>
          <p v-if="review.content" class="content">{{ review.content }}</p>
          <p v-else class="content none">{{ t('common.noComment') }}</p>
          <div class="actions">
            <ConfirmButton
              :label="t('admin.reviews.remove')"
              :busy-label="t('admin.reviews.removing')"
              danger
              :busy="removing === review.id"
              @confirm="remove(review)"
            />
          </div>
        </li>
      </ul>
      <DashboardPagination :meta="meta" />
    </template>
  </DashboardPage>
</template>

<style scoped lang="scss">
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

  .about {
    color: var(--clr-text-muted);

    a {
      color: var(--clr-accent);
      font-weight: 700;
    }
  }

  time {
    margin-left: auto;
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }
}

.badge {
  padding: 0.1em 0.6em;
  border: 1px solid var(--clr-border);
  border-radius: 1em;
  color: var(--clr-text-muted);
  font-size: $font-size-s;
}

.content {
  line-height: 1.5;
  white-space: pre-line;
  overflow-wrap: anywhere;

  &.none {
    color: var(--clr-text-muted);
    font-style: italic;
  }
}

.actions {
  display: flex;
  justify-content: flex-end;
  margin-top: 0.6em;
}

.empty {
  color: var(--clr-text-muted);
}
</style>
