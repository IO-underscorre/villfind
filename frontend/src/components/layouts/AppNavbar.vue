<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useThemeStore } from '@/stores/theme';
import logoDkMark from '@/assets/images/logo/logo-dk/logo-dk-mark.png';
import logoDkHorizontal from '@/assets/images/logo/logo-dk/logo-dk-horizontal.png';
import logoLtMark from '@/assets/images/logo/logo-lt/logo-lt-mark.png';
import logoLtHorizontal from '@/assets/images/logo/logo-lt/logo-lt-horizontal.png';

const auth = useAuthStore();
const theme = useThemeStore();
const route = useRoute();
const currentRoute = computed(() => route.name);

// The dark logo on the light theme, the light one on the dark theme
const logo = computed(() =>
  theme.resolved === 'dark'
    ? { mark: logoLtMark, horizontal: logoLtHorizontal }
    : { mark: logoDkMark, horizontal: logoDkHorizontal },
);

const themeNames = { auto: 'automatic', light: 'light', dark: 'dark' };
const themeIcons = { auto: 'fa-circle-half-stroke', light: 'fa-sun', dark: 'fa-moon' };
const themeLabel = computed(() => `Theme: ${themeNames[theme.choice]}. Change theme`);
</script>

<template>
  <nav class="navbar">
    <!-- Left Section (Logo) -->
    <div class="navbar-left">
      <router-link to="/">
        <picture class="logo-container">
          <!-- Small logo for small screens -->
          <source media="(max-width: 768px)" :srcset="logo.mark" />
          <!-- Logo for larger screens -->
          <img :src="logo.horizontal" alt="Logo" class="logo" />
        </picture>
      </router-link>
    </div>

    <!-- Middle Section (Navigation Links) -->
    <menu class="navbar-center">
      <li>
        <router-link class="nav-link" :class="{ active: currentRoute === 'Home' }" to="/">
          Home
        </router-link>
      </li>

      <li>
        <router-link
          class="nav-link"
          :class="{ active: currentRoute === 'AdvancedResearch' }"
          :to="{ name: 'AdvancedResearch' }"
        >
          Advanced Research
        </router-link>
      </li>
    </menu>

    <!-- Right Section (Account) -->
    <div class="navbar-right">
      <button
        type="button"
        class="theme-toggle"
        :title="themeLabel"
        :aria-label="themeLabel"
        @click="theme.cycle()"
      >
        <i :class="['fa-solid', themeIcons[theme.choice]]" aria-hidden="true"></i>
      </button>

      <template v-if="auth.isAuthenticated">
        <router-link :to="{ name: 'AccountHome' }" class="btn btn-secondary btn-desktop">
          <i class="fa-solid fa-mask" aria-hidden="true"></i>
          {{ auth.villain?.name ?? auth.user.name }}
        </router-link>
        <router-link
          :to="{ name: 'AccountHome' }"
          class="btn btn-secondary btn-mobile"
          aria-label="My account"
        >
          <i class="fa-solid fa-mask" aria-hidden="true"></i>
        </router-link>
      </template>

      <template v-else>
        <router-link :to="{ name: 'AccountLogin' }" class="nav-link btn-desktop">
          Sign in
        </router-link>
        <router-link :to="{ name: 'AccountRegisterVillain' }" class="btn btn-secondary btn-desktop">
          Become a Villain
        </router-link>
        <router-link
          :to="{ name: 'AccountLogin' }"
          class="btn btn-secondary btn-mobile"
          aria-label="Sign in"
        >
          <i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i>
        </router-link>
      </template>
    </div>
  </nav>
</template>

<style scoped lang="scss">
.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.8em 2em;
  background-color: var(--clr-bg);
}

/* Logo with a smoother animation */
.logo-container img {
  width: auto;
  height: 35px;
  transition: height 0.4s ease-in-out; // Smoother animation

  @media (max-width: 768px) {
    height: 30px;
  }
}

.navbar-center {
  display: flex;
  gap: 2em;

  @media screen and (max-width: 420px) {
    display: none;
  }
}

.nav-link {
  color: var(--clr-text-muted);
  font-size: $font-size-m;
  position: relative;
  transition:
    color 0.4s,
    transform 0.3s ease;

  &:hover {
    color: var(--clr-text-faint);
  }
}

.nav-link.active {
  font-weight: 700;
  color: var(--clr-accent);
}

.navbar-right {
  display: flex;
  align-items: center;
  gap: 1.2em;
}

.theme-toggle {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2.2em;
  height: 2.2em;
  border: 1px solid var(--clr-border);
  border-radius: 50%;
  background: none;
  color: var(--clr-text-muted);
  font-size: $font-size-m;
  cursor: pointer;
  transition:
    color 0.3s,
    border-color 0.3s;

  &:hover,
  &:focus-visible {
    color: var(--clr-accent);
    border-color: var(--clr-accent);
  }
}

.navbar-right .btn-mobile {
  display: none;
}

.navbar-right .btn-desktop {
  display: inline-block;
}

@media (max-width: 768px) {
  .navbar-right .btn-mobile {
    display: inline-block;
  }

  .navbar-right .btn-desktop {
    display: none;
  }

  .btn.btn-secondary {
    padding: 0.4rem 0.6rem;
  }
}

@media (max-width: 420px) {
  .navbar {
    padding: 0.8em 1em;

    .navbar-center {
      gap: 0.5em;
    }
  }
}
</style>
