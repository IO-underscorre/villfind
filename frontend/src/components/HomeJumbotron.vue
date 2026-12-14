<script setup>
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import { useRouter } from 'vue-router';
import { showcaseApi } from '@/api/showcase';

/**
 * The home page's opening: the title, the presentation and a search by skill,
 * which suggests the skills as the visitor types and leads to the advanced
 * research filtered by the one named.
 */
const router = useRouter();

const skills = ref([]);
const search = ref('');
const isSkillsMenuOpen = ref(false);
const selector = useTemplateRef('selector');

/** Closes the skills menu on a click elsewhere on the page. */
function handleClickOutside(event) {
  if (selector.value && !selector.value.contains(event.target)) {
    isSkillsMenuOpen.value = false;
  }
}

/** Puts the skill in the search, or empties it when it was already there. */
function selectSkill(skill) {
  search.value = search.value === skill.name ? '' : skill.name;
  isSkillsMenuOpen.value = false;
}

/**
 * Leads to the advanced research when the search names a skill, whatever its
 * case; three characters at least.
 */
function validateLinkQuery() {
  if (search.value.length <= 2) return;

  const skill = skills.value.find(
    (skill) => skill.name.toUpperCase() === search.value.toUpperCase(),
  );
  if (skill) {
    router.push({ name: 'AdvancedResearch', query: { skill: skill.id } });
  }
}

onMounted(async () => {
  document.addEventListener('click', handleClickOutside);

  try {
    skills.value = (await showcaseApi.skills()).data.skills;
  } catch {
    // Without the list the menu stays closed: the advanced research still works
  }
});

onBeforeUnmount(() => document.removeEventListener('click', handleClickOutside));
</script>

<template>
  <section class="jumbo">
    <div class="cont-jumbo">
      <h1 class="main-title">{{ $t('jumbotron.title') }}</h1>
    </div>

    <div class="info-container">
      <div class="instructions">
        <a class="btn btn-primary" href="#how-to">{{ $t('home.howTo') }}</a>
      </div>

      <div class="presentation">
        <p>{{ $t('jumbotron.presentation') }}</p>
      </div>

      <div class="search">
        <div ref="selector" class="skill-selector">
          <input
            type="text"
            :placeholder="$t('common.search')"
            v-model="search"
            @focus="isSkillsMenuOpen = true"
          />

          <div class="drop-down" v-if="isSkillsMenuOpen && skills.length">
            <menu>
              <li
                v-for="skill in skills"
                :key="skill.id"
                v-show="skill.name.toUpperCase().includes(search.toUpperCase())"
                @click="selectSkill(skill)"
              >
                {{ skill.name }}
              </li>
            </menu>
          </div>
        </div>

        <a
          class="confirm-button"
          :title="$t('jumbotron.searchSkill')"
          :aria-label="$t('jumbotron.searchSkill')"
          @click="validateLinkQuery()"
        >
          <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        </a>
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
.jumbo {
  height: 600px;
  width: 100%;
  background-image: url('../assets/images/main/jumbo.png');
  background-size: cover;
  background-repeat: no-repeat;
  background-position: 10%;
  position: relative;

  .cont-jumbo {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    width: 80%;
    height: 100%;
    margin: 0 auto;
    font-size: 50px;
    text-align: center;

    .main-title {
      color: var(--clr-on-brand);
      font-weight: bold;
      text-shadow: 0 0 1rem var(--clr-heading);
      padding-bottom: 6rem;

      @media screen and (max-width: 600px) {
        font-size: 4rem;
      }
    }
  }

  .info-container {
    @include display-flex('center', 'center');
    flex-direction: column;
    gap: 2rem;
    padding: 1.5rem;
    margin: 0 auto;
    background-color: var(--clr-bg);
    border-radius: 1rem;
    position: absolute;
    left: 50%;
    transform: translate(-50%, -55%);
    box-shadow: 0 0 1rem var(--clr-neutral-dkst);

    @media screen and (max-width: 600px) {
      width: 90%;
    }

    .instructions {
      text-align: center;

      .btn {
        font-size: 1.5rem;

        @media screen and (max-width: 440px) {
          font-size: 1.4rem;
        }

        @media screen and (max-width: 360px) {
          font-size: 1.2rem;
        }
      }
    }

    .presentation {
      font-weight: 500;
      font-size: 1.1rem;
      line-height: 1.5rem;
      color: var(--clr-heading);
      max-width: 80%;
      text-align: center;

      @media screen and (max-width: 600px) {
        max-width: 100%;
      }

      @media screen and (max-width: 440px) {
        font-size: 1.1rem;
      }
    }

    .search {
      @include display-flex('center');
      width: 100%;
      border-radius: 0.3rem;
      background-color: var(--clr-brand-primary);

      .skill-selector {
        flex: 1 1;
        position: relative;

        input {
          appearance: none;
          border: 0;
          outline: 0;
          width: 100%;
          position: relative;
          z-index: 11;
          text-align: left;
          font-size: $font-size-l;
          border-radius: 0.3rem 0 0 0.3rem;
          margin: 2px 0 2px 2px;
          padding: 0.25rem 0 0.25rem 0.25rem;
        }

        .drop-down {
          position: absolute;
          z-index: 10;
          top: 0;
          left: 0;
          width: calc(100% + 2px);
          padding-top: calc($font-size-l + 0.5rem + 8px);
          background-color: var(--clr-brand-primary);
          border-radius: 0.3rem 0 0 0;

          menu {
            max-height: calc(9rem + 14px);
            overflow-y: auto;
            padding: 0 1px;
            scrollbar-color: var(--clr-on-brand) var(--clr-brand-primary);
            scrollbar-width: thin;

            li {
              overflow: hidden;
              text-wrap: nowrap;
              font-weight: 700;
              padding: 0.175rem;
              margin-bottom: 1px;
              background-color: white;
              color: var(--clr-heading);
              cursor: pointer;

              &:hover {
                background-color: var(--clr-brand-primary);
                color: white;
              }
            }
          }
        }
      }

      .confirm-button {
        flex: 0 0 3rem;
        display: block;
        @include display-flex('center', 'center');
        flex-direction: column;
        padding: 0 1rem;
        cursor: pointer;
        color: var(--clr-on-brand);
        border-radius: 0 0.3rem 0.3rem 0;
        background: var(--grd-brand-dk) var(--clr-brand-secondary);
        transition: background-color 0.6s ease;

        &:hover {
          background: transparent;
        }
      }
    }
  }
}
</style>
