import { createI18n } from 'vue-i18n';
import en from './locales/en.json';
import tr from './locales/tr.json';

const stored = localStorage.getItem('locale');
const locale = stored === 'tr' || stored === 'en' ? stored : navigator.language?.toLowerCase().startsWith('tr') ? 'tr' : 'en';

export const i18n = createI18n({
    legacy: false,
    locale,
    fallbackLocale: 'en',
    messages: { en, tr }
});

document.documentElement.lang = locale;

export function applyPrimeLocale(primevue) {
    const current = primevue.config.locale;
    const { t } = i18n.global;

    current.accept = t('prime.accept');
    current.reject = t('prime.reject');
    current.emptyMessage = t('prime.empty');
    current.emptySearchMessage = t('prime.emptySearch');
    current.searchMessage = t('prime.searchMessage');
}
