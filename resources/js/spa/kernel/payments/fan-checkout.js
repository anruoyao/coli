const CHECKOUT_PATH = '/support/checkout';
const RETURN_KEY = 'coli:checkout:return:';

export function formatCny(minor) {
    const amount = Number(minor);
    if (!Number.isFinite(amount)) return '¥—';
    return new Intl.NumberFormat('zh-CN', { style: 'currency', currency: 'CNY' }).format(amount / 100);
}

export function formatCheckoutAmount(minor, currency = 'CNY') {
    if (currency === 'CNY') return formatCny(minor);
    const format = new Intl.NumberFormat(undefined, { style: 'currency', currency });
    return format.format(Number(minor) / 10 ** format.resolvedOptions().maximumFractionDigits);
}

export function checkoutReturnUrl(uuid) {
    return `${window.location.origin}${CHECKOUT_PATH}?intent=${encodeURIComponent(uuid)}`;
}

function safeReturnPath(value) {
    if (!value) return null;
    try {
        const { origin, pathname, search, hash } = new URL(value, window.location.origin);
        if (origin === window.location.origin && pathname.replace(/\/+$/, '') !== CHECKOUT_PATH && !pathname.startsWith('//')) {
            return pathname + search + hash;
        }
    } catch { /* An invalid or unavailable destination falls back to the home page. */ }
    return null;
}

export function checkoutSourcePath(uuid) {
    try {
        return safeReturnPath(window.sessionStorage.getItem(RETURN_KEY + uuid));
    } catch {
        return null;
    }
}

export function safeStripeCheckoutUrl(value) {
    if (typeof value !== 'string' || !value) return null;
    try {
        const url = new URL(value);
        if (url.origin !== 'https://checkout.stripe.com' || url.username || url.password) return null;
        return url.href;
    } catch {
        return null;
    }
}

export function beginIntentCheckout(intent) {
    if (!intent?.uuid) return false;
    try {
        const path = safeReturnPath(window.location.href);
        if (path) window.sessionStorage.setItem(RETURN_KEY + intent.uuid, path);
    } catch { /* The checkout still works when storage is disabled. */ }
    const url = safeStripeCheckoutUrl(intent.checkout_url);
    if (url) window.location.assign(url);
    else window.location.assign(checkoutReturnUrl(intent.uuid));
    return true;
}

export function intentState(status) {
    const value = String(status || '').toLowerCase();
    if (['paid', 'succeeded', 'completed', 'settled'].includes(value)) return 'success';
    if (['refunded', 'partially_refunded'].includes(value)) return 'refunded';
    if (['canceled', 'cancelled', 'void'].includes(value)) return 'canceled';
    if (value === 'expired') return 'expired';
    if (['failed', 'error', 'declined'].includes(value)) return 'failed';
    if (['pending', 'processing', 'requires_action', 'created', 'creating'].includes(value)) return 'pending';
    return 'unknown';
}
