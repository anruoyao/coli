<template>
    <section class="mx-4 my-3 rounded-2xl border border-bord-pr bg-bg-pr p-4 sm:mx-0" aria-label="Post gifts">
        <div class="flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2 text-par-s text-lab-sc">
                <span class="text-xl">🎁</span>
                <span>{{ summary.count ? `${summary.count} gifts · ${formatAmount(summary.amount_cents, summary.currency || 'CNY')}` : 'Send this creator a gift' }}</span>
            </div>
            <button type="button" class="shrink-0 rounded-full bg-brand-900 px-4 py-2 text-par-s font-semibold text-white" @click="openDialog">
                Send a gift
            </button>
        </div>
        <div v-if="recent.length" class="mt-3 flex flex-wrap gap-2 border-t border-bord-pr pt-3">
            <span v-for="item in recent.slice(0, 8)" :key="item.uuid" class="inline-flex items-center gap-1 rounded-full bg-fill-qt px-2.5 py-1 text-cap-s text-lab-pr2" :title="item.sender?.username || ''">
                <span>{{ item.gift?.icon }}</span><span v-if="item.message">{{ item.message }}</span>
            </span>
        </div>

        <div v-if="dialogOpen" class="fixed inset-0 z-[100] flex items-end justify-center bg-black/50 p-3 sm:items-center" @click.self="!sending && (dialogOpen = false)">
            <section class="w-full max-w-lg rounded-3xl bg-bg-pr p-5 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="gift-dialog-title">
                <header class="mb-4 flex items-center justify-between">
                    <h2 id="gift-dialog-title" class="text-title-3 font-semibold text-lab-pr2">Send a gift</h2>
                    <button type="button" class="rounded-full px-3 py-1 text-lab-sc" aria-label="Close" :disabled="sending" @click="dialogOpen = false">×</button>
                </header>
                <p v-if="error" class="mb-3 rounded-xl bg-red-50 p-3 text-par-s text-red-800" role="alert">{{ error }}</p>
                <div v-if="loading" class="py-8 text-center text-par-s text-lab-sc">Loading gifts…</div>
                <p v-else-if="!gifts.length && !error" class="py-8 text-center text-par-s text-lab-sc">No gifts are available for purchase.</p>
                <div v-else class="grid grid-cols-3 gap-3">
                    <button v-for="gift in gifts" :key="gift.id" type="button"
                        class="flex flex-col items-center gap-1 rounded-2xl border p-3 text-center transition-colors"
                        :class="selected?.id === gift.id ? 'border-brand-900 bg-fill-qt' : 'border-bord-pr'"
                        :disabled="sending" @click="selected = gift">
                        <span class="text-3xl">{{ gift.icon }}</span>
                        <span class="text-par-s font-semibold text-lab-pr2">{{ gift.name }}</span>
                        <span class="text-cap-s text-lab-sc">{{ formatAmount(gift.price_cents, gift.currency) }}</span>
                    </button>
                </div>
                <textarea v-model.trim="message" rows="2" maxlength="500" :disabled="sending" class="mt-4 w-full resize-none rounded-xl border border-bord-pr bg-fill-qt p-3 text-par-s text-lab-pr outline-none focus:border-brand-900" placeholder="Add a message"></textarea>
                <button type="button" class="mt-3 w-full rounded-full bg-brand-900 px-4 py-3 text-par-s font-semibold text-white disabled:opacity-50"
                    :disabled="!selected || sending || loading" @click="sendGift">
                    {{ sending ? 'Preparing checkout…' : selected ? 'Continue to payment' : 'Choose a gift' }}
                </button>
            </section>
        </div>
    </section>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { beginIntentCheckout } from '@/kernel/payments/fan-checkout.js';

const props = defineProps({ postId: { type: Number, required: true }, guest: { type: Boolean, default: false } });
const dialogOpen = ref(false);
const loading = ref(false);
const sending = ref(false);
const error = ref('');
const gifts = ref([]);
const recent = ref([]);
const selected = ref(null);
const message = ref('');
const idempotencyKey = ref('');
const summary = ref({ count: 0, amount_cents: 0, currency: 'CNY' });

function formatAmount(cents, currency = 'CNY') {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency }).format(cents / 100);
}

async function loadSummary() {
    try {
        const response = await colibriAPI().creatorEconomy().getFrom(`posts/${props.postId}/gifts`);
        recent.value = response.data.data || [];
        summary.value = response.data.summary || { count: recent.value.length, amount_cents: 0, currency: 'CNY' };
    } catch (requestError) {
        recent.value = [];
    }
}

async function openDialog() {
    if (props.guest) {
        colibriEventBus.emit('auth-gate:request', {});
        return;
    }
    dialogOpen.value = true;
    error.value = '';
    if (gifts.value.length) return;
    loading.value = true;
    try {
        const response = await colibriAPI().creatorEconomy().getFrom('gifts');
        gifts.value = response.data.data || [];
        selected.value = gifts.value[0] || null;
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'Gifts could not be loaded.';
    } finally {
        loading.value = false;
    }
}

async function sendGift() {
    if (!selected.value || sending.value) return;
    sending.value = true;
    error.value = '';
    try {
        if (!idempotencyKey.value) idempotencyKey.value = crypto.randomUUID();
        const response = await colibriAPI().creatorEconomy().with({ gift_id: selected.value.id, message: message.value || null, idempotency_key: idempotencyKey.value }).sendTo(`posts/${props.postId}/gifts`);
        const intent = response.data.data?.payment_intent;
        if (!intent?.uuid) throw new Error('The payment was not created. Please try again.');
        idempotencyKey.value = '';
        beginIntentCheckout(intent);
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'The gift could not be sent.';
        if (requestError.response?.status && requestError.response.status < 500) idempotencyKey.value = '';
    } finally {
        sending.value = false;
    }
}

watch([() => props.postId, selected, message], () => { idempotencyKey.value = ''; });
watch(() => props.postId, loadSummary);
onMounted(loadSummary);
</script>
