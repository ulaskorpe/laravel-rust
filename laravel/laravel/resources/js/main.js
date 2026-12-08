import { createApp, watch } from 'vue';
import App from './App.vue';
import { applyPrimeLocale, i18n } from './i18n';
import router from './router';

import Aura from '@primeuix/themes/aura';
import PrimeVue from 'primevue/config';
import ConfirmationService from 'primevue/confirmationservice';
import ToastService from 'primevue/toastservice';

import '@/assets/tailwind.css';
import '@/assets/styles.scss';

const app = createApp(App);

app.use(router);
app.use(i18n);
app.use(PrimeVue, {
    theme: {
        preset: Aura,
        options: {
            darkModeSelector: '.app-dark'
        }
    }
});
app.use(ToastService);
app.use(ConfirmationService);

applyPrimeLocale(app.config.globalProperties.$primevue);
watch(i18n.global.locale, () => applyPrimeLocale(app.config.globalProperties.$primevue));

app.mount('#app');
