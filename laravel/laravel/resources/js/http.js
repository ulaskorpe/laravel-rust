function csrfToken() {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function localeHeader() {
    return localStorage.getItem('locale') === 'tr' ? 'tr' : 'en';
}

export class ApiError extends Error {
    constructor(message, errors = {}) {
        super(message);
        this.errors = errors;
    }
}

export async function api(url, options = {}) {
    const headers = {
        Accept: 'application/json',
        'X-XSRF-TOKEN': csrfToken(),
        'X-Locale': localeHeader(),
        ...(options.headers ?? {})
    };

    if (options.body && !(options.body instanceof FormData)) {
        headers['Content-Type'] = headers['Content-Type'] ?? 'application/json';
    }

    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers
    });

    if (response.status === 403) {
        const data = await response.clone().json().catch(() => ({}));

        if (data.code === 'suspended') {
            window.location.assign('/auth/login');
        }
    }

    return response;
}

export async function apiGet(path, params = {}) {
    const query = new URLSearchParams();

    Object.entries(params).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') {
            query.set(key, String(value));
        }
    });

    const response = await api(`${path}?${query.toString()}`, { method: 'GET' });

    if (!response.ok) {
        throw new Error('Could not load records.');
    }

    return response.json();
}

export async function apiSend(path, method, body) {
    const response = await api(path, {
        method,
        body: body === undefined ? undefined : JSON.stringify(body)
    });

    if (response.status === 204) {
        return null;
    }

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const first = Object.values(data.errors ?? {}).flat()[0];
        throw new ApiError(first || data.message || 'Request failed.', data.errors ?? {});
    }

    return data;
}
