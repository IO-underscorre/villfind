import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import { backendUrl } from './config';
import '@/assets/style/main.scss'

const app = createApp(App);
app.config.globalProperties.$backendUrl = backendUrl;
app.use(router).mount('#app');
