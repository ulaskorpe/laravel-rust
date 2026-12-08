import { ref } from 'vue';

const user = ref(null);
const ready = ref(false);

let pending = null;

const staffRoles = ['super-admin', 'admin'];

export function isStaff(account = user.value) {
    const roles = account?.roles ?? [];

    return staffRoles.some((role) => roles.includes(role));
}

function csrfToken() {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function firstError(data) {
    const errors = data?.errors ?? {};

    return errors.email?.[0] ?? errors.password?.[0] ?? data?.message ?? 'Sign in failed.';
}

async function request(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': csrfToken(),
            ...(options.headers ?? {})
        },
        ...options
    });

    return response;
}

export function useAuth() {
    async function fetchUser() {
        if (pending) {
            return pending;
        }

        pending = (async () => {
            try {
                const response = await request('/api/user', { method: 'GET' });

                if (response.ok) {
                    const data = await response.json();
                    user.value = data.user;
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
        const response = await request('/api/login', {
            method: 'POST',
            body: JSON.stringify(payload)
        });

        const data = await response.json().catch(() => ({}));

        if (response.status === 419) {
            throw new Error('Session expired. Refresh the page and try again.');
        }

        if (!response.ok) {
            throw new Error(firstError(data));
        }

        user.value = data.user;
        ready.value = true;

        return data.user;
    }

    async function logout() {
        await request('/api/logout', { method: 'POST' }).catch(() => null);
        user.value = null;
        ready.value = true;
    }

    return { user, ready, ensureUser, login, logout };
}
