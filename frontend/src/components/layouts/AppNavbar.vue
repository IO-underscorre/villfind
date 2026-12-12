<script>
import { useAuthStore } from '@/stores/auth';

export default {
  name: 'AppNavbar',

  setup() {
    return { auth: useAuthStore() };
  },

  computed: {
    currentRoute() {
      return this.$route.name;
    },
  },
};
</script>

<template>
  <nav class="navbar">
    <!-- Left Section (Logo) -->
    <div class="navbar-left">
      <router-link :class="{ active: currentRoute === '/' }" to="/">
        <picture class="logo-container">
          <!-- Small logo for small screens -->
          <source
            media="(max-width: 768px)"
            srcset="../../assets/images/logo/logo-dk/logo-dk-mark.png"
          />
          <!-- Logo for larger screens -->
          <img
            src="../../assets/images/logo/logo-dk/logo-dk-horizontal.png"
            alt="Logo"
            class="logo"
          />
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
      <template v-if="auth.isAuthenticated">
        <router-link :to="{ name: 'AccountHome' }" class="btn btn-secondary btn-desktop">
          <i class="fa-solid fa-mask" aria-hidden="true"></i>
          {{ auth.villain?.name ?? 'My account' }}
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
        <router-link :to="{ name: 'AccountRegister' }" class="btn btn-secondary btn-desktop">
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
  background-color: $clr-neutral-ltst;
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
  color: $clr-neutral-dk;
  font-size: $font-size-m;
  position: relative;
  transition:
    color 0.4s,
    transform 0.3s ease;

  &:hover {
    color: $clr-neutral-lt;
  }
}

.nav-link.active {
  font-weight: 700;
  color: $clr-brand-secondary;
}

.navbar-right {
  display: flex;
  align-items: center;
  gap: 1.2em;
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
