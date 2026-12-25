<template>
    <main class="mx-auto min-h-[70vh] w-full max-w-2xl px-4 py-10 sm:px-6">
        <div class="overflow-hidden rounded-[28px] border border-bord-pr bg-bg-pr shadow-xl shadow-black/5">
            <header class="border-b border-bord-pr bg-fill-qt px-6 py-5 sm:px-8">
                <p class="text-cap-s font-semibold uppercase tracking-[.16em] text-lab-sc">{{ copy.label }}</p>
                <h1 class="mt-2 text-title-2 font-semibold text-lab-pr2">{{ copy.title }}</h1>
                <p class="mt-1 text-par-s text-lab-sc">{{ copy.intro }}</p>
            </header>
            <section class="px-6 py-7 sm:px-8" aria-live="polite" :aria-busy="loading">
                <p v-if="error" class="rounded-2xl border border-red-200 bg-red-50 p-4 text-par-s text-red-800" role="alert">{{ error }}</p>
                <template v-else>
                    <div class="flex items-start gap-4">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl" :class="toneClass"><span class="text-xl" aria-hidden="true">{{ icon }}</span></span>
                        <div class="min-w-0"><h2 class="text-title-3 font-semibold text-lab-pr2">{{ heading }}</h2><p class="mt-1 text-par-s leading-relaxed text-lab-sc">{{ detail }}</p></div>
                    </div>
                    <dl v-if="intent" class="mt-6 grid grid-cols-2 gap-3 rounded-2xl border border-bord-pr p-4 text-par-s">
                        <div><dt class="text-cap-s text-lab-sc">{{ copy.amount }}</dt><dd class="mt-1 font-semibold text-lab-pr2">{{ formatCheckoutAmount(intent.amount, intent.currency) }}</dd></div>
                        <div><dt class="text-cap-s text-lab-sc">{{ copy.reference }}</dt><dd class="mt-1 break-all font-mono text-cap-s text-lab-pr2">{{ intent.uuid }}</dd></div>
                    </dl>
                </template>
                <p v-if="cancelHint && state === 'pending'" class="mt-4 text-cap-s text-lab-sc">{{ copy.cancelHint }}</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <button v-if="uuid" type="button" class="rounded-full bg-brand-900 px-5 py-2.5 text-par-s font-semibold text-white disabled:opacity-50" :disabled="loading || canceling" @click="fetchStatus">{{ loading ? copy.checking : copy.checkAgain }}</button>
                    <button v-if="intent && state === 'pending'" type="button" class="rounded-full border border-bord-pr px-5 py-2.5 text-par-s font-semibold text-lab-pr2 disabled:opacity-50" :disabled="canceling || loading" @click="cancelCheckout">{{ canceling ? copy.canceling : copy.cancel }}</button>
                    <button type="button" class="rounded-full border border-bord-pr px-5 py-2.5 text-par-s font-semibold text-lab-pr2" @click="goBack">{{ copy.back }}</button>
                    <a v-if="intent && state === 'pending' && safeCheckoutUrl && !canceling" class="self-center text-par-s font-semibold text-brand-900 underline underline-offset-4" :href="safeCheckoutUrl">{{ copy.continue }}</a>
                </div>
            </section>
        </div>
    </main>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { checkoutSourcePath, formatCheckoutAmount, intentState, safeStripeCheckoutUrl } from '@/kernel/payments/fan-checkout.js';
import { checkoutCopy } from '@/kernel/payments/checkout-copy.js';

const route = useRoute();
const router = useRouter();
const { locale } = useI18n({ useScope: 'global' });
const copy = computed(() => checkoutCopy(locale.value).checkout);
const uuid = computed(() => typeof route.query.intent === 'string' ? route.query.intent : '');
const intent = ref(null);
const state = ref('pending');
const loading = ref(false);
const canceling = ref(false);
const error = ref('');
const cancelHint = computed(() => route.query.cancel === '1');
const safeCheckoutUrl = computed(() => safeStripeCheckoutUrl(intent.value?.checkout_url));
let interval = null;
let stopped = false;

const heading = computed(() => copy.value.states[state.value][0]);
const detail = computed(() => copy.value.states[state.value][1]);
const icon = computed(() => ({ success: '✓', pending: '…', canceled: '↩', expired: '⌛', failed: '!', refunded: '↩', unknown: '?' }[state.value]));
const toneClass = computed(() => state.value === 'success' ? 'bg-emerald-100 text-emerald-800' : ['failed', 'refunded'].includes(state.value) ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-900');

async function fetchStatus() {
    if (!uuid.value || loading.value || stopped) return;
    loading.value = true;
    error.value = '';
    try {
        const response = await colibriAPI().contentTools().getFrom(`payments/intents/${encodeURIComponent(uuid.value)}`);
        intent.value = response.data.data || null;
        state.value = intentState(intent.value?.status);
        if (state.value !== 'pending' && interval) { clearInterval(interval); interval = null; }
    } catch (requestError) {
        error.value = copy.value.checkFailed;
    } finally {
        loading.value = false;
    }
}

async function cancelCheckout() {
    if (!uuid.value || canceling.value || state.value !== 'pending') return;
    canceling.value = true;
    error.value = '';
    try {
        await colibriAPI().contentTools().with({}).sendTo(`payments/intents/${encodeURIComponent(uuid.value)}/cancel`);
        await fetchStatus();
    } catch (requestError) {
        error.value = copy.value.cancelFailed;
    } finally { canceling.value = false; }
}

function goBack() {
    void router.replace(checkoutSourcePath(uuid.value) || { name: 'home_index' });
}

onMounted(() => {
    if (!uuid.value) { error.value = copy.value.missing; return; }
    void fetchStatus();
    interval = setInterval(() => { if (!stopped && !canceling.value && state.value === 'pending') void fetchStatus(); }, 4000);
});
onBeforeUnmount(() => { stopped = true; if (interval) clearInterval(interval); });
</script>
