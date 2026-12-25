<template>
    <section v-if="!isOwner" class="mx-4 my-4 rounded-3xl border border-bord-pr bg-bg-pr p-4 sm:mx-0 sm:p-5" aria-labelledby="membership-title">
        <div class="flex items-start justify-between gap-4">
            <div><p class="text-cap-s font-semibold uppercase tracking-[.14em] text-brand-900">{{ copy.label }}</p><h2 id="membership-title" class="mt-1 text-title-3 font-semibold text-lab-pr2">{{ copy.title }}</h2><p class="mt-1 text-par-s text-lab-sc">{{ copy.intro }}</p></div>
            <span aria-hidden="true" class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-fill-qt text-xl">✦</span>
        </div>
        <p v-if="error" class="mt-4 rounded-xl bg-red-50 p-3 text-par-s text-red-800" role="alert">{{ error }}</p>
        <p v-if="loading" class="mt-4 text-par-s text-lab-sc" role="status">{{ copy.loading }}</p>
        <button v-else-if="!plans.length && error" type="button" class="mt-3 rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold text-lab-pr2" @click="loadPlans">{{ copy.retry }}</button>
        <p v-else-if="!plans.length" class="mt-4 text-par-s text-lab-sc">{{ copy.empty }}</p>
        <div v-else class="mt-4 grid gap-3 sm:grid-cols-2">
            <article v-for="plan in plans" :key="plan.id" class="relative rounded-2xl border p-4" :class="plan.is_featured ? 'border-brand-900 bg-fill-qt' : 'border-bord-pr'">
                <span v-if="plan.is_featured" class="absolute right-3 top-3 rounded-full bg-brand-900 px-2 py-1 text-[10px] font-semibold uppercase tracking-wide text-white">{{ copy.featured }}</span>
                <h3 class="pr-16 text-par-m font-semibold text-lab-pr2">{{ plan.name }}</h3>
                <p class="mt-2 text-title-2 font-semibold tracking-tight text-lab-pr2">{{ formatCny(plan.price_cents) }}<span class="ml-1 text-cap-s font-medium text-lab-sc">/ {{ plan.interval === 'year' ? copy.year : copy.month }}</span></p>
                <p v-if="plan.description" class="mt-2 text-par-s leading-relaxed text-lab-sc">{{ plan.description }}</p>
                <ul v-if="perks(plan).length" class="mt-3 space-y-1 text-par-s text-lab-pr2"><li v-for="(perk, index) in perks(plan)" :key="index" class="flex gap-2"><span class="text-brand-900">✓</span><span>{{ perk }}</span></li></ul>
                <button type="button" class="mt-4 w-full rounded-full bg-brand-900 px-4 py-2.5 text-par-s font-semibold text-white disabled:opacity-60" :disabled="busy !== null" @click="subscribe(plan)">{{ busy === plan.id ? copy.pending : copy.buy }}</button>
            </article>
        </div>
    </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { beginIntentCheckout, formatCny } from '@/kernel/payments/fan-checkout.js';
import { checkoutCopy } from '@/kernel/payments/checkout-copy.js';

const props = defineProps({ username: { type: String, required: true }, isOwner: { type: Boolean, default: false }, guest: { type: Boolean, default: false } });
const plans = ref([]);
const loading = ref(false);
const error = ref('');
const busy = ref(null);
const { locale } = useI18n({ useScope: 'global' });
const copy = computed(() => checkoutCopy(locale.value).membership);
let plansRequest = 0;
function perks(plan) { return Array.isArray(plan.perks) ? plan.perks.map(item => typeof item === 'string' ? item : item?.name || item?.label || '').filter(Boolean) : []; }

async function loadPlans() {
    const request = ++plansRequest;
    plans.value = [];
    if (props.isOwner || !props.username) return;
    loading.value = true;
    error.value = '';
    try {
        const response = await colibriAPI().contentTools().getFrom(`creators/${encodeURIComponent(props.username)}/plans`);
        if (request === plansRequest) plans.value = response.data.data || [];
    } catch (requestError) {
        if (request === plansRequest) error.value = requestError.response?.data?.message || copy.value.loadFailed;
    } finally { if (request === plansRequest) loading.value = false; }
}

async function subscribe(plan) {
    if (busy.value !== null) return;
    if (props.guest) { colibriEventBus.emit('auth-gate:request', { returnTo: window.location.pathname }); return; }
    busy.value = plan.id;
    error.value = '';
    try {
        const response = await colibriAPI().contentTools().with({ plan_id: plan.id }).sendTo(`creators/${encodeURIComponent(props.username)}/subscribe`);
        if (!beginIntentCheckout(response.data.data?.payment_intent)) error.value = copy.value.createFailed;
    } catch (requestError) { error.value = requestError.response?.data?.message || copy.value.createFailed; }
    finally { busy.value = null; }
}
watch([() => props.username, () => props.isOwner], loadPlans, { immediate: true });
</script>
