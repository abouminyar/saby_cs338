// Free-text filters for the admin tables (case-insensitive, ignores surrounding spaces).

export function normalizeQuery(query) {
    return String(query ?? '').trim().toLowerCase();
}

/** A device matches when its code, child's name or parent's name contains the query. */
export function deviceMatches(device, query) {
    const q = normalizeQuery(query);
    if (!q) return true;
    return [device.code, device.child, device.parent]
        .filter(Boolean)
        .join(' ')
        .toLowerCase()
        .includes(q);
}

/** A user matches on name, e-mail, a child's name or a linked device code. */
export function userMatches(user, query) {
    const q = normalizeQuery(query);
    if (!q) return true;
    return [user.name, user.email, ...(user.children ?? []).map((c) => `${c.name} ${c.device_code ?? ''}`)]
        .join(' ')
        .toLowerCase()
        .includes(q);
}
