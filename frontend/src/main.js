import { createApp, watch } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { useAuthStore } from './stores/auth';
import { backendUrl, backendAsset } from './config';
import '@/assets/style/main.scss';

const app = createApp(App);
app.config.globalProperties.$backendUrl = backendUrl;
app.config.globalProperties.$asset = backendAsset;
app.use(createPinia()).use(router);

// Ask once who is logged in, for the navbar of every page
const auth = useAuthStore();
auth.ensureLoaded();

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
