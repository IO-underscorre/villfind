<script setup>
import { computed, ref } from 'vue';
import { dashboardApi, formatDate } from '@/api/dashboard';
import { errorMessage } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';
import StarRating from '@/components/dashboard/StarRating.vue';
import StatTile from '@/components/dashboard/StatTile.vue';

/**
 * The first page of the dashboard: the headline numbers of every section and
 * the latest messages, each leading to its section.
 */
const auth = useAuthStore();

const data = ref(null);
const failure = ref('');

(async () => {
  try {
    const [statistics, messages, reviews, sponsorships] = await Promise.all([
      dashboardApi.statistics(),
      dashboardApi.messages(),
      dashboardApi.reviews(),
      dashboardApi.sponsorships(),
    ]);
    data.value = {
      statistics: statistics.data.data,
      messages: messages.data.data.slice(0, 3),
      messageCount: messages.data.meta.total,
      reviews: reviews.data.summary,
      activeUntil: sponsorships.data.data.active_until,
    };
  } catch (error) {
    failure.value = errorMessage(error);
  }
})();

const views = computed(() => data.value?.statistics.views ?? []);
const previousMonth = computed(() =>
  data.value
    ? new Date(`${data.value.statistics.months.at(-2)}-01T12:00:00`).toLocaleString('en-GB', {
        month: 'long',
      })
    : '',
);
</script>

<template>
  <DashboardPage :title="`Welcome back, ${auth.villain.name}`">
    <template #description>How your villain is doing.</template>
    <template #actions>
      <RouterLink
        class="btn btn-secondary"
        :to="{ name: 'VillainDetail', params: { slug: auth.villain.slug } }"
      >
        See the public profile
      </RouterLink>
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <AppLoader v-else-if="!data" />
    <template v-else>
      <section class="tiles" aria-label="At a glance">
        <RouterLink :to="{ name: 'DashboardStatistics' }" class="tile-link">
          <StatTile
            label="Profile views this month"
            :value="views.at(-1)"
            :previous="views.at(-2)"
            :previous-label="`vs ${previousMonth}`"
          />
        </RouterLink>

        <RouterLink :to="{ name: 'DashboardMessages' }" class="tile-link">
          <StatTile label="Messages received" :value="data.messageCount" />
        </RouterLink>

        <RouterLink :to="{ name: 'DashboardReviews' }" class="tile-link">
          <div class="tile">
            <span class="label">Average rating</span>
            <template v-if="data.reviews.count">
              <span class="value">{{ data.reviews.average.toFixed(1) }}</span>
              <span class="detail">
                <StarRating :value="Math.round(data.reviews.average * 2) / 2" />
                {{ data.reviews.count }} {{ data.reviews.count === 1 ? 'review' : 'reviews' }}
              </span>
            </template>
            <span v-else class="value none">No reviews yet</span>
          </div>
        </RouterLink>

        <RouterLink :to="{ name: 'DashboardSponsorships' }" class="tile-link">
          <div class="tile" :class="{ sponsored: data.activeUntil }">
            <span class="label">Sponsorship</span>
            <template v-if="data.activeUntil">
              <span class="value"><i class="fa-solid fa-crown" aria-hidden="true"></i> Active</span>
              <span class="detail">until {{ formatDate(data.activeUntil, true) }}</span>
            </template>
            <template v-else>
              <span class="value none">Not sponsored</span>
              <span class="detail">Get to the top of the showcase</span>
            </template>
          </div>
        </RouterLink>
      </section>

      <DashboardPanel title="Latest messages">
        <p v-if="!data.messages.length" class="empty">
          No messages yet. Clients write to you from your public profile.
        </p>
        <ul v-else class="latest">
          <li v-for="message in data.messages" :key="message.id">
            <RouterLink :to="{ name: 'DashboardMessage', params: { id: message.id } }">
              <strong>{{ message.full_name }}</strong>
              <span class="excerpt">{{ message.content }}</span>
              <time :datetime="message.sent_at">{{ formatDate(message.sent_at) }}</time>
            </RouterLink>
          </li>
        </ul>
        <RouterLink
          v-if="data.messageCount > data.messages.length"
          :to="{ name: 'DashboardMessages' }"
          class="more"
        >
          All {{ data.messageCount }} messages
          <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </RouterLink>
      </DashboardPanel>
    </template>
  </DashboardPage>
</template>

<style scoped lang="scss">
.tiles {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));
  gap: 1em;
  margin-bottom: 1.4em;
}

.tile-link {
  display: block;
  color: inherit;
  border-radius: 0.8em;
  transition: transform 0.2s;

  &:hover,
  &:focus-visible {
    transform: translateY(-2px);
  }

  > * {
    height: 100%;
  }
}

// The same frame as StatTile, for the two tiles that are not a plain count
.tile {
  display: flex;
  flex-direction: column;
  gap: 0.2em;
  padding: 1.2em 1.4em;
  background-color: var(--clr-surface);
  border-radius: 0.8em;
  box-shadow: 0 4px 20px translucent(var(--clr-brand-primary), 0.08);

  .label {
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }

  .value {
    font-size: $font-size-xl;
    font-weight: 700;
    color: var(--clr-text);
    line-height: 1.2;

    &.none {
      font-size: $font-size-l;
      color: var(--clr-text-muted);
    }
  }

  .detail {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5em;
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }

  &.sponsored .value i {
    color: var(--clr-brand-gold);
  }
}

.latest {
  list-style: none;

  a {
    display: grid;
    grid-template-columns: 10rem minmax(0, 1fr) auto;
    gap: 1em;
    align-items: baseline;
    padding: 0.7em 0;
    border-bottom: 1px solid var(--clr-divider);
    color: inherit;

    &:hover strong,
    &:focus-visible strong {
      text-decoration: underline;
    }
  }

  strong {
    color: var(--clr-heading);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .excerpt {
    color: var(--clr-text-muted);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  time {
    color: var(--clr-text-muted);
    font-size: $font-size-s;
    white-space: nowrap;
  }
}

.more {
  display: inline-flex;
  gap: 0.4em;
  align-items: center;
  margin-top: 1em;
  color: var(--clr-accent);
  font-weight: 700;
}

.empty {
  color: var(--clr-text-muted);
}

@media (max-width: 600px) {
  .latest a {
    grid-template-columns: 1fr auto;

    .excerpt {
      display: none;
    }
  }
}
</style>
