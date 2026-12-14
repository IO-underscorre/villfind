<script setup>
import { onMounted, reactive, ref, useTemplateRef, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { showcaseApi } from '@/api/showcase';
import VillainCard from '@/components/VillainCard.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import FilterSelector from '@/components/advanced-research/FilterSelector.vue';

/**
 * The advanced research: villains filtered by skill, service, universe,
 * minimum stars and minimum reviews, the sponsored ones first.
 */
const route = useRoute();
const router = useRouter();

// The selection lives in the page's URL (?skill=3&rating=4), so a search can be
// shared and the back button undoes a filter
const selectionFromQuery = (queryField) =>
  route.query[queryField] ? Number(route.query[queryField]) : 0;

/**
 * Each filter: where its criteria come from (a list, or the highest value for
 * the ratings and the reviews), its field in the URL and its current selection.
 */
const filters = reactive({
  skills: {
    load: showcaseApi.skills,
    queryField: 'skill',
    criteria: [],
    temporalSelection: selectionFromQuery('skill'),
  },
  services: {
    load: showcaseApi.services,
    queryField: 'service',
    criteria: [],
    temporalSelection: selectionFromQuery('service'),
  },
  universes: {
    load: showcaseApi.universes,
    queryField: 'universe',
    criteria: [],
    temporalSelection: selectionFromQuery('universe'),
  },
  reviews: {
    load: showcaseApi.maxReviews,
    queryField: 'reviews',
    criteria: 0,
    temporalSelection: selectionFromQuery('reviews'),
  },
  ratings: {
    load: showcaseApi.maxRating,
    queryField: 'rating',
    criteria: 0,
    temporalSelection: selectionFromQuery('rating'),
  },
});

const villains = ref([]);
const isLoadingFirst = ref(true);
const isLoadingVillains = ref(true);

const serviceFilter = useTemplateRef('serviceFilter');
const universeFilter = useTemplateRef('universeFilter');
const skillFilter = useTemplateRef('skillFilter');

// Each answer holds its criteria under one key next to "success"
async function loadFilter(filter) {
  const { data } = await filter.load();
  filter.criteria = data[Object.keys(data).find((key) => key !== 'success')];
}

// The URL's fields as the API names them
const queryToApi = {
  rating: 'rating',
  reviews: 'min_reviews',
  skill: 'skill_id',
  service: 'service_id',
  universe: 'universe_id',
};

/** Searches with the filters of the URL; an error shows no villains. */
async function searchVillains() {
  const params = {};
  for (const [queryField, apiField] of Object.entries(queryToApi)) {
    if (route.query[queryField]) params[apiField] = route.query[queryField];
  }

  isLoadingVillains.value = true;

  try {
    villains.value = (await showcaseApi.searchVillains(params)).data.villains;
  } catch (error) {
    console.error(error);
    villains.value = [];
  } finally {
    isLoadingVillains.value = false;
  }
}

/** Puts a filter in the URL, which runs the search again. */
function updateRouteQuery(paramField, paramValue) {
  router.push({
    name: route.name,
    query: {
      ...route.query,
      [paramField]: paramValue,
    },
  });
}

// Choosing the selected criterion again clears it
function selectFilterFromSelect(filter, selectedId) {
  filter.temporalSelection = filter.temporalSelection === selectedId ? null : selectedId;

  updateRouteQuery(filter.queryField, filter.temporalSelection);
}

/** Clears every filter, in the URL and in the menus. */
async function resetFilter() {
  Object.values(filters).forEach((filter) => {
    filter.temporalSelection = 0;
  });

  // The search follows the URL (see the watcher below)
  await router.push({ name: route.name, query: {} });

  serviceFilter.value.reset();
  universeFilter.value.reset();
  skillFilter.value.reset();
}

// Every change of the URL's filters searches again. Leaving the page clears
// the query before the page goes away: no search then.
watch(
  () => route.query,
  () => {
    if (route.name === 'AdvancedResearch') searchVillains();
  },
  { immediate: true },
);

onMounted(async () => {
  try {
    await Promise.all(Object.values(filters).map(loadFilter));
  } catch (error) {
    console.error(error);
  } finally {
    isLoadingFirst.value = false;
  }
});
</script>

<template>
  <div class="loader" v-if="isLoadingFirst">
    <AppLoader />
  </div>
  <main v-else>
    <aside class="left">
      <h2>{{ $t('research.filters') }}</h2>
      <ul class="filters">
        <!-- AVERAGE RATING FILTER -->
        <li class="filter-section">
          <h3>{{ $t('research.rating') }}</h3>

          <div class="interactive-stars">
            <i
              v-for="star in filters.ratings.criteria"
              :key="star"
              class="star cursor"
              :class="
                star <= filters.ratings.temporalSelection
                  ? 'fa-solid fa-star'
                  : 'fa-regular fa-star'
              "
              @mouseover="filters.ratings.temporalSelection = star"
              @mouseleave="filters.ratings.temporalSelection = Number($route.query.rating) || 0"
              @click="updateRouteQuery(filters.ratings.queryField, star)"
            ></i>
          </div>
        </li>

        <!-- MINIMUN NUMBER OF REVIEWS FILTER -->
        <li class="filter-section">
          <h3>{{ $t('research.minReviews') }}</h3>

          <div class="progress-container">
            <span>0</span>
            <input
              type="range"
              step="1"
              :min="0"
              :max="filters.reviews.criteria"
              v-model="filters.reviews.temporalSelection"
              @change="
                updateRouteQuery(filters.reviews.queryField, filters.reviews.temporalSelection)
              "
            />
            <span>{{ filters.reviews.criteria }}</span>
          </div>
        </li>

        <!-- SERVICE FILTER -->
        <li class="filter-section">
          <h3>{{ $t('research.services') }}</h3>

          <FilterSelector
            ref="serviceFilter"
            :filter="filters.services"
            @update-filter="(id) => selectFilterFromSelect(filters.services, id)"
          />
        </li>

        <!-- UNIVERSE FILTER -->
        <li class="filter-section">
          <h3>{{ $t('research.universes') }}</h3>

          <FilterSelector
            ref="universeFilter"
            :filter="filters.universes"
            @update-filter="(id) => selectFilterFromSelect(filters.universes, id)"
          />
        </li>

        <!-- SKILL FILTER -->
        <li class="filter-section">
          <h3>{{ $t('research.skills') }}</h3>

          <FilterSelector
            ref="skillFilter"
            :filter="filters.skills"
            @update-filter="(id) => selectFilterFromSelect(filters.skills, id)"
          />
        </li>

        <!-- CLEAR FILTERS -->
        <li class="filter-section">
          <button class="btn btn-primary" @click="resetFilter">
            {{ $t('research.clear') }}
          </button>
        </li>
      </ul>
    </aside>

    <div class="right">
      <div class="loader" v-if="isLoadingVillains">
        <AppLoader />
      </div>
      <!-- if="villains.length" -->
      <div v-else>
        <div class="total-villain">
          <h2>{{ $t('research.villains') }}</h2>
          <strong class="villains-count" v-if="villains.length">
            {{ $t('research.results', villains.length) }}
          </strong>
        </div>

        <div class="villains-flex" v-if="villains.length">
          <VillainCard
            v-for="(villain, index) in villains"
            :key="index"
            :villain="villain"
            :class="{ 'sponsored-villain highlight': villain.active_sponsorship }"
          />
        </div>

        <div v-else class="no-villains">
          <strong>{{ $t('research.none') }}</strong>
        </div>
      </div>
    </div>
  </main>
</template>

<style lang="scss" scoped>
main {
  @include display-flex('between', 'start');
  margin-top: 4rem;

  h2 {
    @include text-clipping;
    font-size: $font-size-xl;
  }

  aside {
    flex: 0 0 15rem;
    position: sticky;
    top: 0;
    padding: 1.75rem 0 0 1.75rem;

    h2 {
      margin-bottom: 1rem;
    }

    .filters {
      display: flex;
      flex-direction: column;
      gap: 1.25rem;
      margin-bottom: 1.75rem;

      .filter-section {
        &:nth-child(3) :deep(.filter-selector) {
          button {
            z-index: 15;
          }

          .drop-down {
            z-index: 14;
          }
        }

        &:nth-child(4) :deep(.filter-selector) {
          button {
            z-index: 13;
          }

          .drop-down {
            z-index: 12;
          }
        }

        &:nth-child(5) :deep(.filter-selector) {
          input {
            z-index: 11;
          }

          .drop-down {
            z-index: 10;
          }
        }

        h3 {
          font-size: $font-size-l;
          color: var(--clr-heading);
          margin-bottom: 0.75rem;
        }

        .interactive-stars {
          color: var(--clr-heading);
          @include display-flex('evenly');

          i {
            cursor: pointer;
            font-size: 1.5rem;
          }
        }

        .progress-container {
          display: flex;
          justify-content: center;
          align-items: center;
          gap: 0.5rem;
          color: var(--clr-text-muted);
          line-height: 1;

          input {
            flex-grow: 1;
            -webkit-appearance: none;
            appearance: none;
            height: 2em;
            background-color: transparent;

            &::-webkit-slider-runnable-track {
              height: 0.5em;
              background-color: var(--clr-border);
              border-radius: 0.5em;
            }

            &::-moz-range-track {
              height: 0.5em;
              background-color: var(--clr-border);
              border-radius: 0.5em;
            }

            &::-webkit-slider-thumb {
              -webkit-appearance: none;
              position: relative;
              top: -50%;
              width: 1em;
              height: 1em;
              background-color: var(--clr-brand-primary);
              border-radius: 50%;
              cursor: pointer;
            }

            &::-moz-range-thumb {
              width: 1em;
              height: 1em;
              background-color: var(--clr-brand-primary);
              border-radius: 100%;
              cursor: pointer;
            }

            &:hover {
              &::-webkit-slider-thumb {
                top: -75%;
                width: 1.25em;
                height: 1.25em;
              }

              &::-moz-range-thumb {
                width: 1.25em;
                height: 1.25em;
              }
            }
          }
        }

        button.btn.btn-primary {
          width: 100%;
          margin-top: 0.5rem;
        }
      }
    }
  }

  .right {
    flex: 1 0;
    padding-top: 1.75rem;

    .total-villain {
      margin: 0 1.75rem 1rem 1.75rem;
      @include display-flex('between', 'center');

      .villains-count {
        @include text-clipping;
        text-align: right;
      }
    }

    .villains-flex {
      min-height: 80vh;

      @media (min-width: 1500px) {
        position: static;
        gap: 2em;
      }

      @media (max-width: 1280px) {
        gap: 1em;
        margin: 0 1em;
      }

      @media (max-width: 900px) {
        gap: 1em;
        margin: 0 1em;
      }

      @media (max-width: 700px) {
        gap: 1em;
      }

      .villain-card {
        flex: 0 1 calc(25% - 2em);
        box-sizing: border-box;
        margin-bottom: 20px;
        cursor: pointer;
        transition: all 0.3s ease;

        @media (min-width: 1500px) {
          flex: 0 1 calc(100% / 5 - 2em);
        }

        @media (max-width: 1280px) {
          flex: 0 1 calc(100% / 4 - 2em);
        }

        @media (max-width: 1128px) {
          flex: 0 1 calc(100% / 3 - 1em);
        }

        @media (max-width: 898px) {
          flex: 0 1 calc(100% / 2 - 1em);
        }

        @media (max-width: 898px) {
          flex: 0 1 calc(100% / 2 - 1em);
        }

        @media (max-width: 450px) {
          flex: 0 1 calc(100% - 2em);
        }
      }
    }

    // TO DELETE OR NOT TO DELETE THAT'S THE DILEMMA
    .pagination {
      text-align: center;
      margin-top: 20px;
    }

    // TO DELETE OR NOT TO DELETE THAT'S THE DILEMMA
    .sponsored-villain {
      border: solid var(--clr-brand-gold-light) 4px;
    }

    .no-villains {
      @include display-flex(center, center);
      text-align: center;
      height: auto;
      min-height: 70vh;
      font-size: $font-size-xxl;

      strong {
        @include text-clipping;
      }
    }
  }
}

@media (max-width: 790px) {
  main {
    flex-direction: column;

    aside {
      width: 95%;
      margin: auto;
      padding: 10px;
      position: static;

      .filters {
        flex-flow: row wrap;
        gap: 1rem;
        justify-content: center;

        .filter-section {
          margin: 1rem auto;

          &:nth-child(1),
          &:nth-child(2) {
            flex: 0 0 calc(100% / 2 - 0.5rem);
          }

          &:nth-child(3),
          &:nth-child(4),
          &:nth-child(5) {
            flex: 0 0 calc(100% / 3 - 2rem / 3);
          }

          &:nth-child(6) {
            flex: 0 0 100%;
          }
        }
      }
    }
  }
}

@media (max-width: 590px) {
  main {
    aside {
      .filters {
        gap: 1rem;
        justify-content: center;

        .filter-section {
          margin: 1rem auto;

          &:nth-child(n) {
            flex: 0 0 100%;
          }
        }
      }
    }
  }
}
</style>
