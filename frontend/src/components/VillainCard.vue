<script setup>
import { computed } from 'vue';
import { villainImage } from '@/villainMedia';

/**
 * A villain in the lists of the home page and the advanced research: image,
 * name, services, and its stars with the number of reviews, linking to its
 * page.
 */
const props = defineProps({
  villain: {
    type: Object,
    required: true,
  },
});

const image = computed(() => villainImage(props.villain));

// The average of the villain's reviews, from 1 to 5; 0 without reviews
const average = computed(() => {
  const ratings = props.villain.ratings ?? [];
  if (!ratings.length) return 0;
  return ratings.reduce((sum, rating) => sum + rating.value, 0) / ratings.length;
});
</script>

<template>
  <router-link
    v-if="villain"
    class="villain-card"
    :to="{ name: 'VillainDetail', params: { slug: villain.slug } }"
  >
    <img :src="image" :alt="villain.name" class="villain-img" />
    <div class="over"></div>
    <h3 class="villain-name">{{ villain.name }}</h3>
    <div class="villain-info">
      <p v-for="service in villain.services" :key="service.id" class="villain-service">
        {{ service.name }}
      </p>
      <div class="villain-reviews" v-if="villain.ratings && villain.ratings.length">
        <span v-for="star in 5" :key="star" class="star">
          <i
            :class="{
              'fa-solid fa-star': star <= Math.floor(average),
              'fa-solid fa-star-half-stroke': star === Math.ceil(average) && average % 1 !== 0,
              'fa-regular fa-star': star > average,
            }"
          ></i>
        </span>
        <span class="review-count">{{
          $t('villainCard.reviews', { count: villain.ratings.length })
        }}</span>
      </div>
      <div class="villain-reviews" v-else>
        <span v-for="star in 5" :key="star" class="star">
          <i class="fa-regular fa-star"></i>
        </span>
      </div>
    </div>
    <div>
      <router-link
        :to="{ name: 'VillainDetail', params: { slug: villain.slug }, hash: '#contact-villain' }"
        ><button class="btn btn-primary-highlight btn-primary">
          {{ $t('villainCard.contact') }}
        </button></router-link
      >
    </div>
  </router-link>
</template>

<style scoped lang="scss">
.villain-card {
  background-color: var(--clr-bg);
  padding: 20px;
  border-radius: 8px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: space-between;
  position: relative;
  overflow: hidden;
  max-height: 580px;
  border: 5px solid var(--clr-brand-primary);
  transition: box-shadow 0.8s ease-in-out;
  text-align: center;

  .villain-img {
    width: 100%;
    height: auto;
    aspect-ratio: 4 / 5;
    object-fit: cover;
    object-position: top;
    object-position: top;
    border-radius: 8px;
    margin-bottom: 15px;
    overflow: hidden;
  }

  &.highlight {
    .villain-name {
      @include text-clipping-gold;
    }

    .btn-primary-highlight {
      color: black;
      @include gradient-background;

      &:hover {
        background: whitesmoke;
      }
    }

    .villain-reviews .fa-star {
      color: var(--clr-brand-gold-light);
    }

    &:hover {
      box-shadow: inset 0 0 30px var(--clr-brand-gold-light);
    }
  }

  &:hover {
    box-shadow: inset 0 0 25px var(--clr-brand-primary);
  }
}

.villain-name {
  font-size: $font-size-l;
  color: var(--clr-heading);
  padding-bottom: 0.1rem;
  @include text-clipping;
}

.villain-info {
  text-align: center;
  margin-bottom: 15px;
  position: relative;
  font-weight: 700;

  .villain-service {
    font-size: $font-size-m;
    color: var(--clr-text-muted);
    padding: 0.2rem 0;
  }

  .villain-reviews {
    font-size: $font-size-l;
    padding-top: 0.5rem;

    .fa-star {
      color: var(--clr-heading);
      font-size: $font-size-m;
      padding: 0 0.1rem;
      padding-bottom: 0.2em;
    }

    .review-count {
      color: var(--clr-text-muted);
      margin-top: 0.5rem;
      font-size: $font-size-m;
      display: block;
    }
  }
}
</style>
