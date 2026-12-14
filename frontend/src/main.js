import { createApp, watch } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { i18n } from './i18n';
import { useAuthStore } from './stores/auth';
import { useLocaleStore } from './stores/locale';
import { useThemeStore } from './stores/theme';
import '@/assets/style/main.scss';

const app = createApp(App);
app.use(createPinia()).use(router).use(i18n);

// Apply the theme chosen on this device, and follow the system on 'auto'
useThemeStore();

// Ask once who is logged in, for the navbar of every page
const auth = useAuthStore();
auth.ensureLoaded();

// Speak the browser's language, or the one chosen here or on the account
useLocaleStore();

// The session can end while a protected page is open (logout in another tab,
// expiry, password changed elsewhere): go to the login, then come back
watch(
  () => auth.user,
  (user, previous) => {
    const current = router.currentRoute.value;
    if (!user && previous && !auth.signedOut && current.meta.requiresAuth) {
      router.replace({
        name: 'AccountLogin',
        query: { redirect: current.fullPath, status: 'session-ended' },
      });
    }
  },
);

app.mount('#app');
