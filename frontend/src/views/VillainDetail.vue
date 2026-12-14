<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { showcaseApi } from '@/api/showcase';
import ContactForm from '@/components/ContactForm.vue';
import ConversationStarter from '@/components/ConversationStarter.vue';
import ReviewForm from '@/components/ReviewForm.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import { formatDate } from '@/i18n/format';
import { useAuthStore } from '@/stores/auth';
import NotFound from '@/views/NotFound.vue';
import { villainImage } from '@/villainMedia';

/**
 * A villain's public page: its profile and CV, its reviews and the review
 * form, and a way to write to it, a conversation for verified accounts or
 * the contact form for everyone else.
 */
const route = useRoute();
const auth = useAuthStore();
// The page is public: ask who is signed in, for the forms at the bottom
auth.ensureLoaded();

const villain = ref(null);
// Newest first, as the API sends them
const reviews = ref([]);
// loading → ready | missing (unknown or hidden villain) | failed
const state = ref('loading');
const showCv = ref(false);

const cvUrl = computed(() => villain.value?.cv_url ?? '');
const isOwnVillain = computed(() => auth.villain?.id === villain.value?.id);
// Verified accounts keep a conversation; visitors use the one-off contact form
const canConverse = computed(() => auth.isVerified && !isOwnVillain.value);

/** Loads the villain and its reviews; "missing" for an unknown or hidden one. */
async function loadVillain(slug) {
  state.value = 'loading';
  showCv.value = false;

  try {
    const { data } = await showcaseApi.villain(slug);
    villain.value = data.villain;
    reviews.value = data.reviews;
    state.value = 'ready';
  } catch (error) {
    if (error.response?.status === 404) {
      state.value = 'missing';
    } else {
      console.error(error);
      state.value = 'failed';
    }
  }
}

/**
 * Show the reviews again after the account wrote, changed or deleted its own,
 * leaving the rest of the page as it is.
 */
async function refreshReviews() {
  try {
    reviews.value = (await showcaseApi.villain(villain.value.slug)).data.reviews;
  } catch (error) {
    // The form already said the review was saved: the list catches up next time
    console.error(error);
  }
}

// A link to another villain reuses this page: load the new one. Leaving the
// page clears the slug before the page goes away.
watch(
  () => route.params.slug,
  (slug) => {
    if (slug) loadVillain(slug);
  },
  { immediate: true },
);

/** Downloads the CV, named after the villain. */
function downloadCv() {
  if (!cvUrl.value) return;

  const link = document.createElement('a');
  link.href = cvUrl.value;
  link.download = `${villain.value.name}_CV.pdf`;
  link.click();
}
</script>

