<script setup>
import { reactive, ref } from 'vue';
import { showcaseApi } from '@/api/showcase';
import AppLoader from './common/AppLoader.vue';

/**
 * The form that reviews a villain: a name, from 1 to 5 stars and an
 * optional comment. Emits the review once saved, for the page to show it.
 */
const props = defineProps({
  villainData: {
    type: Object,
    required: true,
  },
});

const emit = defineEmits(['review-sent']);

const form = reactive({
  full_name: '',
  rating_id: 0,
  content: '',
});
// idle, sending, sent or failed
const status = ref('idle');
const errorStars = ref(false);
// The star under the pointer, or the chosen one
const hoverStars = ref(0);

function setStars(star) {
  form.rating_id = star;
  errorStars.value = false;
}

async function sendReview() {
  if (form.rating_id === 0) {
    errorStars.value = true;
    return;
  }

  const review = { ...form, villain_id: props.villainData.id };
  status.value = 'sending';

  try {
    await showcaseApi.sendReview(review);
    status.value = 'sent';
    emit('review-sent', { ...review, created_at: new Date() });
  } catch (error) {
    console.error(error);
    status.value = 'failed';
  }
}
</script>

<template>
  <div class="review_sent" v-if="status === 'sent'">
    <h1>Your review has been successfully sent</h1>
  </div>
  <div class="loader" v-else-if="status === 'sending'">
    <AppLoader />
  </div>
  <div class="review_error" v-else-if="status === 'failed'">
    <h1>Error: Review not sent!</h1>
    <h4>(Stars are required)</h4>
  </div>
  <div v-else class="reviews-container">
    <h2>Make a review</h2>

    <!-- Form to add a new review -->
    <form @submit.prevent="sendReview" method="POST" class="review-form">
      <div class="form-group">
        <label for="fullName">Full Name: *</label>
        <input
          type="text"
          id="fullName"
          v-model="form.full_name"
          required
          placeholder="Your full name"
        />
      </div>

      <div class="form-group">
        <label for="content">Comment:</label>
        <textarea
          id="content"
          name="content"
          rows="6"
          v-model="form.content"
          placeholder="Your review"
        ></textarea>
      </div>

      <div class="form-group">
        <label>Stars: *</label>
        <div class="interactive-stars" id="star_review">
          <i
            v-for="star in 5"
            :key="star"
            class="star"
            :class="star <= hoverStars ? 'fas fa-star' : 'far fa-star'"
            @mouseover="hoverStars = star"
            @mouseleave="hoverStars = form.rating_id || 0"
            @click="setStars(star)"
          ></i>
        </div>
        <small v-if="errorStars" class="error-message">Minimun stars 1</small>
      </div>

      <button type="submit" class="btn btn-gold">Submit Review</button>
    </form>
  </div>
</template>

<style scoped lang="scss">
.reviews-container {
  padding: 0 2em;
  max-width: 90%;
  margin: 6em auto;
  background-color: $clr-neutral-ltst;
  border-radius: 10px;

  button {
    float: right;
    margin-bottom: 30px;
  }

  h2 {
    @include text-clipping-gold;
    font-size: 1.5rem;
    margin-bottom: 20px;
  }
}

.review-form {
  border-radius: 8px;
  background-color: $clr-neutral-ltst;

  .form-group {
    margin-bottom: 20px;

    small.error-message {
      display: block;
      color: red;
    }

    label {
      font-weight: 700;
      // ??????????????????????????????????
      // color: $clr-brand-secondary;
      color: $clr-neutral-dk;
    }

    input,
    textarea {
      width: 100%;
      padding: 12px;
      margin-top: 5px;
      border-radius: $btn-border-radius;
      border: 1px solid $clr-neutral-lt;
      background-color: $clr-neutral-ltst;
      color: $clr-neutral-dkst;
    }
  }

  .interactive-stars {
    padding: 0.4em 0;
    font-size: 1.5rem;

    .star {
      cursor: pointer;
      transition: color 0.2s;
      @include text-clipping-gold;

      &:hover {
        @include text-clipping-gold;
      }
    }
  }
}

.review_sent {
  @include text-clipping-gold;
  min-height: 50vh;
  display: flex;
  justify-content: center;
  align-items: center;
  width: 100%;
  text-align: center;
}

.review_error {
  text-align: center;
  background: $clr-utility-danger;
  background-clip: text;
  color: transparent;
  margin: 70px 0;
}

@media screen and (max-width: 786px) {
  .reviews-container {
    padding: 0 0.5em;
  }
}
</style>
