<script setup>
import { useAuthStore } from '@/stores/auth';

/**
 * The footer of every page: the mission, the main pages of the site and the
 * copyright of the current year. Only guests are offered to become a villain:
 * the registration is for new accounts.
 */
const auth = useAuthStore();
const year = new Date().getFullYear();
</script>

<template>
  <footer class="footer">
    <section class="connections">
      <div class="mission">
        <h5 class="footer-title">Villfind</h5>
        <p class="footer-text">
          {{ $t('footer.mission') }}
        </p>
      </div>

      <nav>
        <h5 class="footer-title">{{ $t('footer.usefulLinks') }}</h5>
        <menu class="link-list">
          <li>
            <RouterLink :to="{ name: 'Home' }" class="link">{{ $t('nav.home') }}</RouterLink>
          </li>

          <li>
            <RouterLink :to="{ name: 'AdvancedResearch' }" class="link">{{
              $t('nav.advancedResearch')
            }}</RouterLink>
          </li>

          <li v-if="!auth.isAuthenticated">
            <RouterLink :to="{ name: 'AccountRegisterVillain' }" class="link">{{
              $t('nav.becomeVillain')
            }}</RouterLink>
          </li>

          <li>
            <RouterLink :to="{ name: 'AccountHome' }" class="link">{{
              $t('nav.myAccount')
            }}</RouterLink>
          </li>
        </menu>
      </nav>
    </section>

    <hr class="divider" />

    <section class="copyright">
      <p>&copy; {{ year }} Villfind. {{ $t('footer.rights') }}</p>
    </section>
  </footer>
</template>

<style lang="scss" scoped>
footer {
  background-color: var(--clr-neutral-dkst);
  color: var(--clr-on-brand);
  width: 100%;
  padding: 3rem 0;

  section {
    width: 80%;
    margin: 0 auto;

    &.connections {
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 2rem;

      .footer-title {
        text-transform: uppercase;
        margin-bottom: 1.5rem;
        font-size: 1.1rem;
      }

      .link-list {
        display: flex;
        gap: 0.5rem;
      }

      .mission {
        flex: 0 0 calc(50% - 1rem);

        @media (max-width: 990px) {
          flex-basis: 100%;
        }
      }

      nav {
        flex: 0 0 calc(25% - 2rem);

        @media (max-width: 990px) {
          flex-basis: calc(50% - 1rem);
        }

        @media (max-width: 420px) {
          flex-basis: 100%;
        }

        .link-list {
          flex-direction: column;

          .link {
            transition: color 0.3s;

            &:hover {
              color: var(--clr-accent);
            }
          }
        }
      }
    }
  }

  .divider {
    width: 80%;
    border: none;
    height: 1px;
    background-color: var(--clr-text-muted);
    margin: 2rem auto;
  }

  .copyright {
    text-align: center;
  }
}
</style>