<template>
  <div class="loader" v-if="state === 'loading'">
    <AppLoader />
  </div>
  <NotFound
    v-else-if="state === 'missing'"
    :title="$t('villain.notFoundTitle')"
    :message="$t('villain.notFoundMessage')"
  />
  <NotFound
    v-else-if="state === 'failed'"
    :title="$t('villain.failedTitle')"
    :message="$t('villain.failedMessage')"
  />
  <div v-else>
    <div class="cont-detail">
      <h2 class="mb-20">{{ villain.name }}</h2>
      <div class="cont-left">
        <div class="cont-img mb-30">
          <img :src="villainImage(villain)" :alt="villain.name" />
        </div>

        <div class="cont-reviews">
          <h4 class="mb-20">
            <strong>{{ $t('villain.contact') }}</strong>
          </h4>
          <h4 class="mb-10" v-if="villain.contact_email">
            <i class="fa-solid fa-envelope"></i>
            <a :href="`mailto:${villain.contact_email}`">{{ villain.contact_email }}</a>
          </h4>
          <h4 class="mb-10" v-if="villain.phone">
            <i class="fa-solid fa-phone"></i> {{ villain.phone }}
          </h4>
          <h4 class="mb-10">
            <i class="fa-solid fa-earth-americas"></i>
            {{ villain.universe ? villain.universe.name : $t('villain.loadingUniverse') }}
          </h4>
        </div>
        <div class="call-to-action">
          <a href="#contact-villain" class="btn btn-primary">{{ $t('villain.message') }}</a>
          <a href="#review-villain" class="btn btn-gold">{{ $t('villain.review') }}</a>
        </div>
      </div>

      <div class="cont-text">
        <h2 class="mb-20">{{ villain.name }}</h2>
        <div class="wrapper-text">
          <div class="mb-30">
            <h3>{{ $t('villain.skills') }}</h3>
            <ul class="mt-15">
              <li v-for="skill in villain.skills" :key="skill.id">
                <i class="fa-solid fa-hand-sparkles mb-10 m-icon"></i>{{ skill.name }}
              </li>
            </ul>
          </div>
          <div class="mb-30">
            <h3>{{ $t('villain.services') }}</h3>
            <ul class="mt-15">
              <li v-for="service in villain.services" :key="service.id">
                <i class="fa-solid fa-bell-concierge mb-10 m-icon"></i>{{ service.name }}
              </li>
            </ul>
          </div>
        </div>

        <!-- villain cv -->
        <div class="mb-30">
          <h3 class="mb-20">
            <strong>{{ $t('villain.cv') }}</strong>
          </h3>

          <h5 v-if="cvUrl" class="mb-50">
            <button @click="showCv = true" class="btn btn-secondary">
              {{ $t('villain.viewCv') }}
            </button>
          </h5>

          <span v-else>{{ $t('villain.noCv') }}</span>

          <!-- Modal CV -->
          <div v-if="showCv" class="modal-overlay" @click.self="showCv = false">
            <div class="modal-content">
              <iframe :src="cvUrl" width="100%" height="100%" frameborder="0"></iframe>
              <div class="modal-actions">
                <button @click="downloadCv" class="btn download-btn">
                  {{ $t('villain.downloadCv') }}
                </button>
                <button @click="showCv = false" class="btn close-btn">
                  {{ $t('common.close') }}
                </button>
              </div>
            </div>
          </div>
        </div>

        <hr class="mb-20" />
        <h4 class="mb-20">
          <strong>{{ $t('villain.reviews', { name: villain.name }) }}</strong>
        </h4>
        <hr class="mb-20" />
        <div class="cont-reviews">
          <p v-if="!reviews.length" class="no-reviews">{{ $t('villain.noReviews') }}</p>
          <div class="review" v-for="review in reviews" :key="review.id">
            <div>
              <strong>{{ review.author ?? $t('common.formerClient') }}</strong>
              <small v-if="review.anonymous" class="anonymous" :title="$t('common.anonymousTitle')">
                {{ $t('common.anonymous') }}</small
              >
            </div>
            <div>
              <em>{{ formatDate(review.posted_at, true) }}</em>
              <em v-if="review.edited_at"> · {{ $t('villain.edited') }}</em>
            </div>
            <div class="villain-reviews mb-10">
              <span v-for="star in 5" :key="star" class="star">
                {{ star <= review.stars ? '★' : '☆' }}
              </span>
            </div>
            <p class="mb-10" v-if="review.content">
              {{ review.content }}
            </p>
            <hr class="mb-10" />
          </div>
        </div>
      </div>
    </div>
    <template v-if="auth.loaded && !isOwnVillain">
      <ConversationStarter v-if="canConverse" :villainData="villain" id="contact-villain" />
      <ContactForm v-else :villainData="villain" id="contact-villain" />
    </template>
    <ReviewForm :villainData="villain" @changed="refreshReviews" id="review-villain" />
  </div>
</template>

