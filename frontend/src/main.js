import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { backendUrl, backendAsset } from './config';
import '@/assets/style/main.scss';

const app = createApp(App);
app.config.globalProperties.$backendUrl = backendUrl;
app.config.globalProperties.$asset = backendAsset;
app.use(createPinia()).use(router).mount('#app');
