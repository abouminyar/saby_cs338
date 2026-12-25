/** Reads a URL the server rendered into <meta name="saby-…">, so nothing is hard-coded. */
export function metaUrl(name, fallback) {
    if (typeof document === 'undefined') return fallback;
    return document.querySelector(`meta[name="saby-${name}"]`)?.content || fallback;
}
