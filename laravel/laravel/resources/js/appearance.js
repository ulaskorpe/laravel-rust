import { useAuth } from '@/auth';
import { apiSend } from '@/http';
import { useLayout } from '@/layout/composables/layout';

export async function saveAppearance() {
    const { user } = useAuth();

    if (!user.value) {
        return;
    }

    const { layoutConfig } = useLayout();
    const appearance = {
        color: layoutConfig.primary,
        surface: layoutConfig.surface,
        preset: layoutConfig.preset,
        menu_mode: layoutConfig.menuMode,
        dark_light: layoutConfig.darkTheme ? 'dark' : 'light'
    };

    user.value = {
        ...user.value,
        settings: {
            ...(user.value.settings ?? {}),
            appearance: {
                ...(user.value.settings?.appearance ?? {}),
                ...appearance
            }
        }
    };

    try {
        const payload = await apiSend('/api/settings', 'PATCH', { appearance });
        user.value = { ...user.value, settings: payload.settings };
    } catch {
        // The screen already shows the choice; the next login uses the last saved appearance.
    }
}
