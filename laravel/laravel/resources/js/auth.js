import { api } from '@/http';
import { applyAccountSettings } from '@/preferences';
import { applyGuestAppearance } from '@/theme';
import { ref } from 'vue';

const user = ref(null);
const ready = ref(false);

let pending = null;

const staffRoles = ['super-admin', 'admin'];
const panelRoles = ['super-admin', 'admin', 'user'];

export function isStaff(account = user.value) {
    const roles = account?.roles ?? [];

    return staffRoles.some((role) => roles.includes(role));
}

export function canEnterPanel(account = user.value) {
    const roles = account?.roles ?? [];

    return panelRoles.some((role) => roles.includes(role));
}

export function isSuperAdmin(account = user.value) {
    return (account?.roles ?? []).includes('super-admin');
}

export const panelBaseTitle = 'KRP Admin Panel / Yönetim Paneli';

export function panelTitle(account = user.value) {
    if (isSuperAdmin(account)) {
        return `${panelBaseTitle} — super-admin`;
    }

    const companyName = account?.company?.name;

    if (companyName) {
        return `${panelBaseTitle} — ${companyName}`;
    }

    return panelBaseTitle;
}

function firstError(data) {
    const errors = data?.errors ?? {};

    return errors.captcha?.[0] ?? errors.email?.[0] ?? errors.password?.[0] ?? data?.message ?? null;
}

export function useAuth() {
    async function fetchUser() {
        if (pending) {
            return pending;
        }

        pending = (async () => {
            try {
                const response = await api('/api/user', { method: 'GET' });

                if (response.ok) {
                    const data = await response.json();
                    user.value = data.user;
                    applyAccountSettings(data.user);
                } else {
                    user.value = null;
                }
            } catch {
                user.value = null;
            } finally {
                ready.value = true;
                pending = null;
            }

            return user.value;
        })();

        return pending;
    }

    async function ensureUser() {
        if (ready.value) {
            return user.value;
        }

        return fetchUser();
    }

    async function login(payload) {
        const response = await api('/api/login', {
            method: 'POST',
            body: JSON.stringify(payload)
        });

        const data = await response.json().catch(() => ({}));

        if (response.status === 419) {
            const expired = new Error('session_expired');
            expired.code = 'session_expired';
            throw expired;
        }

        if (!response.ok) {
            const message = firstError(data);

            if (!message) {
                const failed = new Error('sign_in_failed');
                failed.code = 'sign_in_failed';
                throw failed;
            }

            throw new Error(message);
        }

        user.value = data.user;
        applyAccountSettings(data.user);
        ready.value = true;

        return data.user;
    }

    async function logout() {
        await api('/api/logout', { method: 'POST' }).catch(() => null);
        user.value = null;
        ready.value = true;
        applyGuestAppearance();
    }

    return { user, ready, ensureUser, login, logout };
}
