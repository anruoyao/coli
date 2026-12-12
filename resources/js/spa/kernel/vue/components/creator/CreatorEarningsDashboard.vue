<template>
    <main class="night-page night-creator night-creator-earnings mx-auto w-full max-w-6xl px-4 py-6 sm:px-6">
        <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-title-1 font-bold text-lab-pr2">Creator earnings</h1>
            <RouterLink to="/creator/analytics" class="ml-auto mr-2 rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold text-lab-pr">Analytics</RouterLink>
            <button type="button" class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold text-lab-pr" :disabled="exporting" @click="downloadCsv">
                {{ exporting ? 'Preparing…' : 'Export CSV' }}
            </button>
        </header>
        <p v-if="exportMessage" class="night-feedback night-feedback--success" role="status">{{ exportMessage }}</p>
        <p v-if="exportError" class="night-feedback night-feedback--error" role="alert">{{ exportError }}</p>
        <div v-if="loading" class="creator-earnings-summary creator-earnings-summary--loading" aria-label="Loading earnings" aria-busy="true">
            <span v-for="n in 4" :key="n"></span>
        </div>
        <div v-else-if="error" class="night-feedback night-feedback--error" role="alert">
            <p>{{ error }}</p><button type="button" class="ds-button ds-button--secondary" @click="load">Retry</button>
        </div>
        <template v-else>
            <dl class="creator-earnings-summary" aria-label="Creator earnings overview">
                <div><dt>This month</dt><dd>{{ money(data.month.income_cents) }}</dd></div>
                <div><dt>Total earnings</dt><dd>{{ money(data.total.income_cents) }}</dd></div>
                <div><dt>Pending settlement</dt><dd>{{ money(data.pending_cents) }}</dd></div>
                <div><dt>Revenue share</dt><dd>{{ Math.round(data.revenue_share * 100) }}%</dd></div>
            </dl>
            <section class="mt-4 grid gap-3 sm:grid-cols-2">
                <article class="rounded-2xl border border-bord-pr bg-bg-pr p-4">
                    <h2 class="text-par-m font-semibold text-lab-pr2">Subscription income</h2>
                    <div class="mt-3 flex justify-between text-par-s text-lab-sc"><span>This month</span><strong class="text-lab-pr2">{{ money(data.month.subscription_cents) }}</strong></div>
                    <div class="mt-2 flex justify-between text-par-s text-lab-sc"><span>All time</span><strong class="text-lab-pr2">{{ money(data.total.subscription_cents) }}</strong></div>
                </article>
                <article class="rounded-2xl border border-bord-pr bg-bg-pr p-4">
                    <h2 class="text-par-m font-semibold text-lab-pr2">Gift income</h2>
                    <div class="mt-3 flex justify-between text-par-s text-lab-sc"><span>This month</span><strong class="text-lab-pr2">{{ money(data.month.gift_cents) }}</strong></div>
                    <div class="mt-2 flex justify-between text-par-s text-lab-sc"><span>All time</span><strong class="text-lab-pr2">{{ money(data.total.gift_cents) }}</strong></div>
                </article>
            </section>
            <section class="mt-6 grid gap-5 lg:grid-cols-[minmax(0,1.5fr)_minmax(16rem,0.8fr)]">
                <article class="overflow-hidden rounded-2xl border border-bord-pr bg-bg-pr">
                    <h2 class="border-b border-bord-pr px-4 py-3 text-par-m font-semibold text-lab-pr2">Recent transactions</h2>
                    <div v-if="!data.recent_transactions.length" class="px-4 py-10 text-center text-par-s text-lab-sc">No transactions yet.</div>
                    <div v-for="item in data.recent_transactions" :key="item.uuid" class="flex items-center justify-between gap-4 border-b border-bord-pr px-4 py-3 last:border-0">
                        <div class="min-w-0"><p class="truncate text-par-s font-medium text-lab-pr2">{{ item.supporter || 'Supporter' }} · {{ item.label }}</p><p class="mt-1 text-cap-s text-lab-sc">{{ item.type }} · {{ date(item.created_at) }}</p></div>
                        <strong class="shrink-0 text-par-s text-lab-pr2">+{{ money(item.creator_amount_cents, item.currency) }}</strong>
                    </div>
                </article>
                <article class="rounded-2xl border border-bord-pr bg-bg-pr">
                    <h2 class="border-b border-bord-pr px-4 py-3 text-par-m font-semibold text-lab-pr2">Top supporters</h2>
                    <div v-if="!data.top_supporters.length" class="px-4 py-10 text-center text-par-s text-lab-sc">Your supporters will appear here.</div>
                    <div v-for="(supporter, index) in data.top_supporters" :key="supporter.user?.id" class="flex items-center justify-between gap-3 border-b border-bord-pr px-4 py-3 last:border-0">
                        <span class="truncate text-par-s text-lab-pr2">{{ index + 1 }}. @{{ supporter.user?.username }}</span>
                        <strong class="shrink-0 text-par-s text-lab-pr2">{{ money(supporter.amount_cents) }}</strong>
                    </div>
                </article>
            </section>
        </template>
    </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { AxiosAuth } from '@/kernel/services/axios/index.js';

const data = ref(null);
const loading = ref(true);
const exporting = ref(false);
const exportMessage = ref('');
const exportError = ref('');
const error = ref('');
const currency = ref('USD');

function money(cents, code = currency.value) {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency: code }).format((cents || 0) / 100);
}

function date(value) {
    return value ? new Date(value).toLocaleDateString() : '';
}

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await colibriAPI().creatorEconomy().getFrom('creator/earnings');
        data.value = response.data.data;
        currency.value = data.value.currency || 'USD';
    } catch (requestError) {
        error.value = requestError.response?.data?.message || 'Earnings could not be loaded.';
    } finally {
        loading.value = false;
    }
}

async function downloadCsv() {
    exporting.value = true;
    exportMessage.value = '';
    exportError.value = '';
    try {
        const response = await AxiosAuth.get('v1/creator/earnings/export', { responseType: 'blob' });
        const url = URL.createObjectURL(response.data);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'creator-earnings.csv';
        link.click();
        URL.revokeObjectURL(url);
        exportMessage.value = 'CSV export is ready.';
    } catch {
        exportError.value = 'CSV export could not be completed.';
    } finally {
        exporting.value = false;
    }
}

onMounted(load);
</script>
