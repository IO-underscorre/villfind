<script setup>
import { onMounted, ref } from 'vue';
import { showcaseApi } from '@/api/showcase';
import VillainCard from '@/components/VillainCard.vue';
import HomeJumbotron from '@/components/HomeJumbotron.vue';
import AppLoader from '@/components/common/AppLoader.vue';

const villains = ref([]);
const isLoading = ref(true);

const howToHireSteps = [
  {
    icon: 'fa-solid fa-explosion',
    title: 'Explore our selection:',
    info: 'Browse the villain profiles and read their descriptions, skills, and reviews to find the one that best fits your needs.',
  },
  {
    icon: 'fa-brands fa-searchengin',
    title: 'Use the search filter:',
    info: "Refine your search based on the specific skills you're looking for, such as sabotage, henchman recruitment, or world domination planning.",
  },
  {
    icon: 'fa-solid fa-file-signature',
    title: 'Contact the chosen villain: ',
    info: "Once you've found your ideal antagonist, click the contact button and fill out the request form, specifying the details of your mission or adventure.",
  },
  {
    icon: 'fa-solid fa-coins',
    title: 'Negotiate the terms: ',
    info: 'After sending your request, the villain will respond with a quote or proposal. You can discuss terms, services, and costs, making sure everything is perfectly planned.',
  },
  {
    icon: 'fa-solid fa-play',
    title: 'Begin the adventure: ',
    info: 'Once the agreement is reached, your villain will get to work. Get ready for an adventure full of chaos and plot twists!',
  },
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
        <h2 class="title">Discover Premium Villains</h2>
        <p class="presentation">
          Welcome to our exclusive selection of sponsored villains! Our antagonists are fearsome and
          iconic, part of a chosen group offering unique services and top-rated reviews. You can't
          go wrong with our premium villains!
        </p>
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
          <h2 v-if="!isLoading" class="title">HOW TO HIRE A VILLAIN</h2>
          <h3 class="presentation">
            <strong>
              Hiring a villain from our roster is easy and straightforward. Follow these steps:
            </strong>
          </h3>
        </div>
        <ul>
          <li v-for="(instruction, index) in howToHireSteps" :key="index">
            <i :class="instruction.icon"></i>
            <strong>{{ instruction.title }}</strong>
            <p>{{ instruction.info }}</p>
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
