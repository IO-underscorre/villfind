<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import AppNavbar from './components/layouts/AppNavbar.vue';
import AppFooter from './components/layouts/AppFooter.vue';

/**
 * The frame of every page: the navbar, the page of the route, the footer.
 * The navbar sticks to the top: it hides while scrolling down, shows again
 * while scrolling up, and returns to its place at the top of the page.
 */
const isSticky = ref(false);
const isVisible = ref(true);
let lastScrollPosition = 0;

/** Decides from the scroll's direction whether the navbar shows. */
function handleScroll() {
  const currentScroll = window.scrollY;

  if (currentScroll > lastScrollPosition && currentScroll > 100) {
    isSticky.value = true;
    isVisible.value = false;
  } else if (currentScroll < lastScrollPosition) {
    isSticky.value = true;
    isVisible.value = true;
  } else if (currentScroll === 0) {
    isSticky.value = false;
    isVisible.value = true;
  }

  lastScrollPosition = currentScroll;
}

onMounted(() => {
  handleScroll();
  window.addEventListener('scroll', handleScroll, { passive: true });
});
onBeforeUnmount(() => window.removeEventListener('scroll', handleScroll));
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