<style scoped lang="scss">
.cont-detail {
  display: flex;
  align-items: flex-start;
  gap: 80px;
  width: 80%;
  margin: 120px auto 40px;
  & > h2 {
    display: none;
  }
  .call-to-action {
    display: none;
  }
  li {
    list-style-type: none;
    padding: 0;
    line-height: 160%;
  }

  h3 {
    background: var(--grd-brand-lt);
    background-clip: text;
    color: transparent;
  }

  .cont-img {
    width: 100%;
    max-width: 560px;
    margin: 0 auto;
    height: auto;
    padding: 20px;
    border-radius: 20px;
    border: 1px solid var(--clr-brand-primary);
    background: var(--grd-brand-dk);

    img {
      background-color: white;
      border-radius: 10px;
      width: 100%;
      height: auto;
      aspect-ratio: 4 / 5;
      object-fit: cover;
      object-position: top;
    }
  }

  .cont-left {
    width: 60%;
  }

  .cont-text {
    flex-grow: 1;

    h2 {
      font-size: 50px;
      @include text-clipping;
      margin-bottom: 5px;
    }

    .cont-reviews {
      height: 200px;
      overflow-y: auto;

      .star {
        @include text-clipping-gold;
      }

      .anonymous {
        margin-left: 0.5em;
        color: var(--clr-text-muted);
      }

      .no-reviews {
        color: var(--clr-text-muted);
      }
    }
  }

  .fa-solid {
    color: var(--clr-heading);
    margin-right: 20px;
  }

  h4,
  h5 {
    font-weight: 200;
  }

  h4 {
    font-size: 20px;

    a {
      color: inherit;
    }
  }

  h5 {
    font-size: 16px;
  }

  .m-icon {
    margin-left: 20px;
  }

  .mt-15 {
    margin-top: $margin-top-15;
  }

  .mb-10 {
    margin-bottom: $margin-bottom-10;
  }

  .mb-20 {
    margin-bottom: $margin-bottom-20;
  }

  .mb-30 {
    margin-bottom: $margin-bottom-30;
  }

  .mb-40 {
    margin-bottom: $margin-bottom-40;
  }

  .mb-50 {
    margin-bottom: $margin-bottom-50;
  }

  strong {
    color: var(--clr-heading);
  }

  em {
    font-size: 12;
  }

  // Villaincv
  .modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.8);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
  }

  .modal-content {
    background-color: var(--clr-bg);
    padding: 1.5rem 1.5rem 5rem 1.5rem;
    width: 80%;
    height: 80%;
    box-shadow: 0 4px 12px translucent(var(--clr-neutral-dkst), 0.3);
    border-radius: 0.5rem;
    position: relative;
    animation: fadeIn 0.5s ease-in-out;
  }

  @keyframes fadeIn {
    from {
      opacity: 0;
      transform: scale(0.3);
    }

    to {
      opacity: 1;
      transform: scale(1);
    }
  }

  .modal-actions {
    display: flex;
    justify-content: space-between;
    padding: 1rem 0;
  }

  .download-btn {
    background-color: var(--clr-success);
    color: var(--clr-on-brand);

    &:hover {
      background-color: color-mix(in srgb, var(--clr-success), white 20%);
    }
  }

  .close-btn {
    background-color: var(--clr-danger);
    color: var(--clr-on-brand);

    &:hover {
      background-color: color-mix(in srgb, var(--clr-danger), white 20%);
    }
  }
}

@media screen and (max-width: 786px) {
  .cont-detail {
    display: block;
    width: 95%;
    & > h2 {
      @include text-clipping;
      width: 100%;
      text-align: center;
      font-size: 3rem;
      @media screen and (max-width: 560px) {
        font-size: 2rem;
      }
    }
    .call-to-action {
      margin: 2em auto;
      display: flex;
      justify-content: space-evenly;
      align-items: center;
      padding-bottom: 10px;
      border-bottom: 1px solid purple;
    }
    .cont-left {
      width: 90%;
      margin: 0 auto;
      text-align: center;
      padding: 0;

      .cont-img {
        padding: 10px;
      }
    }

    .cont-text {
      margin: 25px auto 0px auto;
      width: 90%;
      h2 {
        display: none;
      }

      .wrapper-text {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        @media screen and (max-width: 560px) {
          flex-wrap: wrap;
        }
      }
    }
  }
}
</style>
