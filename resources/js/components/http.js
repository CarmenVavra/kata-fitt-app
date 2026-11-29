/**
 * Kleine fetch-Hilfe mit CSRF-Token für JSON-Requests.
 */
export async function sendJson(url, method, body) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    const response = await fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': token,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
        credentials: 'same-origin',
    });

    if (!response.ok) {
        const data = await response.json().catch(() => ({}));
        const error = new Error(data.message ?? `Request failed: ${response.status}`);
        error.status = response.status;
        error.serverMessage = data.message ?? null;
        throw error;
    }

    return response.json();
}

export function storageGet(key, fallback = null) {
    try {
        const value = window.localStorage.getItem(key);
        return value === null ? fallback : value;
    } catch {
        return fallback;
    }
}

export function storageSet(key, value) {
    try {
        window.localStorage.setItem(key, value);
    } catch {
        // Speicher nicht verfügbar (z. B. privater Modus) – ignorieren
    }
}
