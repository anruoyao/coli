import assert from 'node:assert/strict';
import test from 'node:test';
import {
    beginIntentCheckout, checkoutSourcePath, formatCheckoutAmount, intentState, safeStripeCheckoutUrl,
} from '../../resources/js/spa/kernel/payments/fan-checkout.js';

const origin = 'https://coli.example.test';
const stripe = 'https://checkout.stripe.com/c/pay/cs_test_example';

function browser(t, path = '/@creator?tab=about#memberships') {
    const storage = new Map();
    const navigations = [];
    const previousWindow = globalThis.window;
    globalThis.window = {
        location: { origin, href: origin + path, assign: target => navigations.push(target) },
        sessionStorage: {
            getItem: key => storage.get(key) ?? null,
            setItem: (key, value) => storage.set(key, value),
        },
    };
    t.after(() => { globalThis.window = previousWindow; });
    return { storage, navigations };
}

test('checkout remembers its own same-origin source, not Stripe browser history', t => {
    const { navigations } = browser(t);
    assert.equal(beginIntentCheckout({ uuid: 'first', checkout_url: stripe }), true);
    assert.deepEqual(navigations, [stripe]);
    assert.equal(checkoutSourcePath('first'), '/@creator?tab=about#memberships');
    assert.equal(checkoutSourcePath('different'), null);
});

test('never navigates to an untrusted payment or recorded return URL', t => {
    const { storage, navigations } = browser(t);
    for (const url of ['http://checkout.stripe.com/', 'https://checkout.stripe.com.example.test/', 'https://name@checkout.stripe.com/', 'javascript:void(0)']) {
        assert.equal(safeStripeCheckoutUrl(url), null);
    }
    assert.equal(beginIntentCheckout({ uuid: 'local', checkout_url: 'https://external.example.test' }), true);
    assert.deepEqual(navigations, [`${origin}/support/checkout?intent=local`]);
    const key = [...storage.keys()][0];
    for (const url of ['//external.example.test', '/support/checkout?intent=other']) {
        storage.set(key, url);
        assert.equal(checkoutSourcePath('local'), null);
    }
});

test('payment still works with storage disabled, and missing references do not navigate', t => {
    const { navigations } = browser(t);
    Object.defineProperty(window, 'sessionStorage', { get() { throw new Error('Storage disabled'); } });
    assert.equal(beginIntentCheckout({}), false);
    assert.equal(beginIntentCheckout({ uuid: 'pending', checkout_url: stripe }), true);
    assert.equal(checkoutSourcePath('pending'), null);
    assert.deepEqual(navigations, [stripe]);
});

test('read-side status and amount leave pending and historical values intact', () => {
    assert.equal(intentState('pending'), 'pending');
    assert.equal(intentState('succeeded'), 'success');
    assert.equal(intentState('partially_refunded'), 'refunded');
    assert.equal(intentState('expired'), 'expired');
    assert.match(formatCheckoutAmount(1234, 'CNY'), /[¥￥]12\.34/);
    assert.equal(formatCheckoutAmount(1234, 'USD'), new Intl.NumberFormat(undefined, { style: 'currency', currency: 'USD' }).format(12.34));
});
