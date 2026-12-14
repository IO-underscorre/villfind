<script setup>
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { showcaseApi } from '@/api/showcase';
import VillainCard from '@/components/VillainCard.vue';
import HomeJumbotron from '@/components/HomeJumbotron.vue';
import AppLoader from '@/components/common/AppLoader.vue';

/**
 * The home page: the opening search, the sponsored villains, and how hiring a
 * villain works.
 */
const { t } = useI18n();
const villains = ref([]);
const isLoading = ref(true);

// Each step's icon; its title and text are under home.steps.<key>
const howToHireSteps = [
  { key: 'explore', icon: 'fa-solid fa-explosion' },
  { key: 'filter', icon: 'fa-brands fa-searchengin' },
  { key: 'contact', icon: 'fa-solid fa-file-signature' },
  { key: 'negotiate', icon: 'fa-solid fa-coins' },
  { key: 'begin', icon: 'fa-solid fa-play' },
];

// The sponsored villains; without them the section stays empty
onMounted(async () => {
  try {
    villains.value = (await showcaseApi.sponsoredVillains()).data.villains;
  } catch (error) {
    console.error(error);
  } finally {
    isLoading.value = false;
  }
});
</script>

<template>
  <HomeJumbotron />
  <main>
    <div class="content">
      <div class="text-container">
        <h2 class="title">{{ t('home.title') }}</h2>
        <p class="presentation">{{ t('home.intro') }}</p>
      </div>
      <div class="loader" v-if="isLoading">
        <AppLoader />
      </div>
      <div v-else class="section-card">
        <div class="villains-flex">
          <VillainCard
            v-for="(villain, index) in villains"
            :key="index"
            :villain="villain"
            class="highlight"
          />
        </div>
      </div>
      <!-- Info How to hire a villain -->
      <div class="text-container hire" id="how-to">
        <div>
          <h2 v-if="!isLoading" class="title">{{ t('home.howTo') }}</h2>
          <h3 class="presentation">
            <strong>{{ t('home.howToIntro') }}</strong>
          </h3>
        </div>
        <ul>
          <li v-for="step in howToHireSteps" :key="step.key">
            <i :class="step.icon"></i>
            <strong>{{ t(`home.steps.${step.key}.title`) }}</strong>
            <p>{{ t(`home.steps.${step.key}.info`) }}</p>
          </li>
        </ul>
      </div>
    </div>
  </main>
</template>

<style scoped lang="scss">
main {
  padding-top: 9em;

  @media (max-width: 1200px) {
    padding-top: 12em;
  }

  @media (max-width: 840px) {
    padding-top: 15em;
  }

  @media (max-width: 550px) {
    padding-top: 11em;
  }
}

.text-container {
  width: 90%;
  margin: 0 auto;
}

.content,
.section-card {
  width: 100%;
  margin: 0 auto;
}

.title {
  background: var(--grd-brand-lt);
  background-clip: text;
  color: transparent;
  font-size: 2rem;
  text-align: center;
  margin: 50px auto;
}

.presentation {
  margin: 2rem auto 0;
  font-weight: 500;
  font-size: 1.1rem;
  line-height: 1.5rem;
  color: var(--clr-heading);
  text-align: center;
}

ul {
  margin: 3rem 0;
  font-size: 1.1rem;

  strong {
    color: var(--clr-heading);
  }

  li {
    margin: 2rem 0;
  }
}

.villains-flex {
  margin: 0;
  width: 90%;
}

.section-card {
  background: linear-gradient(
    transparent,
    translucent(var(--clr-brand-primary), 0.2),
    translucent(var(--clr-brand-secondary), 0.5),
    translucent(var(--clr-brand-primary), 0.2),
    transparent
  );
  padding: 6rem 0;
  display: flex;
  justify-content: center;
}

.villain-card {
  flex: 0 1 calc(100% / 5 - 2em);
  box-sizing: border-box;
  margin-bottom: 1em;
  cursor: pointer;
  border: solid var(--clr-brand-gold-light) 5px;
  transition: all 0.3s ease;

  // Responsive for smaller screens
  @media (max-width: 1560px) {
    flex: 0 1 calc(100% / 4 - 2em);
  }

  @media (max-width: 1260px) {
    flex: 0 1 calc(100% / 3 - 2em);
  }

  @media (max-width: 980px) {
    flex: 0 1 calc(100% / 2 - 2em);
  }

  @media (max-width: 700px) {
    flex: 0 1 calc(100% - 2em);
  }

  .active {
    color: var(--clr-on-brand);
    background-color: var(--clr-brand-secondary);
  }
}

.hire {
  padding-bottom: 3rem;

  i {
    color: var(--clr-heading);
    font-size: 20px;
    padding-right: 15px;
  }

  strong {
    font-size: 1.1rem;
  }

  p {
    padding: 20px 0 0 35px;
  }
}

@media screen and (max-width: 550px) {
  .hire {
    p {
      font-size: 0.9rem;
    }
  }
}
</style>
