import { i18n } from '@/i18n';

export function formatDateTime(value) {
    if (!value) {
        return '';
    }

    return new Date(value).toLocaleString(i18n.global.locale.value);
}
