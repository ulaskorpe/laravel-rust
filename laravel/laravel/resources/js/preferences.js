import { i18n } from '@/i18n';
import { applyAppearance } from '@/theme';

export function applyAccountSettings(account) {
    const settings = account?.settings;

    if (!settings) {
        return;
    }

    if (settings.lang === 'en' || settings.lang === 'tr') {
        i18n.global.locale.value = settings.lang;
        localStorage.setItem('locale', settings.lang);
        document.documentElement.lang = settings.lang;
    }

    if (settings.appearance) {
        applyAppearance(settings.appearance);
    }
}
