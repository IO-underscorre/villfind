<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { reviewsApi } from '@/api/reviews';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import FormAlert from './account/FormAlert.vue';
import AppLoader from './common/AppLoader.vue';

/**
 * The signed-in account's review of a villain: from 1 to 5 stars and an
 * optional comment, under the account's name. The account writes it once,
 * then changes or deletes it here. Guests are asked to sign in, unconfirmed
 * accounts to confirm their address, and a villain's owner cannot review it.
 *
 * Emits "changed" after every save or deletion, for the page to show the
 * reviews again.
 */
const props = defineProps({
  villainData: {
    type: Object,
    required: true,
  },
});

const emit = defineEmits(['changed']);

const { t } = useI18n();
const auth = useAuthStore();
const route = useRoute();

// The account's review as saved, or null
const saved = ref(null);
const form = reactive({ stars: 0, content: '' });
// loading, ready, saving or deleting
const status = ref('loading');
const errors = ref({});
const failure = ref('');
const notice = ref('');
// The star under the pointer, or the chosen one
const hoverStars = ref(0);

const isOwnVillain = computed(() => auth.villain?.id === props.villainData.id);
const canReview = computed(() => auth.isAuthenticated && auth.isVerified && !isOwnVillain.value);
const busy = computed(() => status.value === 'saving' || status.value === 'deleting');
// Back to this page after signing in
const loginLink = computed(() => ({ name: 'AccountLogin', query: { redirect: route.path } }));

/** Shows the review in the form, or an empty form for null. */
function fill(review) {
  saved.value = review;
  form.stars = review?.stars ?? 0;
  form.content = review?.content ?? '';
  hoverStars.value = form.stars;
}

/** Loads the account's review of the villain, if it wrote one. */
async function loadReview() {
  status.value = 'loading';
  failure.value = '';
  notice.value = '';
  errors.value = {};

  try {
    fill((await reviewsApi.mine(props.villainData.id)).data.data);
  } catch (error) {
    fill(null);
    failure.value = errorMessage(error);
  } finally {
    status.value = 'ready';
  }
}

// The page is public: ask who is signed in, then load the account's review,
// again when another villain opens or the account changes
auth.ensureLoaded();
watch(
  [() => props.villainData.id, canReview],
  ([, allowed]) => {
    if (allowed) loadReview();
  },
  { immediate: true },
);

/** Chooses the stars, clearing the error that asked for them. */
function setStars(star) {
  form.stars = star;
  hoverStars.value = star;
  errors.value = { ...errors.value, stars: undefined };
}

/** Publishes the review, or saves the changes to the one there is. */
async function save() {
  if (!form.stars) {
    errors.value = { stars: [t('review.chooseStars')] };
    return;
  }

  status.value = 'saving';
  failure.value = '';
  notice.value = '';
  errors.value = {};
  const isNew = !saved.value;

  try {
    fill((await reviewsApi.save(props.villainData.id, { ...form })).data.data);
    notice.value = t(isNew ? 'review.published' : 'review.updated');
    emit('changed');
  } catch (error) {
    errors.value = validationErrors(error);
    if (!Object.keys(errors.value).length) failure.value = errorMessage(error);
  } finally {
    status.value = 'ready';
  }
}

/** Deletes the account's review. */
async function remove() {
  status.value = 'deleting';
  failure.value = '';
  notice.value = '';

  try {
    await reviewsApi.remove(props.villainData.id);
    fill(null);
    notice.value = t('review.deleted');
    emit('changed');
  } catch (error) {
    failure.value = errorMessage(error);
  } finally {
    status.value = 'ready';
  }
}
</script>

