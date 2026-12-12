<script>
import AppNavbar from './components/layouts/AppNavbar.vue';
import AppFooter from './components/layouts/AppFooter.vue';

export default {
  components: {
    AppNavbar,
    AppFooter,
  },
  data() {
    return {
      lastScrollPosition: 0,
      isSticky: false,
      isVisible: true,
    };
  },
  mounted() {
    this.handleScroll();
    window.addEventListener('scroll', this.handleScroll);
  },
  beforeUnmount() {
    window.removeEventListener('scroll', this.handleScroll);
  },
  methods: {
    handleScroll() {
      const currentScroll = window.pageYOffset;

      if (currentScroll > this.lastScrollPosition && currentScroll > 100) {
        this.isSticky = true;
        this.isVisible = false;
      } else if (currentScroll < this.lastScrollPosition) {
        this.isSticky = true;
        this.isVisible = true;
      } else if (currentScroll === 0) {
        this.isSticky = false;
        this.isVisible = true;
      }

      this.lastScrollPosition = currentScroll;
    },
  },
};
</script>

<template>
  <div id="app">
    <!-- AppNavbar -->
    <div :class="['navbar', { 'navbar-sticky': isSticky, 'navbar-hidden': !isVisible }]">
      <AppNavbar />
    </div>

    <RouterView />

    <AppFooter />
  </div>
</template>

<style lang="scss">
@import 'assets/style/main.scss';

.navbar {
  position: relative;
  width: 100%;
  transition: top 0.75s ease-out;

  &.navbar-sticky {
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1000;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
  }

  &.navbar-hidden {
    top: -100px;
  }
}
</style>
