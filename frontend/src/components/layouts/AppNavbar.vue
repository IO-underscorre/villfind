<script>
export default {
  name: 'AppNavbar',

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

    <!-- Right Section (Button) -->
    <div class="navbar-right">
      <!-- Desktop button -->
      <a :href="$backendUrl + '/register'" class="btn btn-secondary btn-desktop">
        Become a Villain
      </a>

      <!-- Mobile button with a Font Awesome icon -->
      <button class="btn btn-secondary btn-mobile">
        <i class="fa-solid fa-arrow-right-to-bracket"></i>
      </button>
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