<template>
  <div class="reviews-container">
    <h2>{{ t(saved ? 'review.yours' : 'review.make') }}</h2>

    <div v-if="!auth.loaded" class="loader"><AppLoader /></div>

    <i18n-t v-else-if="!auth.isAuthenticated" keypath="review.guest" tag="p" class="prompt">
      <template #signIn>
        <RouterLink :to="loginLink">{{ t('common.signIn') }}</RouterLink>
      </template>
      <template #register>
        <RouterLink :to="{ name: 'AccountRegister' }">{{ t('review.register') }}</RouterLink>
      </template>
      <template #name>{{ villainData.name }}</template>
    </i18n-t>

    <i18n-t v-else-if="isOwnVillain" keypath="review.owner" tag="p" class="prompt">
      <template #dashboard>
        <RouterLink :to="{ name: 'DashboardReviews' }">{{ t('review.dashboard') }}</RouterLink>
      </template>
    </i18n-t>

    <p v-else-if="!auth.isVerified" class="prompt">
      {{ t('review.unverified') }}
      <RouterLink :to="{ name: 'AccountHome' }">{{ t('review.sendAgain') }}</RouterLink>
    </p>

    <div v-else-if="status === 'loading'" class="loader"><AppLoader /></div>

    <form v-else @submit.prevent="save" class="review-form" novalidate>
      <FormAlert v-if="notice" variant="success">{{ notice }}</FormAlert>
      <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

      <i18n-t keypath="review.signedAs" tag="p" class="author">
        <template #name>
          <strong>{{ auth.user.name }}</strong>
        </template>
      </i18n-t>

      <div class="form-group">
        <label id="review-stars-label">{{ t('review.stars') }}</label>
        <div class="interactive-stars" role="radiogroup" aria-labelledby="review-stars-label">
          <button
            v-for="star in 5"
            :key="star"
            type="button"
            class="star"
            role="radio"
            :aria-checked="form.stars === star"
            :aria-label="t('common.starCount', star)"
            @mouseover="hoverStars = star"
            @mouseleave="hoverStars = form.stars"
            @click="setStars(star)"
          >
            <i :class="star <= hoverStars ? 'fas fa-star' : 'far fa-star'" aria-hidden="true"></i>
          </button>
        </div>
        <small v-if="errors.stars" class="error-message">{{ errors.stars[0] }}</small>
      </div>

      <div class="form-group">
        <label for="review-content">{{ t('review.comment') }}</label>
        <textarea
          id="review-content"
          rows="6"
          maxlength="1000"
          v-model="form.content"
          :placeholder="t('review.placeholder')"
        ></textarea>
        <small v-if="errors.content" class="error-message">{{ errors.content[0] }}</small>
      </div>

      <div class="actions">
        <button
          v-if="saved"
          type="button"
          class="btn btn-secondary"
          :disabled="busy"
          @click="remove"
        >
          {{ t(status === 'deleting' ? 'common.deleting' : 'review.delete') }}
        </button>
        <button type="submit" class="btn btn-gold" :disabled="busy">
          {{
            t(
              status === 'saving'
                ? 'common.saving'
                : saved
                  ? 'common.saveChanges'
                  : 'review.publish',
            )
          }}
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped lang="scss">
.reviews-container {
  padding: 0 2em;
  max-width: 90%;
  margin: 6em auto;
  background-color: var(--clr-bg);
  border-radius: 10px;

  h2 {
    @include text-clipping-gold;
    font-size: 1.5rem;
    margin-bottom: 20px;
  }
}

.prompt,
.author {
  color: var(--clr-text-muted);
  line-height: 1.5;

  a {
    color: var(--clr-accent);
    font-weight: 700;

    &:hover {
      text-decoration: underline;
    }
  }

  strong {
    color: var(--clr-heading);
  }
}

.author {
  margin-bottom: 20px;
}

.review-form {
  border-radius: 8px;
  background-color: var(--clr-bg);

  .form-group {
    margin-bottom: 20px;

    small.error-message {
      display: block;
      color: var(--clr-danger);
    }

    label {
      font-weight: 700;
      color: var(--clr-text-muted);
    }

    textarea {
      width: 100%;
      padding: 12px;
      margin-top: 5px;
      border-radius: $btn-border-radius;
      border: 1px solid var(--clr-border);
      background-color: var(--clr-bg);
      color: var(--clr-text);
    }
  }

  .interactive-stars {
    padding: 0.4em 0;
    font-size: 1.5rem;

    .star {
      padding: 0 0.1em;
      border: none;
      background: none;
      font-size: inherit;
      cursor: pointer;

      i {
        @include text-clipping-gold;
      }
    }
  }

  .actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.8em;
    margin-bottom: 30px;
  }
}

@media screen and (max-width: 786px) {
  .reviews-container {
    padding: 0 0.5em;
  }
}
</style>
