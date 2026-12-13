const MAX_RETURN_PATH_LENGTH = 2048;
const UNSAFE_ENCODED_PATH_CHARACTER = /%(?:2f|5c|0[0-9a-f]|1[0-9a-f]|7f)/i;

export function sanitizeInternalReturnPath(value) {
    if (typeof value !== 'string'
        || value.length === 0
        || value.length > MAX_RETURN_PATH_LENGTH
        || !value.startsWith('/')
        || value.startsWith('//')
        || value.includes('\\')
        || /[\u0000-\u001f\u007f]/.test(value)) {
        return null;
    }

    const pathEnd = value.search(/[?#]/);
    const rawPath = pathEnd === -1 ? value : value.slice(0, pathEnd);
    if (UNSAFE_ENCODED_PATH_CHARACTER.test(rawPath)) return null;

    try {
        const origin = typeof window === 'undefined' ? 'https://internal.invalid' : window.location.origin;
        const parsed = new URL(value, origin);
        if (parsed.origin !== origin || !parsed.pathname.startsWith('/') || parsed.pathname.startsWith('//')) {
            return null;
        }

        return `${parsed.pathname}${parsed.search}${parsed.hash}`;
    } catch {
        return null;
    }
}

export function appendInternalReturnTo(target, returnPath) {
    const safeReturnPath = sanitizeInternalReturnPath(returnPath);
    if (!safeReturnPath || typeof window === 'undefined') return target;

    try {
        const url = new URL(target, window.location.origin);
        if (url.origin !== window.location.origin) return target;

        url.searchParams.set('return_to', safeReturnPath);
        return url.toString();
    } catch {
        return target;
    }
}
