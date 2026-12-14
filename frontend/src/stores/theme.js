import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

/** Where the choice is kept on the device; index.html reads it too, before the first paint. */
export const STORAGE_KEY = 'villfind-theme';

/** The choices, in the order the navbar button goes through them. */
export const THEMES = ['auto', 'light', 'dark'];

/** The system's dark mode query, where the browser has matchMedia. */
const darkQuery = () => window.matchMedia?.('(prefers-color-scheme: dark)');

/** The choice kept on the device, or 'auto'. */
function readChoice() {
  try {
    const stored = localStorage.getItem(STORAGE_KEY);
    return THEMES.includes(stored) ? stored : 'auto';
  } catch {
    // Storage can be off (private windows, blocked cookies): follow the system
    return 'auto';
  }
}

/**
 * The colour theme: light, dark, or auto, which follows the system's
 * prefers-color-scheme. The choice is kept on the device and applied as
 * <html data-theme>, which the custom properties of _theme.scss follow;
 * without the attribute, a media query in the same file follows the system.
 */
export const useThemeStore = defineStore('theme', () => {
  const choice = ref(readChoice());

  // The system's preference, kept current for `resolved`
  const query = darkQuery();
  const systemDark = ref(Boolean(query?.matches));
  query?.addEventListener('change', (event) => {
    systemDark.value = event.matches;
  });

  /** The theme on screen, light or dark, for what CSS cannot switch (the logo). */
  const resolved = computed(() => {
    if (choice.value !== 'auto') return choice.value;
    return systemDark.value ? 'dark' : 'light';
  });

  /** Sets or removes <html data-theme> for the current choice. */
  function apply() {
    const root = document.documentElement;
    if (choice.value === 'auto') root.removeAttribute('data-theme');
    else root.dataset.theme = choice.value;
  }

  /** Applies the theme and keeps it on the device; 'auto' forgets the choice. */
  function choose(theme) {
    if (!THEMES.includes(theme)) return;
    choice.value = theme;
    try {
      if (theme === 'auto') localStorage.removeItem(STORAGE_KEY);
      else localStorage.setItem(STORAGE_KEY, theme);
    } catch {
      // Not remembered, but still applied to this page
    }
    apply();
  }

  /** Moves to the next choice: auto, light, dark, then auto again. */
  function cycle() {
    choose(THEMES[(THEMES.indexOf(choice.value) + 1) % THEMES.length]);
  }

  apply();

  return { choice, resolved, choose, cycle };
});
