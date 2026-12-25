import { metaUrl } from './config.js';

/** fetch() wrapper for the session-authenticated JSON endpoints. */
export async function api(url, { method = 'GET', body } = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
    };
    if (body !== undefined) headers['Content-Type'] = 'application/json';

    const response = await fetch(url, {
        method,
        headers,
        credentials: 'same-origin',
        cache: 'no-store',
        body: body === undefined ? undefined : JSON.stringify(body),
    });

    let data = null;
    try { data = await response.json(); } catch { /* empty body */ }

    if (response.status === 401 || response.status === 419) {
        window.location.assign(metaUrl('login-url', '/login'));
    }
    if (!response.ok) {
        const firstError = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
        const error = new Error(firstError ?? data?.message ?? 'تعذر إكمال الطلب.');
        error.status = response.status;
        error.data = data;
        throw error;
    }
    return data;
}
